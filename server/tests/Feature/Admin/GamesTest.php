<?php

namespace Tests\Feature\Admin;

use App\Models\Game;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GamesTest extends TestCase
{
    public function test_removed_wanted_game_is_hidden_but_kept_in_the_database()
    {
        $this->actingAs(User::factory()->manager()->create());

        $this->get('/games/wanted')->assertNotFound();
        $this->assertNotNull(Game::onlyTrashed()->where('slug', 'wanted')->first());
        $this->assertFalse(Schema::hasTable('game_assets'));
    }
}
