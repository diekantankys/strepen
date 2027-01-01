<?php

namespace Tests\Feature\Games;

use App\Http\Livewire\Admin\Games\PokerSettings;
use App\Http\Livewire\Games\Kroegpoker;
use App\Models\Game;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Voucher;
use App\Services\PictureHand;
use Livewire;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tests\TestCase;

class KroegpokerTest extends TestCase
{
    private Game $poker;

    private Product $beer;

    private Product $cola;

    private User $player;

    protected function setUp(): void
    {
        parent::setUp();
        $this->poker = Game::where('slug', 'kroegpoker')->firstOrFail();
        $this->beer = Product::factory()->create(['name' => 'Test beer', 'price' => 1]);
        $this->cola = Product::factory()->create(['name' => 'Test cola', 'price' => 3, 'image' => 'cola-photo.jpg']);
        $this->player = User::factory()->create(['balance' => 100, 'birthday' => '1990-01-01']);
        $this->actingAs($this->player);
    }

    private function enable(int $deficit = 100000): void
    {
        $this->poker->enabled = true;
        $this->poker->max_deficit_cents = $deficit;
        $this->poker->save();
        $this->poker->prizes()->create(['product_id' => $this->beer->id, 'amount' => 1, 'segments' => 2]);
        $this->poker->prizes()->create(['product_id' => $this->cola->id, 'amount' => 2, 'segments' => 4]);
    }

    private function shuffle(int $seed): void
    {
        $this->app->instance(Randomizer::class, new Randomizer(new Mt19937($seed)));
    }

    public function test_hands_are_ranked_like_picture_poker(): void
    {
        $this->assertSame([6, 5], PictureHand::score([5, 5, 5, 5, 5]));
        $this->assertSame([5, 0, 3], PictureHand::score([0, 3, 0, 0, 0]));
        $this->assertSame([4, 1, 4], PictureHand::score([4, 1, 1, 4, 1]));
        $this->assertSame([3, 2, 5, 0], PictureHand::score([2, 0, 2, 5, 2]));
        $this->assertSame([2, 4, 1, 0], PictureHand::score([1, 4, 0, 1, 4]));
        $this->assertSame([1, 3, 5, 2, 0], PictureHand::score([3, 0, 5, 3, 2]));
        $this->assertSame([0, 5, 4, 3, 2, 1], PictureHand::score([1, 2, 3, 4, 5]));

        $compare = fn ($a, $b) => PictureHand::compare(PictureHand::score($a), PictureHand::score($b));
        // A better kind of hand always wins, even with lower pictures
        $this->assertSame(1, $compare([0, 0, 1, 1, 2], [5, 5, 4, 3, 2]));
        // The same kind is decided by the pictures of the groups, then the other cards
        $this->assertSame(1, $compare([5, 5, 0, 1, 2], [4, 4, 3, 2, 1]));
        $this->assertSame(-1, $compare([3, 3, 0, 1, 2], [3, 3, 0, 1, 4]));
        $this->assertSame(0, $compare([3, 3, 0, 1, 2], [2, 1, 3, 0, 3]));
    }

    public function test_the_dealer_keeps_her_groups_or_her_highest_picture(): void
    {
        $this->assertSame([true, false, true, false, false], PictureHand::dealerHolds([2, 0, 2, 5, 1]));
        $this->assertSame([false, false, false, true, false], PictureHand::dealerHolds([1, 2, 3, 5, 0]));
        $this->assertSame([true, true, true, true, true], PictureHand::dealerHolds([1, 1, 4, 4, 1]));
    }

    public function test_a_deal_uses_all_thirty_cards_once(): void
    {
        $deal = PictureHand::deal(new Randomizer(new Mt19937(3)));
        $this->assertCount(5, $deal['cards']);
        $this->assertCount(5, $deal['dealer']);
        $this->assertSame(array_fill(0, 6, 5), array_values(array_count_values([...$deal['cards'], ...$deal['dealer'], ...$deal['deck']])));
    }

