<?php

namespace App\Channels;

use App\Models\FcmToken;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Exception\Messaging\NotFound;
use Kreait\Firebase\Exception\Messaging\SenderIdMismatch;
use Kreait\Firebase\Messaging\AndroidConfig;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as FcmNotification;
use Throwable;

class FcmChannel
{
    private static bool $missingCredentialsLogged = false;

    public function send($notifiable, Notification $notification): void
    {
        $messages = $this->messages($notifiable, $notification);
        if (empty($messages)) {
            return;
        }

        if (blank(config('firebase.projects.app.credentials'))) {
            if (! self::$missingCredentialsLogged) {
                self::$missingCredentialsLogged = true;
                Log::warning('FCM push notifications are skipped because FIREBASE_CREDENTIALS is not set');
            }

            return;
        }

        $context = ['user_id' => $notifiable->id, 'notification' => $notification::class];
        try {
            $report = app('firebase.messaging')->sendAll($messages);
        } catch (Throwable $exception) {
            // Network, auth or credentials errors - tokens are not stale, skip cleanup
            // A credentials error can contain the whole credentials value, so it is redacted
            $message = str_replace((string) config('firebase.projects.app.credentials'), '[credentials]', $exception->getMessage());
            Log::error('FCM push notification sending failed: '.$message, $context);

            return;
        }

        $staleTokens = [];
        foreach ($report->failures()->getItems() as $failure) {
            $error = $failure->error();
            $failureContext = [...$context, 'error' => $error?->getMessage()];
            if ($error instanceof SenderIdMismatch) {
                Log::error('FCM sender id mismatch, FIREBASE_CREDENTIALS does not belong to the Firebase project of the app', $failureContext);
            } elseif ($error instanceof NotFound || $failure->messageTargetWasInvalid()) {
                $staleTokens[] = $failure->target()->value();
            } else {
                Log::warning('FCM push notification delivery failed', $failureContext);
            }
        }

        if (! empty($staleTokens)) {
            Log::info('FCM removed '.count($staleTokens).' stale device tokens', $context);
            FcmToken::whereIn('token', $staleTokens)->delete();
        }
    }

    /**
     * The messages of a notification to all devices of the user
     *
     * @return array<CloudMessage>
     */
    public function messages($notifiable, Notification $notification): array
    {
        if (! method_exists($notification, 'toFcm')) {
            return [];
        }

        $result = $notification->toFcm($notifiable);
        $fcmNotification = FcmNotification::create($result[0], $result[1]);
        $data = $result[2] ?? [];

        // The notification id as tag lets the Android app remove the push notification when it is read
        $androidConfig = AndroidConfig::fromArray(['notification' => ['tag' => $notification->id]]);

        return $notifiable->fcmTokens
            ->map(fn (FcmToken $t) => CloudMessage::new()
                ->withToken($t->token)
                ->withNotification($fcmNotification)
                ->withData($data)
                ->withAndroidConfig($androidConfig))
            ->all();
    }
}
