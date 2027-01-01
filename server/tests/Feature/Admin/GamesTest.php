<?php

namespace Tests\Feature\Admin;

use App\Models\Game;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GamesTest extends TestCase
{
    public function test_only_games_with_settings_are_shown()
    {
        $this->actingAs(User::factory()->manager()->create());

        $this->get(route('admin.games.index'))->assertOk()
            ->assertSee(route('admin.games.wheel'), false)
            ->assertSee(route('admin.games.race'), false)
            ->assertSee(route('admin.games.poker'), false)
            ->assertDontSee('/admin/games/minesweeper');
        $this->get('/admin/games/minesweeper')->assertNotFound();
    }

    public function test_removed_wanted_game_is_hidden_but_kept_in_the_database()
    {
        $this->actingAs(User::factory()->manager()->create());

        $this->get('/games/wanted')->assertNotFound();
        $this->assertNotNull(Game::onlyTrashed()->where('slug', 'wanted')->first());
        $this->assertFalse(Schema::hasTable('game_assets'));
    }
}