    public function test_off_by_default_and_set_up_by_a_manager(): void
    {
        $this->get(route('games.index'))->assertDontSee(route('games.kroegpoker'));
        $this->get(route('games.kroegpoker'))->assertNotFound();
        $this->get(route('admin.games.poker'))->assertForbidden();

        $this->actingAs(User::factory()->manager()->create());
        $this->get(route('admin.games.index'))->assertOk()->assertSee(route('admin.games.poker'));
        // Every winning hand has a row, the best one first, and a hand without a product has no voucher
        $settings = Livewire::test(PokerSettings::class)->assertCount('prizes', 6)
            ->assertSet('prizes.0.segments', 6)->assertSet('prizes.5.segments', 1)
            ->assertSee(__('poker.hands.full_house'))->assertSee(__('poker.fixed_help'))
            ->set('enabled', true)
            ->call('save')->assertHasErrors('prizes')->assertSee(__('poker.no_prizes'))
            ->set('prizes.4.product', $this->beer->id)
            ->set('prizes.1.product', $this->cola->id)->set('prizes.1.amount', 3)
            ->call('save')->assertHasNoErrors();
        $this->assertSame([[$this->cola->id, 3, 5], [$this->beer->id, 1, 2]],
            $this->poker->prizes()->get()->map(fn ($prize) => [$prize->product_id, $prize->amount, $prize->segments])->all());

        // Saved hands come back in their own row
        Livewire::test(PokerSettings::class)->assertCount('prizes', 6)
            ->assertSet('prizes.1.product', $this->cola->id)->assertSet('prizes.4.product', $this->beer->id)
            ->assertSet('prizes.0.product', null)
            ->assertSee('/storage/products/cola-photo.jpg', false);

        $this->actingAs($this->player);
        $this->get(route('games.index'))->assertSee(route('games.kroegpoker'))->assertSee(__('poker.description'));
        $this->get(route('games.kroegpoker'))->assertOk()->assertSee('Test cola')
            ->assertSee(__('poker.hands.four_of_a_kind'))->assertDontSee(__('poker.hands.full_house'))
            ->assertSee('/storage/products/cola-photo.jpg', false)->assertDontSee('/images/games/poker/', false);
    }

    public function test_a_paid_hand_keeps_its_cards_secret_until_the_showdown(): void
    {
        $this->enable();
        $this->shuffle(7);
        $component = Livewire::test(Kroegpoker::class)->call('openPurchase')->assertSee(__('poker.notice'))
            ->call('confirmPurchase')->assertHasNoErrors()->assertDispatched('poker-dealt');

        $payment = Transaction::whereType(Transaction::TYPE_PAYMENT)->sole();
        $state = $payment->game_state;
        $this->assertSame($state['cards'], $component->effects['dispatches'][0]['params']['cards']);
        $this->assertNull($payment->game_result);
        $this->assertArrayNotHasKey('game_state', $payment->toArray());
        $this->assertSame(99.75, $this->player->fresh()->balance);

        // Coming back continues the same hand, without showing the cards of the dealer
        $this->get(route('games.kroegpoker'))->assertSee(json_encode($state['cards']))->assertDontSee(json_encode($state['dealer']));
        Livewire::test(Kroegpoker::class)->call('openPurchase')->assertSet('quote', null)
            ->call('practice')->assertSet('practiceHand', null);

        $holds = [true, false, true, false, true];
        $show = PictureHand::showdown($state, $holds);
        Livewire::test(Kroegpoker::class)->call('draw', $holds)->assertDispatched('poker-shown', fn ($name, $params) => $params['dealer'] === $show['dealer'] && $params['cards'] === $show['cards']);
        $payment->refresh();
        $this->assertNull($payment->game_state);
        $this->assertSame($show['hand'] * 10 + $show['dealerHand'], $payment->game_result);

        // A hand is only finished once
        Livewire::test(Kroegpoker::class)->call('draw', $holds)->assertNotDispatched('poker-shown');
        $this->assertSame(1, Transaction::whereType(Transaction::TYPE_PAYMENT)->count());
    }

    public function test_only_a_win_over_the_dealer_with_a_prize_hand_gives_a_voucher(): void
    {
        $this->enable();
        $outcomes = [];
        for ($seed = 0; $seed < 80; $seed++) {
            $this->shuffle($seed);
            Livewire::test(Kroegpoker::class)->call('openPurchase')->call('confirmPurchase')->assertHasNoErrors();
            $payment = Transaction::whereType(Transaction::TYPE_PAYMENT)->orderByDesc('id')->firstOrFail();
            // Keep every group, like the dealer does
            $holds = PictureHand::dealerHolds($payment->game_state['cards']);
            $show = PictureHand::showdown($payment->game_state, $holds);
            Livewire::test(Kroegpoker::class)->call('draw', $holds);

            $award = Transaction::whereType(Transaction::TYPE_VOUCHER)->where('purchase_id', $payment->purchase_id)->first();
            $prize = $show['outcome'] > 0 ? ($show['hand'] >= 4 ? [$this->cola->id, 2] : ($show['hand'] >= 2 ? [$this->beer->id, 1] : null)) : null;
            $this->assertSame($prize, $award ? [$award->awardedVoucher->product_id, $award->awardedVoucher->amount] : null);
            $outcomes[$show['outcome']] = true;
        }

        $this->assertArrayHasKey(1, $outcomes);
        $this->assertArrayHasKey(-1, $outcomes);
        $costs = Voucher::all()->sum(fn ($voucher) => $voucher->product_id === $this->cola->id ? 600 : 100);
        $this->assertSame(80 * 25 - $costs, $this->poker->totals()['pot']);
        $this->assertSame(0, Transaction::whereNotNull('game_state')->count());
    }

