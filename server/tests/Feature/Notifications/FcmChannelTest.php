<?php

namespace Tests\Feature\Notifications;

use App\Channels\FcmChannel;
use App\Models\FcmToken;
use App\Models\User;
use App\Notifications\LowBalance;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Exception\Messaging\InvalidMessage;
use Kreait\Firebase\Exception\Messaging\NotFound;
use Kreait\Firebase\Exception\Messaging\SenderIdMismatch;
use Kreait\Firebase\Exception\Messaging\ServerUnavailable;
use Kreait\Firebase\Messaging\MessageTarget;
use Kreait\Firebase\Messaging\MulticastSendReport;
use Kreait\Firebase\Messaging\SendReport;
use ReflectionProperty;
use RuntimeException;
use Tests\TestCase;

class FcmChannelTest extends TestCase
{
    private function userWithTokens(array $tokens): User
    {
        $user = User::factory()->create(['balance' => -3.5]);
        foreach ($tokens as $token) {
            FcmToken::create(['user_id' => $user->id, 'token' => $token]);
        }

        return $user;
    }

    private function failure(string $token, RuntimeException $error): SendReport
    {
        return SendReport::failure(MessageTarget::with(MessageTarget::TOKEN, $token), $error);
    }

    private function lowBalance(User $user): LowBalance
    {
        $notification = new LowBalance($user);
        $notification->id = 'notification-id';

        return $notification;
    }

    private function credentialsConfig(?string $credentials): ?string
    {
        $_ENV['FIREBASE_CREDENTIALS'] = $_SERVER['FIREBASE_CREDENTIALS'] = $credentials;

        return (require config_path('firebase.php'))['projects']['app']['credentials'];
    }

    public function test_push_notifications_are_tagged_with_the_notification_id()
    {
        $user = $this->userWithTokens(['device-token']);
        $messages = (new FcmChannel)->messages($user, $this->lowBalance($user));

        $this->assertCount(1, $messages);
        $message = json_decode(json_encode($messages[0]), true);
        $this->assertSame('device-token', $message['token']);
        $this->assertSame('notification-id', $message['data']['notification_id']);
        $this->assertSame('notification-id', $message['android']['notification']['tag']);
    }

    public function test_missing_credentials_are_logged_once()
    {
        (new ReflectionProperty(FcmChannel::class, 'missingCredentialsLogged'))->setValue(null, false);
        config(['firebase.projects.app.credentials' => null]);
        $log = Log::spy();
        $user = $this->userWithTokens(['device-token']);

        (new FcmChannel)->send($user, $this->lowBalance($user));
        (new FcmChannel)->send($user, $this->lowBalance($user));

        $log->shouldHaveReceived('warning')->once();
    }

    public function test_only_unregistered_and_invalid_tokens_are_removed()
    {
        config(['firebase.projects.app.credentials' => '{}']);
        $log = Log::spy();
        $user = $this->userWithTokens(['unregistered', 'invalid', 'mismatch', 'unavailable']);
        $this->mock(Messaging::class, fn ($mock) => $mock->shouldReceive('sendAll')->once()->andReturn(MulticastSendReport::withItems([
            $this->failure('unregistered', new NotFound('Requested entity was not found.')),
            $this->failure('invalid', new InvalidMessage('The registration token is not a valid FCM registration token')),
            $this->failure('mismatch', new SenderIdMismatch('SenderId mismatch')),
            $this->failure('unavailable', new ServerUnavailable('Server unavailable')),
        ])));
        $this->app->instance('firebase.messaging', $this->app->make(Messaging::class));

        (new FcmChannel)->send($user, $this->lowBalance($user));

        $this->assertEqualsCanonicalizing(['mismatch', 'unavailable'], $user->fcmTokens()->pluck('token')->all());
        $log->shouldHaveReceived('error')->once()->withArgs(fn ($message, $context) => str_contains($message, 'sender id mismatch') && $context['user_id'] === $user->id);
        $log->shouldHaveReceived('warning')->once()->withArgs(fn ($message, $context) => $context['error'] === 'Server unavailable');
    }

    public function test_send_errors_are_logged_and_keep_tokens()
    {
        config(['firebase.projects.app.credentials' => '{}']);
        $log = Log::spy();
        $user = $this->userWithTokens(['device-token']);
        $this->mock(Messaging::class, fn ($mock) => $mock->shouldReceive('sendAll')->once()->andThrow(new RuntimeException('Invalid service account')));
        $this->app->instance('firebase.messaging', $this->app->make(Messaging::class));

        (new FcmChannel)->send($user, $this->lowBalance($user));

        $this->assertSame(1, $user->fcmTokens()->count());
        $log->shouldHaveReceived('error')->once()->withArgs(fn ($message) => str_contains($message, 'Invalid service account'));
    }

    public function test_credentials_config_accepts_json_and_file_paths()
    {
        foreach (['{"type":"service_account"}', 'storage/firebase.json', '/etc/firebase.json'] as $credentials) {
            $this->assertSame($credentials, $this->credentialsConfig(' '.$credentials.' '));
        }
        $this->assertNull($this->credentialsConfig(''));
        unset($_ENV['FIREBASE_CREDENTIALS'], $_SERVER['FIREBASE_CREDENTIALS']);
    }
}
