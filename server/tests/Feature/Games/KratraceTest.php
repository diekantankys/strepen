<?php

namespace Tests\Feature\Games;

use App\Http\Livewire\Admin\Games\RaceSettings;
use App\Http\Livewire\Games\Kratrace;
use App\Models\Game;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Voucher;
use Livewire;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tests\TestCase;

class KratraceTest extends TestCase
{
    private Game $race;

    private Product $beer;

    private Product $cola;

    private User $player;

    protected function setUp(): void
    {
        parent::setUp();
        $this->race = Game::where('slug', 'kratrace')->firstOrFail();
        $this->beer = Product::factory()->create(['name' => 'Test beer', 'price' => 1]);
        $this->cola = Product::factory()->create(['name' => 'Test cola', 'price' => 3]);
        $this->player = User::factory()->create(['balance' => 100, 'birthday' => '1990-01-01']);
        $this->actingAs($this->player);
    }

    private function enable(int $beer = 75, int $cola = 25, int $deficit = 100000): void
    {
        $this->race->enabled = true;
        $this->race->max_deficit_cents = $deficit;
        $this->race->save();
        $this->race->prizes()->create(['product_id' => $this->beer->id, 'amount' => 1, 'segments' => $beer]);
        $this->race->prizes()->create(['product_id' => $this->cola->id, 'amount' => 2, 'segments' => $cola]);
    }

    private function race(int $pick, int $seed): Transaction
    {
        $this->app->instance(Randomizer::class, new Randomizer(new Mt19937($seed)));
        Livewire::test(Kratrace::class)->call('openPurchase', $pick)->call('confirmPurchase')
            ->assertHasNoErrors()->assertDispatched('race-run');

        return Transaction::whereType(Transaction::TYPE_PAYMENT)->orderByDesc('id')->firstOrFail();
    }

    public function test_off_by_default_and_visible_when_a_manager_turns_it_on(): void
    {
        $this->get(route('games.index'))->assertDontSee(route('games.kratrace'));
        $this->get(route('games.kratrace'))->assertNotFound();
        $this->get(route('admin.games.race'))->assertForbidden();

        $this->actingAs(User::factory()->manager()->create());
        $this->get(route('admin.games.index'))->assertOk()->assertSee(route('admin.games.race'));
        $settings = Livewire::test(RaceSettings::class)->assertCount('prizes', 4)
            ->assertSet('prizes.0.segments', 25)
            ->set('enabled', true)
            ->call('removePrize', 3)->call('removePrize', 2)
            ->set('prizes.0.product', $this->beer->id)->set('prizes.1.product', $this->cola->id)
            ->set('prizes.0.segments', 60)
            ->call('save')->assertHasErrors('prizes')->assertSee(__('race.not_complete'))
            ->set('prizes.1.segments', 40)
            ->call('save')->assertHasNoErrors();
        $this->assertSame([60, 40], $this->race->prizes()->pluck('segments')->all());
        $settings->call('removePrize', 1)->set('prizes.0.segments', 100)->call('save')->assertHasErrors('prizes');

        $this->actingAs($this->player);
        $this->get(route('games.index'))->assertSee(route('games.kratrace'))->assertSee(__('race.description'));
        $this->get(route('games.kratrace'))->assertOk()->assertSee('Test beer')->assertDontSee('60%');
    }

    public function test_chances_can_be_shared_evenly(): void
    {
        $this->actingAs(User::factory()->manager()->create());
        Livewire::test(RaceSettings::class)
            ->call('addPrize')->call('addPrize')->assertCount('prizes', 6)
            ->call('addPrize')->assertCount('prizes', 6)
            ->call('shareEvenly')
            ->assertSet('prizes.0.segments', 17)->assertSet('prizes.5.segments', 16)
            ->assertSee('100%');
    }

    public function test_chances_are_balanced_with_the_current_product_prices(): void
    {
        $this->actingAs(User::factory()->manager()->create());
        $beer = Product::factory()->create(['price' => 1]);
        $wine = Product::factory()->create(['price' => 3]);
        $settings = Livewire::test(RaceSettings::class)
            ->call('balance')->assertHasErrors('prizes')
            ->call('removePrize', 3)->call('removePrize', 2)
            ->set('prizes.0.product', $beer->id)->set('prizes.1.product', $wine->id)
            ->call('balance')->assertHasNoErrors()
            ->assertSet('prizes.0.segments', 75)->assertSet('prizes.1.segments', 25);

        // Both racers are worth 75 cents, which is 90% of 83 cents
        $settings->call('useSuggestedPrice')->assertSet('price', '0.85');

        $wine->price = 1;
        $wine->save();
        $settings->call('balance')->assertSet('prizes.0.segments', 50)->assertSet('prizes.1.segments', 50)
            ->set('payout', 101)->call('balance')->assertHasErrors('payout');
    }

