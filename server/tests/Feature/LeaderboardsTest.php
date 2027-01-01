<?php

namespace Tests\Feature;

use App\Helpers\Leaderboards as LeaderboardsHelper;
use App\Http\Livewire\Leaderboards;
use App\Models\Game;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Livewire;
use Tests\TestCase;

class LeaderboardsTest extends TestCase
{
    // Test leaderboards page guest
    public function test_leaderboards_guest()
    {
        $this->get(route('leaderboards'))->assertRedirect(route('auth.login'));
    }

    // Test leaderboards page when enabled
    public function test_leaderboards_enabled()
    {
        Setting::set('leaderboards_enabled', 'true');

        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(Leaderboards::class)
            ->assertSee('Meeste biertjes');
    }

    // The games boards show who stakes the most and who wins the most prize value, only when the games are played
    public function test_leaderboards_show_the_biggest_gamblers_and_the_luckiest_guys()
    {
        Setting::set('leaderboards_enabled', 'true');
        $this->actingAs(User::factory()->create(['birthday' => null]));
        Livewire::test(Leaderboards::class)->assertDontSee('Grootste gokverslaafden')->assertDontSee('Meest lucky guys');

        $game = Game::where('slug', 'spin-the-wheel')->firstOrFail();
        [$gambler, $lucky, $drinker] = User::factory()->count(3)->create();
        $round = fn (User $user, int $type, float $price, int $prize = 0) => Transaction::factory()->for($user)
            ->create(['type' => $type, 'game_id' => $game->id, 'price' => $price, 'prize_cost_cents' => $prize ?: null]);
        foreach (range(1, 4) as $_) {
            $round($gambler, Transaction::TYPE_PAYMENT, 1);
        }
        $round($lucky, Transaction::TYPE_PAYMENT, 1);
        $round($lucky, Transaction::TYPE_VOUCHER, 0, 450);
        $round($gambler, Transaction::TYPE_VOUCHER, 0, 120);
        Transaction::factory()->for($drinker)->create(['type' => Transaction::TYPE_PAYMENT, 'price' => 20]);
        $round($gambler, Transaction::TYPE_PAYMENT, 50)->delete();

        $leaderboards = LeaderboardsHelper::get(null, 10);
        $this->assertSame([[$gambler->id, 4.0], [$lucky->id, 1.0]], $leaderboards['biggest_gamblers']->map(fn ($user) => [$user->id, $user->spending])->all());
        $this->assertSame([[$lucky->id, 4.5], [$gambler->id, 1.2]], $leaderboards['luckiest']->map(fn ($user) => [$user->id, $user->spending])->all());
        Livewire::test(Leaderboards::class)->assertSeeInOrder(['Grootste spenders', 'Grootste gokverslaafden', 'Ingezet', $gambler->name, 'Meest lucky guys', 'Gewonnen', $lucky->name]);

        // Minors don't see the gambling boards
        $this->actingAs(User::factory()->create(['birthday' => now()->subYears(12)]));
        Livewire::test(Leaderboards::class)->assertSee('Grootste spenders')->assertDontSee('Grootste gokverslaafden')->assertDontSee('Meest lucky guys');
    }

    // Test leaderboards page when disabled
    public function test_leaderboards_disabled()
    {
        Setting::set('leaderboards_enabled', 'false');

        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('leaderboards'))->assertStatus(403);
    }
}
