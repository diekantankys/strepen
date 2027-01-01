<?php

namespace Tests\Feature\Api;

use App\Models\ApiKey;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ApiLeaderboardsAndBalanceTest extends TestCase
{
    private function authGet(User $user, string $route, array $params = [])
    {
        // Sanctum caches the authenticated user between requests in one test
        Auth::forgetGuards();

        return $this->getJson(
            route($route, array_merge(['api_key' => ApiKey::first()->key], $params)),
            ['Authorization' => 'Bearer '.$user->createToken('test token')->plainTextToken],
        );
    }

    public function test_leaderboards_return_ranked_users_and_totals()
    {
        Setting::set('leaderboards_enabled', 'true');
        $beer = Product::factory()->create();
        Setting::set('product_beer_ids', (string) $beer->id);

        $user = User::factory()->create();
        $bigDrinker = User::factory()->create();
        $transaction = Transaction::factory()->for($bigDrinker)->create(['price' => 6]);
        $transaction->products()->attach($beer, ['price' => 1.5, 'amount' => 4]);

        $this->authGet($user, 'api.leaderboards.index', ['range' => 'month', 'limit' => 5])
            ->assertOk()
            ->assertJsonPath('range', 'month')
            ->assertJsonPath('change_period', null)
            ->assertJsonPath('best_beer.0.user.id', $bigDrinker->id)
            ->assertJsonPath('best_beer.0.amount', 4)
            ->assertJsonPath('best_spenders.0.spending', 6)
            // The gambling boards only come in the list of boards
            ->assertJsonMissingPath('biggest_gamblers')->assertJsonMissingPath('luckiest')
            ->assertJsonPath('live.beer.amount', 4)
            ->assertJsonPath('live_best_spenders.0.beer', 4)
            ->assertJsonPath('totals.beer', 4)
            ->assertJsonCount(3, 'best_soda');
    }

    public function test_leaderboards_list_the_boards_for_the_apps_in_the_language_of_the_user()
    {
        Setting::set('leaderboards_enabled', 'true');
        $beer = Product::factory()->create();
        Setting::set('product_beer_ids', (string) $beer->id);
        $user = User::factory()->create(['language' => User::LANGUAGE_ENGLISH, 'birthday' => now()->subYears(12)]);
        $transaction = Transaction::factory()->for($user)->create(['price' => 6]);
        $transaction->products()->attach($beer, ['price' => 1.5, 'amount' => 4]);
        // A played paid game fills the gambling boards, a minor does not see them
        Transaction::factory()->for($user)->create(['type' => Transaction::TYPE_PAYMENT, 'game_id' => 1, 'price' => 1]);

        $response = $this->authGet($user, 'api.leaderboards.index', ['range' => 'month'])
            ->assertOk()
            ->assertJsonPath('boards.0.key', 'best_beer')
            ->assertJsonPath('boards.0.title', __('leaderboards.best_beer_header', [], 'en'))
            ->assertJsonPath('boards.0.value_title', __('leaderboards.amount', [], 'en'))
            ->assertJsonPath('boards.0.money', false)
            ->assertJsonPath('boards.0.items.0.user.id', $user->id)
            ->assertJsonPath('boards.0.items.0.value', 4)
            ->assertJsonPath('boards.0.items.0.change', null)
            ->assertJsonPath('boards.3.title', __('leaderboards.best_spenders_header', [], 'en'))
            ->assertJsonPath('boards.3.money', true);
        $this->assertSame(['best_beer', 'best_soda', 'best_snacks', 'best_spenders', 'best_balance', 'worst_balance'], $response->json('boards.*.key'));
    }

    public function test_leaderboards_list_the_gambling_boards_only_for_adults_and_users_without_a_birthday()
    {
        Setting::set('leaderboards_enabled', 'true');
        $adult = User::factory()->create(['birthday' => now()->subYears(30)]);
        Transaction::factory()->for($adult)->create(['type' => Transaction::TYPE_PAYMENT, 'game_id' => 1, 'price' => 1]);

        foreach ([$adult, User::factory()->create(['birthday' => null])] as $user) {
            $this->assertContains('biggest_gamblers',
                $this->authGet($user, 'api.leaderboards.index', ['range' => 'month'])->assertOk()->json('boards.*.key'));
        }
    }

    public function test_leaderboards_use_month_change_and_default_range()
    {
        Setting::set('leaderboards_enabled', 'true');
        $user = User::factory()->create();

        $this->authGet($user, 'api.leaderboards.index', ['range' => 'unknown'])
            ->assertOk()
            ->assertJsonPath('range', null)
            ->assertJsonPath('start_date', date('Y-01-01'))
            ->assertJsonPath('change_period', 'month');
    }

    public function test_leaderboards_disabled_only_for_normal_users()
    {
        Setting::set('leaderboards_enabled', 'false');

        $this->authGet(User::factory()->create(), 'api.leaderboards.index')->assertStatus(403);
        $this->authGet(User::factory()->manager()->create(), 'api.leaderboards.index')->assertOk();
    }

    public function test_balance_chart_returns_daily_balances()
    {
        $user = User::factory()->create();
        Transaction::factory()->for($user)->create(['type' => Transaction::TYPE_DEPOSIT, 'price' => 20]);
        Transaction::factory()->for($user)->create(['price' => 5]);

        $this->authGet($user, 'api.users.show_balance_chart', ['user' => $user])
            ->assertOk()
            ->assertJsonPath('0.date', date('Y-m-d'))
            ->assertJsonPath('0.balance', 15);
    }

    public function test_balance_chart_validates_dates_and_owner()
    {
        $user = User::factory()->create();

        $this->authGet($user, 'api.users.show_balance_chart', ['user' => $user, 'start_date' => 'nope'])
            ->assertStatus(400);
        $this->authGet(User::factory()->create(), 'api.users.show_balance_chart', ['user' => $user])
            ->assertStatus(403);
        $this->authGet(User::factory()->manager()->create(), 'api.users.show_balance_chart', ['user' => $user])
            ->assertOk();
    }

    public function test_balance_chart_uses_given_dates()
    {
        $user = User::factory()->create();
        Transaction::factory()->for($user)->create(['type' => Transaction::TYPE_DEPOSIT, 'price' => 20, 'created_at' => now()->subDays(5)]);
        Transaction::factory()->for($user)->create(['price' => 5, 'created_at' => now()->subDays(2)]);

        $this->authGet($user, 'api.users.show_balance_chart', [
            'user' => $user,
            'start_date' => now()->subDays(3)->format('Y-m-d'),
            'end_date' => now()->subDay()->format('Y-m-d'),
        ])
            ->assertOk()
            ->assertJsonCount(3)
            ->assertJsonPath('0.date', now()->subDays(3)->format('Y-m-d'))
            ->assertJsonPath('0.balance', 20)
            ->assertJsonPath('2.balance', 15);
    }
}