    public function test_only_the_chosen_racer_wins_a_voucher_and_the_odds_are_right(): void
    {
        $this->enable();
        $wins = 0;
        for ($seed = 0; $seed < 120; $seed++) {
            $payment = $this->race(1, $seed);
            $award = Transaction::whereType(Transaction::TYPE_VOUCHER)->where('purchase_id', $payment->purchase_id)->first();
            $this->assertSame($payment->game_result === 1, $award !== null);
            if ($award !== null) {
                $wins++;
                $this->assertSame([$this->cola->id, 2], [$award->awardedVoucher->product_id, $award->awardedVoucher->amount]);
            }
        }

        // 25% of 120 races is 30, with some room for chance
        $this->assertEqualsWithDelta(30, $wins, 14);
        $this->assertSame($wins, Voucher::count());
        $this->assertSame(120 * 25 - $wins * 600, $this->race->totals()['pot']);
        $this->assertEqualsWithDelta(70, $this->player->fresh()->balance, .001);
        $this->assertSame(0, $this->game('spin-the-wheel')->totals()['spins']);
    }

    private function game(string $slug): Game
    {
        return Game::where('slug', $slug)->firstOrFail();
    }

    public function test_only_racers_that_the_pot_can_pay_can_be_picked(): void
    {
        $this->enable(deficit: 75);
        Livewire::test(Kratrace::class)->assertSee(__('race.locked'))
            ->call('openPurchase', 1)->assertSet('quote', null)
            ->call('openPurchase', 9)->assertSet('quote', null)
            ->call('openPurchase', 0)->assertSet('quote.pick', 0)
            ->assertSee(__('race.notice'));

        // The pick can not be changed after the offer
        $component = Livewire::test(Kratrace::class)->call('openPurchase', 0);
        $this->race->prizes()->where('product_id', $this->beer->id)->update(['segments' => 10]);
        $component->call('confirmPurchase')->assertHasErrors('purchase');
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_only_games_with_a_stake_have_a_gambling_label(): void
    {
        $this->get(route('games.index'))->assertDontSee(__('games.gambling'));
        $this->enable();
        $this->get(route('games.index'))->assertSee(__('games.gambling'));
        $this->race->free_only = true;
        $this->race->save();
        $this->get(route('games.index'))->assertSee(route('games.kratrace'))->assertDontSee(__('games.gambling'));
    }

    public function test_free_only_race_takes_no_payments(): void
    {
        $this->enable();
        $this->race->free_only = true;
        $this->race->save();
        Livewire::test(Kratrace::class)->assertSee(__('wheel.free_only_note'))->assertSee(__('race.practice'))
            ->call('openPurchase', 0)->assertSet('quote', null)
            ->call('confirmPurchase');
        $this->assertDatabaseCount('transactions', 0);
        $this->get(route('games.index'))->assertSee(__('race.description_free'));
    }

    public function test_race_says_if_the_player_wins_or_loses(): void
    {
        $this->enable();
        Livewire::test(Kratrace::class)->assertSee([__('wheel.you_win'), __('wheel.you_lose')]);
    }

    public function test_racers_are_the_photos_of_the_products(): void
    {
        $this->enable();
        $this->beer->image = 'beer-photo.jpg';
        $this->beer->save();

        $component = Livewire::test(Kratrace::class);
        $component->assertViewHas('racers', fn ($racers) => array_column($racers, 'image') === ['/storage/products/beer-photo.jpg', '/storage/products/'.Setting::get('default_product_image')]);
        $component->assertSeeHtml('<img src="/storage/products/beer-photo.jpg"')
            ->assertDontSeeHtml('/images/games/prizes/')
            ->assertSeeHtml('class="winner-photo"')
            ->call('openPurchase', 0)->assertSet('quote.prizes.0.image', '/storage/products/beer-photo.jpg');
    }

    public function test_kiosk_lets_a_chosen_user_pay(): void
    {
        $this->enable(100, 1);
        $this->app->instance(Randomizer::class, new Randomizer(new Mt19937(1)));
        $this->actingAs(User::findOrFail(1));
        Livewire::test(Kratrace::class)->call('openPurchase', 0)
            ->call('confirmPurchase')->assertDispatched('inputValidate', 'purchase_user')
            ->dispatch('inputValue', 'purchase_user', $this->player->id)
            ->call('confirmPurchase')->assertHasNoErrors()->assertDispatched('race-run');
        $this->assertSame($this->player->id, Transaction::whereType(Transaction::TYPE_PAYMENT)->sole()->user_id);
        $this->assertSame(99.75, $this->player->fresh()->balance);
    }
}
