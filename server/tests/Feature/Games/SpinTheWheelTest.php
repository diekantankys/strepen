<?php

namespace Tests\Feature\Games;

use App\Http\Livewire\Admin\Games\WheelSettings;
use App\Http\Livewire\Admin\Transactions\Item;
use App\Http\Livewire\Games\SpinTheWheel;
use App\Http\Livewire\Transactions\Create;
use App\Http\Livewire\Transactions\History;
use App\Models\ApiKey;
use App\Models\Game;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Voucher;
use App\Notifications\NewTransaction;
use App\Services\GameCheckout;
use Illuminate\Support\Facades\Notification;
use Livewire;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;
use Tests\TestCase;

class SpinTheWheelTest extends TestCase
{
    private Game $wheel;

    private Product $product;

    private User $player;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('min_user_balance', 0);
        $this->wheel = Game::where('slug', 'spin-the-wheel')->firstOrFail();
        $this->product = Product::factory()->create(['price' => 1.25, 'amount' => 12]);
        $this->player = User::factory()->create(['balance' => 5, 'birthday' => '1990-01-01']);
        $this->actingAs($this->player);
    }

    private function enable(): void
    {
        $this->wheel->enabled = true;
        $this->wheel->max_deficit_cents = 100;
        $this->wheel->save();
        $this->wheel->prizes()->create(['product_id' => $this->product->id, 'amount' => 1, 'segments' => 8]);
    }

    public function test_off_by_default_and_only_managers_can_configure_the_wheel(): void
    {
        $this->get(route('games.index'))->assertDontSee(route('games.spin-the-wheel'));
        $this->get(route('games.spin-the-wheel'))->assertNotFound();
        $this->get(route('admin.games.wheel'))->assertForbidden();
        $this->actingAs(User::factory()->manager()->create());
        $this->get(route('admin.games.index'))->assertOk()->assertSee(route('admin.games.wheel'));
        $this->get(route('admin.games.wheel'))->assertOk();
        Livewire::test(WheelSettings::class)
            ->set('enabled', true)->set('price', -1)->set('prizes.0.segments', 9)
            ->set('maxDeficit', -1)->call('save')
            ->assertHasErrors(['price', 'prizes.0.segments', 'maxDeficit', 'prizes.0.product'])
            ->set('prizes.0.product', $this->product->id)->set('price', '0.30')
            ->set('maxDeficit', '3.50')->set('prizes.0.amount', 2)->set('prizes.0.segments', 1)
            ->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('games', [
            'id' => $this->wheel->id, 'enabled' => true, 'price_cents' => 30, 'max_deficit_cents' => 350,
        ]);
        $this->assertDatabaseHas('game_prizes', [
            'game_id' => $this->wheel->id, 'product_id' => $this->product->id, 'amount' => 2, 'segments' => 1,
        ]);
        $this->actingAs($this->player);
        $this->get(route('games.index'))->assertSee(route('games.spin-the-wheel'));
        $this->get(route('games.spin-the-wheel'))->assertOk()->assertSee($this->product->name)
            ->assertSeeInOrder(['<span>'.__('wheel.spin').'</span>', '<span class="arcade-price">'], false)->assertDontSee(__('wheel.price'));
    }

    public function test_confirmed_win_has_a_payment_and_a_separate_redeemable_award(): void
    {
        $this->enable();
        $this->wheel->prizes()->update(['amount' => 2]);
        $this->wheel->max_deficit_cents = 225;
        $this->wheel->save();
        $component = Livewire::test(SpinTheWheel::class)->call('openPurchase')->assertSee(__('wheel.confirm'));
        $quote = $component->get('quote');
        $this->assertDatabaseCount('transactions', 0);
        $component->call('confirmPurchase')->assertHasNoErrors()->assertDispatched('wheel-spun')
            ->assertSet('quote', null)->call('confirmPurchase');

        $payment = Transaction::whereType(Transaction::TYPE_PAYMENT)->sole();
        $award = Transaction::whereType(Transaction::TYPE_VOUCHER)->sole();
        $voucher = Voucher::sole();
        $this->assertSame($payment->purchase_id, $award->purchase_id);
        $this->assertSame($voucher->id, $award->awarded_voucher_id);
        $this->assertSame($this->player->id, $voucher->user_id);
        $this->assertSame(2, $voucher->remaining);
        $this->assertSame(0.0, $award->price);
        $this->assertSame(4.75, $this->player->fresh()->balance);
        $this->assertSame(12, $this->product->fresh()->amount);
        $this->assertSame(-225, $this->wheel->totals()['pot']);
        $this->assertSame($payment->id, GameCheckout::buy($quote, 'Retry', fn () => $this->fail('Redrawn'))->id);
        $this->assertDatabaseCount('transactions', 2);

        $this->withHeaders([
            'X-Api-Key' => ApiKey::firstOrFail()->key,
            'Authorization' => 'Bearer '.$this->player->createToken('test')->plainTextToken,
        ])->getJson(route('api.transactions.show', $award->id))
            ->assertOk()->assertJsonPath('type', 'voucher')->assertJsonPath('awarded_voucher_id', $voucher->id);

        Livewire::test(History::class)->set('type', 'voucher')->call('search')
            ->assertSee($award->name)->assertDontSee($payment->name)->assertSee(__('wheel.redeem'));
        $this->product->price = 2;
        $this->product->save();
        Livewire::test(Create::class)
            ->dispatch('inputValue', 'products', [['product_id' => $this->product->id, 'amount' => 2]])
            ->call('createTransaction')->assertHasNoErrors();
        $this->assertSame(0, $voucher->fresh()->remaining);
        $this->assertSame(4.75, $this->player->fresh()->balance);
        $this->assertSame(-225, $this->wheel->totals()['pot']);
        Livewire::test(History::class)->assertSee(__('wheel.used'));
    }

    public function test_a_miss_adds_the_fee_to_the_pot_without_issuing_a_voucher(): void
    {
        $this->enable();
        $this->wheel->prizes()->update(['segments' => 1]);
        $this->app->instance(Randomizer::class, new Randomizer(new Mt19937(1)));
        Livewire::test(SpinTheWheel::class)->call('openPurchase')->call('confirmPurchase')->assertHasNoErrors();
        $this->assertSame(25, $this->wheel->totals()['pot']);
        $this->assertSame(4.75, $this->player->fresh()->balance);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseCount('vouchers', 0);
    }

    public function test_failure_recording_an_award_rolls_back_the_whole_purchase(): void
    {
        $this->enable();
        Transaction::creating(function (Transaction $transaction) {
            if ($transaction->type === Transaction::TYPE_VOUCHER) {
                throw new RuntimeException('Award failed');
            }
        });

        try {
            GameCheckout::buy(GameCheckout::quote($this->wheel), 'Spin', fn (Game $game) => [0, $game->activePrizes()->first()]);
            $this->fail('Expected the award to fail');
        } catch (RuntimeException $exception) {
            $this->assertSame('Award failed', $exception->getMessage());
        }

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('vouchers', 0);
        $this->assertSame(5.0, $this->player->fresh()->balance);
        $this->assertSame(0, $this->wheel->totals()['pot']);
    }

    public function test_discontinued_product_blocks_payment_but_allows_deactivation(): void
    {
        $this->enable();
        $component = Livewire::test(SpinTheWheel::class)->call('openPurchase');
        $this->product->delete();
        $component->call('confirmPurchase')->assertHasErrors('purchase');
        $this->assertDatabaseCount('transactions', 0);

        $this->actingAs(User::factory()->manager()->create());
        Livewire::test(WheelSettings::class)->set('enabled', false)->call('save')->assertHasNoErrors();
        $this->get(route('games.spin-the-wheel'))->assertNotFound();
    }

    public function test_two_open_confirmations_cannot_exceed_the_pot_limit(): void
    {
        $this->enable();
        $a = Livewire::test(SpinTheWheel::class)->call('openPurchase');
        $b = Livewire::test(SpinTheWheel::class)->call('openPurchase');
        $a->call('confirmPurchase')->assertHasNoErrors();
        $b->call('confirmPurchase')->assertHasErrors('purchase');
        Livewire::test(SpinTheWheel::class)->assertSee(__('wheel.empty'))->call('openPurchase')->assertSet('quote', null);
        $this->assertSame(-100, $this->wheel->totals()['pot']);
        $this->assertSame(4.75, $this->player->fresh()->balance);
        $this->assertDatabaseCount('vouchers', 1);
        $this->actingAs(User::factory()->manager()->create());
        Livewire::test(WheelSettings::class)->set('maxDeficit', '0.99')->call('save')->assertHasErrors('maxDeficit');
    }

    public function test_cancel_changed_offer_or_low_balance_never_charge(): void
    {
        $this->enable();
        Livewire::test(SpinTheWheel::class)->call('openPurchase')->call('cancelPurchase')->call('confirmPurchase');
        $component = Livewire::test(SpinTheWheel::class)->call('openPurchase');
        $this->wheel->price_cents = 30;
        $this->wheel->save();
        $component->call('confirmPurchase')->assertHasErrors('purchase');
        $this->player->balance = .10;
        $this->player->save();
        Livewire::test(SpinTheWheel::class)->call('openPurchase')->call('confirmPurchase')->assertHasErrors('purchase');
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('vouchers', 0);
    }

    public function test_players_can_pay_until_the_minimal_user_balance(): void
    {
        $this->enable();
        // The pot can pay a second prize, so only the balance blocks the second spin
        $this->wheel->max_deficit_cents = 10000;
        $this->wheel->save();
        Setting::set('min_user_balance', -10);
        $this->player->balance = -9.75;
        $this->player->save();
        Livewire::test(SpinTheWheel::class)->call('openPurchase')->assertDontSee(__('wheel.insufficient'))
            ->call('confirmPurchase')->assertHasNoErrors();
        $this->assertSame(-10.0, $this->player->fresh()->balance);

        Livewire::test(SpinTheWheel::class)->call('openPurchase')->assertSee(__('wheel.insufficient'))
            ->call('confirmPurchase')->assertHasErrors('purchase');
        $this->assertSame(1, Transaction::whereType(Transaction::TYPE_PAYMENT)->count());
    }

    public function test_minors_do_not_see_games_of_chance_and_users_without_a_birthday_can_pay(): void
    {
        $this->enable();
        $this->actingAs(User::factory()->create(['balance' => 5, 'birthday' => now()->subYears(16)]));
        $this->get(route('games.index'))->assertDontSee(route('games.spin-the-wheel'));
        $this->get(route('games.spin-the-wheel'))->assertNotFound();

        // A game without a stake stays open for minors
        $this->wheel->free_only = true;
        $this->wheel->save();
        $this->get(route('games.index'))->assertSee(route('games.spin-the-wheel'));
        $this->get(route('games.spin-the-wheel'))->assertOk();

        $this->wheel->free_only = false;
        $this->wheel->save();
        $this->actingAs(User::factory()->create(['balance' => 5, 'birthday' => null]));
        Livewire::test(SpinTheWheel::class)->call('openPurchase')->call('confirmPurchase')->assertHasNoErrors();
        $this->assertSame(1, Transaction::whereType(Transaction::TYPE_PAYMENT)->count());
    }

    public function test_every_prize_has_its_own_chance_and_voucher(): void
    {
        $this->enable();
        $other = Product::factory()->create(['price' => .5]);
        $this->wheel->prizes()->update(['segments' => 1]);
        $this->wheel->prizes()->create(['product_id' => $other->id, 'amount' => 3, 'segments' => 2]);
        $this->wheel->max_deficit_cents = 10000;
        $this->wheel->save();
        $this->player->balance = 100;
        $this->player->save();
        $this->get(route('games.spin-the-wheel'))->assertOk()
            ->assertSeeInOrder([$this->product->name, '3 × '.$other->name])
            ->assertDontSee('12.5%')->assertDontSee('37.5%')->assertDontSee(__('wheel.odds'));

        // Every segment gives the prize that is drawn on it
        $results = [];
        for ($seed = 0; count($results) < 8 && $seed < 100; $seed++) {
            $this->app->instance(Randomizer::class, new Randomizer(new Mt19937($seed)));
            Livewire::test(SpinTheWheel::class)->call('openPurchase')->call('confirmPurchase')->assertHasNoErrors();
            $payment = Transaction::whereType(Transaction::TYPE_PAYMENT)->orderByDesc('id')->firstOrFail();
            $award = Transaction::whereType(Transaction::TYPE_VOUCHER)->where('purchase_id', $payment->purchase_id)->first();
            $results[$payment->game_result] = $award === null ? null
                : [$award->awardedVoucher->product_id, $award->awardedVoucher->amount, $award->prize_cost_cents];
        }
        ksort($results);
        $this->assertSame([
            [$this->product->id, 1, 125], null, [$other->id, 3, 150], null, [$other->id, 3, 150], null, null, null,
        ], $results);

        // The pot must cover the most expensive prize and discontinued products can't be won
        $this->wheel->max_deficit_cents = 149 - 25 - $this->wheel->totals()['pot'];
        $this->wheel->save();
        Livewire::test(SpinTheWheel::class)->assertSee(__('wheel.empty'));
        $other->delete();
        Livewire::test(SpinTheWheel::class)->assertDontSee(__('wheel.empty'))->assertDontSee($other->name);
    }

    public function test_manager_can_add_and_remove_prizes(): void
    {
        $other = Product::factory()->create(['price' => 2]);
        $this->actingAs(User::factory()->manager()->create());

        Livewire::test(WheelSettings::class)
            ->set('enabled', true)
            ->set('prizes.0', ['product' => $this->product->id, 'amount' => 1, 'segments' => 6])
            ->call('addPrize')->set('prizes.1', ['product' => $other->id, 'amount' => 2, 'segments' => 3])
            ->call('save')->assertHasErrors('prizes')
            ->set('prizes.1.segments', 2)
            ->call('addPrize')->assertCount('prizes', 2)
            ->call('save')->assertHasNoErrors();
        $this->assertSame([[$this->product->id, 1, 6], [$other->id, 2, 2]],
            $this->wheel->prizes()->get()->map(fn ($prize) => [$prize->product_id, $prize->amount, $prize->segments])->all());

        Livewire::test(WheelSettings::class)->assertCount('prizes', 2)
            ->call('removePrize', 0)->assertSet('prizes.0.product', $other->id)
            ->call('save')->assertHasNoErrors()
            ->call('removePrize', 0)->call('save')->assertHasErrors('prizes');
        $this->assertSame([$other->id], $this->wheel->prizes()->pluck('product_id')->all());
    }

    public function test_segments_are_balanced_with_the_current_product_prices(): void
    {
        $this->actingAs(User::factory()->manager()->create());
        $cheap = Product::factory()->create(['price' => 1]);
        $settings = Livewire::test(WheelSettings::class)
            ->set('prizes.0.product', $this->product->id)->set('prizes.0.amount', 2)
            ->call('addPrize')->set('prizes.1.product', $cheap->id)
            ->set('price', '1.00')->call('balance')->assertHasNoErrors()
            // 2 × 2.50 and 2 × 1.00 on 8 segments is 88 cents, the closest to 90 cents
            ->assertSet('prizes.0.segments', 2)->assertSet('prizes.1.segments', 2)
            ->assertSee('88%');

        // Even the smallest chances are too much for a low price, so a higher price is suggested
        $settings->set('price', '0.10')->call('balance')
            ->assertSet('prizes.0.segments', 1)->assertSet('prizes.1.segments', 1)
            ->assertSee(__('wheel.pot_loses'))
            ->call('useSuggestedPrice')->assertSet('price', '0.50')
            ->assertDontSee(__('wheel.pot_loses'));
    }

    public function test_free_only_wheel_takes_no_payments(): void
    {
        $this->enable();
        $open = Livewire::test(SpinTheWheel::class)->call('openPurchase');
        $this->actingAs(User::factory()->manager()->create());
        Livewire::test(WheelSettings::class)->set('freeOnly', true)
            ->assertDontSee(__('wheel.deficit'))
            ->call('save')->assertHasNoErrors();

        $this->actingAs($this->player);
        $open->call('confirmPurchase')->assertHasErrors('purchase');
        $this->get(route('games.index'))->assertSee(__('wheel.description_free'));
        Livewire::test(SpinTheWheel::class)
            ->assertSee(__('wheel.free_only_note'))->assertSee(__('wheel.practice'))
            ->assertDontSee(__('wheel.price'))
            ->call('openPurchase')->assertSet('quote', null);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_wheel_says_if_the_player_wins_or_loses(): void
    {
        $this->enable();
        Livewire::test(SpinTheWheel::class)->assertSee([__('wheel.you_win'), __('wheel.you_lose')]);
    }

    public function test_prizes_are_shown_with_the_photo_of_the_product(): void
    {
        $this->enable();
        $this->get(route('games.spin-the-wheel'))->assertSee('<image href="/storage/products/'.Setting::get('default_product_image').'"', false);

        $this->product->image = 'photo.jpg';
        $this->product->save();
        $this->get(route('games.spin-the-wheel'))->assertSee('<image href="/storage/products/photo.jpg"', false)
            ->assertSee(__('wheel.win', ['count' => 1, 'product' => $this->product->name]))->assertSee('class="winner-photo"', false)
            ->assertDontSee('/images/games/prizes/', false);

        $this->actingAs(User::factory()->manager()->create());
        $this->get(route('admin.games.wheel'))->assertSee('/storage/products/photo.jpg', false);
    }

    public function test_settings_show_the_transactions_of_the_wheel(): void
    {
        $other = Transaction::factory()->for($this->player)->create(['type' => Transaction::TYPE_PAYMENT, 'price' => 77]);
        $this->enable();
        $this->spin();
        $this->actingAs(User::factory()->manager()->create());

        Livewire::test(WheelSettings::class)
            ->assertSeeInOrder([__('wheel.transactions'), $this->player->name, __('wheel.award', ['count' => 1, 'product' => $this->product->name])])
            ->assertViewHas('rounds', fn ($rounds) => $rounds->count() === 1 && $rounds->first()->id !== $other->id);

        $payment = Transaction::whereNotNull('game_id')->whereType(Transaction::TYPE_PAYMENT)->sole();
        $this->get(route('admin.transactions.crud', ['query' => $payment->created_at->format('Y-m-d H:i:s'), 'user_id' => $this->player->id]))
            ->assertOk()->assertSee($payment->name);
    }

    public function test_kiosk_lets_a_chosen_user_pay(): void
    {
        Notification::fake();
        $this->player->notify_new_transactions = true;
        $this->player->save();
        $this->enable();
        $this->actingAs(User::findOrFail(1));
        $component = Livewire::test(SpinTheWheel::class)->assertDontSee(__('wheel.personal'))
            ->call('openPurchase')->assertSee(__('components.user_chooser.user'))
            ->call('confirmPurchase')->assertDispatched('inputValidate', 'purchase_user');
        $this->assertDatabaseCount('transactions', 0);

        // The rules of the wheel are checked for the chosen user
        $minor = User::factory()->create(['balance' => 5, 'birthday' => now()->subYears(16)]);
        $component->dispatch('inputValue', 'purchase_user', $minor->id)->assertSee(__('wheel.age'))
            ->call('confirmPurchase')->assertHasErrors('purchase');
        $poor = User::factory()->create(['balance' => .1, 'birthday' => '1990-01-01']);
        $component->dispatch('inputValue', 'purchase_user', $poor->id)->assertHasNoErrors()->assertSee(__('wheel.insufficient'))
            ->call('confirmPurchase')->assertHasErrors('purchase');
        $this->assertDatabaseCount('transactions', 0);

        $component->dispatch('inputValue', 'purchase_user', $this->player->id)->assertDontSee(__('wheel.insufficient'))
            ->call('confirmPurchase')->assertHasNoErrors()->assertDispatched('wheel-spun')
            ->assertSet('quote', null)->assertSet('playerId', null);
        $this->assertSame($this->player->id, Transaction::whereType(Transaction::TYPE_PAYMENT)->sole()->user_id);
        $this->assertSame($this->player->id, Voucher::sole()->user_id);
        $this->assertSame(4.75, $this->player->fresh()->balance);
        Notification::assertSentToTimes($this->player, NewTransaction::class, 1);
    }

    public function test_only_the_kiosk_can_let_another_user_pay(): void
    {
        $this->enable();
        $other = User::factory()->create(['balance' => 5, 'birthday' => '1990-01-01']);
        Livewire::test(SpinTheWheel::class)->call('openPurchase')
            ->dispatch('inputValue', 'purchase_user', $other->id)->assertSet('playerId', null)
            ->call('confirmPurchase')->assertHasNoErrors();
        $this->assertSame($this->player->id, Transaction::whereType(Transaction::TYPE_PAYMENT)->sole()->user_id);

        $quote = GameCheckout::quote($this->wheel->fresh());
        $this->wheel->max_deficit_cents = 10000;
        $this->wheel->save();
        GameCheckout::buy($quote, 'Spin', fn () => [1, null], $other->id);
        $this->assertSame(5.0, $other->fresh()->balance);
    }

    private function spin(): void
    {
        $this->actingAs($this->player);
        Livewire::test(SpinTheWheel::class)->call('openPurchase')->call('confirmPurchase')->assertHasNoErrors();
    }

    public function test_game_entries_cannot_be_edited(): void
    {
        $this->enable();
        $this->spin();
        $this->actingAs(User::factory()->manager()->create());
        Livewire::test(Item::class, ['transaction' => Transaction::whereType(Transaction::TYPE_PAYMENT)->sole()])
            ->assertSee(__('admin/transactions.item.delete'))
            ->assertDontSee(__('admin/transactions.item.edit'))
            ->call('editTransaction')->assertForbidden();
    }

    public function test_deleting_a_payment_undoes_the_whole_spin(): void
    {
        Transaction::factory()->for($this->player)->create(['type' => Transaction::TYPE_DEPOSIT, 'price' => 5]);
        $this->enable();
        $this->spin();
        $voucher = Voucher::sole();
        $this->actingAs(User::factory()->manager()->create());

        Livewire::test(Item::class, ['transaction' => Transaction::whereType(Transaction::TYPE_PAYMENT)->sole()])
            ->set('isDeleting', true)->assertSee(__('admin/transactions.item.delete_game'))
            ->call('deleteTransaction')->assertHasNoErrors();

        $this->assertSoftDeleted($voucher);
        $this->assertSame(0, Transaction::whereNotNull('game_id')->count());
        $this->assertSame(5.0, $this->player->fresh()->balance);
        $this->assertSame(0, $this->wheel->totals()['pot']);
    }

    public function test_deleting_a_payment_keeps_a_used_up_voucher(): void
    {
        Transaction::factory()->for($this->player)->create(['type' => Transaction::TYPE_DEPOSIT, 'price' => 5]);
        $this->enable();
        $this->spin();
        $voucher = Voucher::sole();
        Livewire::test(Create::class)
            ->dispatch('inputValue', 'products', [['product_id' => $this->product->id, 'amount' => 1]])
            ->call('createTransaction')->assertHasNoErrors();
        $this->actingAs(User::factory()->manager()->create());

        Livewire::test(Item::class, ['transaction' => Transaction::whereType(Transaction::TYPE_PAYMENT)->sole()])
            ->call('deleteTransaction')->assertHasNoErrors();

        $this->assertNotSoftDeleted($voucher);
        $this->assertSame(5.0, $this->player->fresh()->balance);
        $this->assertSame(0, $this->wheel->totals()['pot']);
    }

    public function test_won_vouchers_are_on_the_vouchers_page_and_not_on_the_transactions_page(): void
    {
        $this->enable();
        $this->spin();
        $payment = Transaction::whereType(Transaction::TYPE_PAYMENT)->sole();
        $award = Transaction::whereType(Transaction::TYPE_VOUCHER)->sole();
        $this->actingAs(User::factory()->manager()->create());

        $this->get(route('admin.transactions.crud'))->assertOk()
            ->assertSee($payment->name)
            ->assertDontSee($award->name)
            ->assertDontSee(__('wheel.awards'));
        $this->get(route('admin.vouchers.crud'))->assertOk()
            ->assertSee($this->player->name)
            ->assertSee(__('admin/vouchers.item.won'));
    }
}
