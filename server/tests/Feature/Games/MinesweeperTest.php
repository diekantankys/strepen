<?php

namespace Tests\Feature\Games;

use App\Http\Livewire\Games\Minesweeper;
use App\Models\Game;
use App\Models\User;
use Livewire;
use Tests\TestCase;

class MinesweeperTest extends TestCase
{
    public function test_game_over_saves_the_score_and_opens_the_modal(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(Minesweeper::class)
            ->dispatch('gameOver', 74)
            ->assertSet('score', 74)
            ->assertSet('showModal', true);

        $this->assertDatabaseHas('game_scores', [
            'game_id' => Game::where('slug', 'minesweeper')->value('id'),
            'user_id' => $user->id,
            'score' => 74,
        ]);
    }

    public function test_play_again_closes_the_modal_and_restarts(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Minesweeper::class)
            ->dispatch('gameOver', 12)
            ->dispatch('game-over-play-again')
            ->assertSet('showModal', false)
            ->assertDispatched('game-restart');
    }

    public function test_migration_can_be_rolled_back_and_run_again(): void
    {
        $migration = require database_path('migrations/2026_12_29_000001_add_minesweeper_game.php');

        $migration->down();
        $this->assertSame(0, Game::withTrashed()->where('slug', 'minesweeper')->count());

        $migration->up();
        $this->assertDatabaseHas('games', ['slug' => 'minesweeper', 'name' => 'Kateralarm']);
    }
}