    public function test_free_hands_take_no_payments(): void
    {
        $this->enable();
        $this->shuffle(1);
        Livewire::test(Kroegpoker::class)->call('practice')->assertDispatched('poker-dealt')
            ->call('draw', [true, true, true, true, true])->assertDispatched('poker-shown')->assertSet('practiceHand', null);

        $this->poker->free_only = true;
        $this->poker->save();
        Livewire::test(Kroegpoker::class)->assertSee(__('poker.free_only_note'))
            ->call('openPurchase')->assertSet('quote', null);
        $this->assertDatabaseCount('transactions', 0);
        $this->get(route('games.index'))->assertSee(__('poker.description_free'));
    }

    public function test_the_pot_must_cover_the_best_prize(): void
    {
        $this->enable(deficit: 500);
        Livewire::test(Kroegpoker::class)->assertSee(__('poker.empty'))
            ->call('openPurchase')->assertSet('quote', null);
    }

    public function test_free_only_needs_no_prize_or_payment(): void
    {
        $this->actingAs(User::factory()->manager()->create());
        Livewire::test(PokerSettings::class)->set('freeOnly', true)->set('enabled', true)
            ->call('save')->assertHasNoErrors();
        Livewire::test(Kroegpoker::class)->call('practice')->assertDispatched('poker-dealt');
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_open_hands_reserve_their_original_prizes(): void
    {
        $this->enable(deficit: 575);
        $this->shuffle(1);
        $table = Livewire::test(Kroegpoker::class)->call('openPurchase')
            ->assertSee('/storage/products/cola-photo.jpg', false)->call('confirmPurchase');
        $payment = Transaction::sole();
        $this->assertSame(600, $payment->game_reserve_cents);

        $this->actingAs(User::factory()->create(['balance' => 100, 'birthday' => '1990-01-01']));
        Livewire::test(Kroegpoker::class)->assertSee(__('poker.empty'))->call('openPurchase')->assertSet('quote', null);

        $this->actingAs($this->player);
        $this->poker->prizes()->delete();
        $table->call('draw', PictureHand::dealerHolds($payment->game_state['cards']))
            ->assertDispatched('poker-shown', fn ($name, $params) => $params['image'] === '/storage/products/cola-photo.jpg');
        $this->assertSame($this->cola->id, Voucher::sole()->product_id);
        $this->assertSame(-575, $this->poker->totals()['pot']);
        $this->assertNull($payment->fresh()->game_reserve_cents);
    }

    public function test_an_old_tab_cannot_draw_a_new_paid_hand(): void
    {
        $this->enable();
        $old = Livewire::test(Kroegpoker::class)->call('openPurchase')->call('confirmPurchase');
        Livewire::test(Kroegpoker::class)->call('draw', [])->call('openPurchase')->call('confirmPurchase');
        $old->call('draw', [])->assertNotDispatched('poker-shown');
        $this->assertSame(1, Transaction::whereNotNull('game_state')->count());
    }

    public function test_kiosk_continues_the_open_hand_of_a_player(): void
    {
        $this->enable(deficit: 575);
        $this->shuffle(2);
        $this->actingAs(User::findOrFail(1));
        Livewire::test(Kroegpoker::class)->call('openPurchase')
            ->dispatch('inputValue', 'purchase_user', $this->player->id)
            ->call('confirmPurchase')->assertHasNoErrors()->assertDispatched('poker-dealt');
        $payment = Transaction::whereType(Transaction::TYPE_PAYMENT)->sole();
        $this->assertSame($this->player->id, $payment->user_id);

        // The kiosk page was closed, choosing the player again does not pay twice
        $component = Livewire::test(Kroegpoker::class)->call('openPurchase')->assertSee(__('poker.resume_note'))
            ->dispatch('inputValue', 'purchase_user', $this->player->id)
            ->call('confirmPurchase', true)->assertDispatched('poker-dealt')->assertSet('handId', $payment->id);
        $this->assertSame(1, Transaction::whereType(Transaction::TYPE_PAYMENT)->count());
        $component->call('draw', [true, true, true, true, true])->assertDispatched('poker-shown');
        $this->assertNull($payment->fresh()->game_state);
        $this->assertSame(99.75, $this->player->fresh()->balance);
    }
}
