<?php

namespace Tests\Feature\Games;

use App\Http\Livewire\Games\CrossyRoad;
use App\Http\Livewire\Games\FlappyBird;
use App\Models\Game;
use App\Models\GameScore;
use App\Models\User;
use Livewire;
use Tests\TestCase;

class VersusTest extends TestCase
{
    public function test_only_flappy_bird_and_crossy_road_can_be_played_by_two_players(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['flappy-bird', 'crossy-road'] as $slug) {
            $this->get(route('games.'.$slug))->assertOk()
                ->assertSeeInOrder(['data-players="1"', 'class="versus-side"', 'class="versus-bar"', 'data-players="2"'], false)
                ->assertSee(__('games.versus_two'));
        }
        foreach (['minesweeper', 'drink-sort'] as $slug) {
            $this->get(route('games.'.$slug))->assertOk()->assertDontSee('versus-bar', false);
        }
    }

    public function test_both_players_save_their_best_score_for_the_chosen_users(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user);
        $game = Game::where('slug', 'crossy-road')->firstOrFail();
        GameScore::create(['game_id' => $game->id, 'user_id' => $other->id, 'score' => 50]);

        Livewire::test(CrossyRoad::class)
            ->assertSet('versusUserIds', [$user->id, null])
            ->dispatch('inputValue', 'versus_user_2', $other->id)
            ->assertSet('versusUserIds', [$user->id, $other->id])
            ->dispatch('versusOver', [12, 30]);

        $this->assertSame(12, GameScore::where('game_id', $game->id)->where('user_id', $user->id)->sole()->score);
        $this->assertSame(50, GameScore::where('game_id', $game->id)->where('user_id', $other->id)->sole()->score);
    }

    public function test_players_without_an_active_user_save_nothing(): void
    {
        $this->actingAs(User::findOrFail(1));
        $inactive = User::factory()->create(['active' => false]);

        Livewire::test(FlappyBird::class)
            ->assertSet('versusUserIds', [null, null])
            ->dispatch('inputValue', 'versus_user_1', $inactive->id)
            ->dispatch('inputValue', 'versus_user_2', 1)
            ->assertSet('versusUserIds', [null, null])
            ->dispatch('versusOver', [8, 9]);

        $this->assertSame(0, GameScore::count());
    }

    public function test_the_user_of_the_kiosk_game_over_still_works(): void
    {
        $this->actingAs(User::findOrFail(1));
        $user = User::factory()->create();

        Livewire::test(FlappyBird::class)
            ->dispatch('gameOver', 5)
            ->dispatch('inputValue', 'game_user', $user->id)
            ->assertSet('selectedUserId', $user->id)
            ->assertSet('versusUserIds', [null, null]);
    }
}
