<?php

namespace Tests\Feature\Games;

use App\Http\Livewire\Games\DrinkSort;
use App\Models\Game;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Livewire;
use Tests\TestCase;

class DrinkSortTest extends TestCase
{
    private function product(array $attributes): Product
    {
        $product = Product::factory()->create();
        $product->forceFill($attributes)->save();

        return $product;
    }

    public function test_game_over_saves_the_score_and_opens_the_modal(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(DrinkSort::class)
            ->dispatch('gameOver', 31)
            ->assertSet('score', 31)
            ->assertSet('showModal', true)
            ->dispatch('game-over-play-again')
            ->assertSet('showModal', false)
            ->assertDispatched('game-restart');

        $this->assertDatabaseHas('game_scores', [
            'game_id' => Game::where('slug', 'drink-sort')->value('id'),
            'user_id' => $user->id,
            'score' => 31,
        ]);
    }

    public function test_the_photos_of_the_beer_and_wine_products_are_used(): void
    {
        $beer = $this->product(['image' => 'beer.png']);
        $withoutPhoto = $this->product(['image' => null]);
        $inactive = $this->product(['image' => 'old.png', 'active' => false]);
        $wine = $this->product(['image' => 'wine.png']);
        $this->product(['image' => 'chips.png']);
        Setting::set('product_beer_ids', implode(',', [$beer->id, $withoutPhoto->id, $inactive->id]));
        Setting::set('product_wine_ids', (string) $wine->id);
        $this->actingAs(User::factory()->create());

        Livewire::test(DrinkSort::class)->assertViewHas('drinks', [
            'beer' => ['/storage/products/beer.png'],
            'wine' => ['/storage/products/wine.png'],
        ]);
    }

    public function test_the_game_can_be_played_without_product_photos(): void
    {
        Setting::set('product_beer_ids', '');
        Setting::set('product_wine_ids', '');
        $this->actingAs(User::factory()->create());

        Livewire::test(DrinkSort::class)->assertViewHas('drinks', ['beer' => [], 'wine' => []]);
        $this->get(route('games.drink-sort'))->assertOk();
    }

    public function test_migration_can_be_rolled_back_and_run_again(): void
    {
        $migration = require database_path('migrations/2026_12_31_000002_add_drink_sort_game.php');

        $migration->down();
        $this->assertSame(0, Game::withTrashed()->where('slug', 'drink-sort')->count());
        $this->assertDatabaseMissing('settings', ['key' => 'product_wine_ids']);

        $migration->up();
        $this->assertDatabaseHas('games', ['slug' => 'drink-sort', 'name' => 'Biertje vs Wijntje']);
        $this->assertDatabaseHas('settings', ['key' => 'product_wine_ids', 'value' => '']);
    }
}
