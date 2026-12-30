<?php

namespace Tests\Feature\Console;

use App\Channels\FcmChannel;
use App\Models\User;
use App\Notifications\LowBalance;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class CheckBalancesTest extends TestCase
{
    public function test_check_balances_is_scheduled_weekly()
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => str_contains($event->command, 'check-balances'));

        $this->assertCount(1, $events);
        $this->assertSame('0 9 * * 1', $events->first()->expression);
    }

    public function test_check_balances_command_notifies_users_with_low_balance()
    {
        Notification::fake();
        $lowUser = User::factory()->create(['balance' => -10]);
        $okUser = User::factory()->create(['balance' => 50]);

        $this->artisan('check-balances')->assertSuccessful();

        Notification::assertSentTo($lowUser, LowBalance::class);
        Notification::assertNotSentTo($okUser, LowBalance::class);
    }

    public function test_check_balances_continues_when_a_notification_fails()
    {
        $log = Log::spy();
        $this->mock(FcmChannel::class)->shouldReceive('send')->andThrow(new RuntimeException('Push failed'));
        $user1 = User::factory()->create(['balance' => -10, 'notify_by_push' => true]);
        $user2 = User::factory()->create(['balance' => -10, 'notify_by_push' => true]);

        User::checkBalances();

        $this->assertSame(1, $user1->notifications()->count());
        $this->assertSame(1, $user2->notifications()->count());
        $log->shouldHaveReceived('error')->withArgs(fn ($message, $context) => $message === 'Notification sending failed'
            && in_array($context['user_id'], [$user1->id, $user2->id]) && $context['notification'] === LowBalance::class)->twice();
    }
}
