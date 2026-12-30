<?php

namespace Tests\Feature\Admin;

use App\Channels\FcmChannel;
use App\Http\Livewire\Admin\Transactions\Crud;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\NewDeposit;
use Illuminate\Support\Facades\Log;
use Livewire;
use RuntimeException;
use Tests\TestCase;

class AdminTransactionsTest extends TestCase
{
    private function userAmounts(array $amounts): array
    {
        $users = User::where('active', true)->where('id', '!=', 1)->orderByRaw('active DESC, LOWER(firstname)')->get();
        $userAmounts = array_fill(0, $users->count(), '');
        foreach ($amounts as $userId => $amount) {
            $userAmounts[$users->search(fn ($user) => $user->id === $userId)] = $amount;
        }

        return $userAmounts;
    }

    public function test_deposits_and_payments_require_a_positive_amount()
    {
        $this->actingAs(User::factory()->admin()->create());
        $user = User::factory()->create(['balance' => 10]);
        $userAmounts = $this->userAmounts([$user->id => '-5']);
        $userAmountKey = 'userAmounts.'.array_search('-5', $userAmounts, true);

        foreach (['createDeposit', 'createPayment'] as $method) {
            foreach ([0, -5] as $price) {
                Livewire::test(Crud::class)
                    ->set('transaction.user_id', $user->id)
                    ->set('transaction.name', 'Invalid amount')
                    ->set('transaction.price', $price)
                    ->call($method)
                    ->assertHasErrors(['transaction.price' => 'min']);
            }

            Livewire::test(Crud::class)
                ->set('transaction.name', 'Invalid amounts')
                ->set('creatingDepositTab', 'multiple')
                ->set('creatingPaymentTab', 'multiple')
                ->set('userAmounts', $userAmounts)
                ->call($method)
                ->assertHasErrors([$userAmountKey => 'min']);
        }

        $this->assertSame(0, Transaction::where('user_id', $user->id)->count());
        $this->assertSame(10.0, $user->fresh()->balance);
    }

    public function test_single_deposits_and_payments_can_not_target_the_kiosk_user()
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach (['createDeposit', 'createPayment'] as $method) {
            Livewire::test(Crud::class)
                ->set('transaction.user_id', 1)
                ->set('transaction.name', 'Kiosk deposit')
                ->set('transaction.price', 10)
                ->call($method)
                ->assertHasErrors(['transaction.user_id' => 'not_in']);
        }

        $this->assertSame(0, Transaction::where('user_id', 1)->count());
        $this->assertSame(0.0, User::find(1)->balance);
    }

    public function test_multiple_deposits_do_not_list_the_kiosk_user()
    {
        $this->actingAs(User::factory()->admin()->create());
        User::find(1)->forceFill(['active' => true])->save();

        $users = Livewire::test(Crud::class)->get('users');
        $this->assertFalse($users->contains('id', 1));
    }

    public function test_notification_failures_do_not_abort_multiple_deposits()
    {
        $log = Log::spy();
        $this->mock(FcmChannel::class)->shouldReceive('send')->andThrow(new RuntimeException('Push failed'));
        $this->actingAs(User::factory()->admin()->create());
        $user1 = User::factory()->create(['firstname' => 'Aalice', 'balance' => 0, 'notify_by_push' => true]);
        $user2 = User::factory()->create(['firstname' => 'Zbob', 'balance' => 1, 'notify_by_push' => true]);

        Livewire::test(Crud::class)
            ->set('transaction.name', 'Bulk deposit')
            ->set('creatingDepositTab', 'multiple')
            ->set('userAmounts', $this->userAmounts([$user1->id => '5', $user2->id => '8.5']))
            ->call('createDeposit')
            ->assertHasNoErrors()
            ->assertSet('isCreatingDeposit', false);

        $this->assertSame(5.0, $user1->fresh()->balance);
        $this->assertSame(9.5, $user2->fresh()->balance);
        $this->assertSame(1, $user1->notifications()->count());
        $this->assertSame(1, $user2->notifications()->count());
        $log->shouldHaveReceived('error')->withArgs(fn ($message, $context) => $message === 'Notification sending failed'
            && $context['notification'] === NewDeposit::class && $context['exception']->getMessage() === 'Push failed')->twice();
    }
}
