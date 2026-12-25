<?php

namespace Tests\Feature\Notifications;

use App\Channels\FcmChannel;
use App\Models\FcmToken;
use App\Models\User;
use App\Notifications\LowBalance;
use Tests\TestCase;

class FcmChannelTest extends TestCase
{
    public function test_push_notifications_are_tagged_with_the_notification_id()
    {
        $user = User::factory()->create(['balance' => -3.5]);
        FcmToken::create(['user_id' => $user->id, 'token' => 'device-token']);
        $notification = new LowBalance($user);
        $notification->id = 'notification-id';

        $messages = (new FcmChannel)->messages($user, $notification);

        $this->assertCount(1, $messages);
        $message = json_decode(json_encode($messages[0]), true);
        $this->assertSame('device-token', $message['token']);
        $this->assertSame('notification-id', $message['data']['notification_id']);
        $this->assertSame('notification-id', $message['android']['notification']['tag']);
    }
}
