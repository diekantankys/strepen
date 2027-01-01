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
                ->assertSee(__('games.versus_two'))->assertDontSee('versus-dialogs', false);
        }
        foreach (['minesweeper', 'drink-sort'] as $slug) {
            $this->get(route('games.'.$slug))->assertOk()->assertDontSee('versus-bar', false);
        }
    }

    public function test_after_a_round_both_players_save_their_best_score_for_a_user_once(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create(['firstname' => 'Wilhelmina']);
        $this->actingAs($user);
        $game = Game::where('slug', 'crossy-road')->firstOrFail();
        GameScore::create(['game_id' => $game->id, 'user_id' => $other->id, 'score' => 50]);

        Livewire::test(CrossyRoad::class)
            ->assertSet('versusUserIds', [$user->id, null])
            ->dispatch('versusOver', [12, 30])
            ->assertSet('versusScores', [12, 30])
            ->assertSeeInOrder(['versus-dialogs', '12', __('games.versus_save'), '30', __('games.versus_save')], false)
            ->dispatch('inputValue', 'versus_user_2', $other->id)
            ->call('saveVersus', 0)
            ->call('saveVersus', 1)
            ->call('saveVersus', 1)
            ->assertSet('versusSaved', [true, true])
            ->assertSee(__('games.versus_saved', ['name' => $other->name]));

        $this->assertSame(12, GameScore::where('game_id', $game->id)->where('user_id', $user->id)->sole()->score);
        $this->assertSame(50, GameScore::where('game_id', $game->id)->where('user_id', $other->id)->sole()->score);
        $this->assertSame(2, GameScore::count());
    }

    public function test_players_without_an_active_user_save_anonymous(): void
    {
        $this->actingAs(User::findOrFail(1));
        $inactive = User::factory()->create(['active' => false]);

        Livewire::test(FlappyBird::class)
            ->assertSet('versusUserIds', [null, null])
            ->call('saveVersus', 0)
            ->dispatch('versusOver', [8, -1])
            ->assertSet('versusScores', null)
            ->dispatch('versusOver', [8, 9])
            ->dispatch('inputValue', 'versus_user_1', $inactive->id)
            ->dispatch('inputValue', 'versus_user_2', 1)
            ->assertSet('versusUserIds', [null, null])
            ->call('saveVersus', 0)
            ->call('saveVersus', 1);

        // Only the best anonymous score of the month is kept
        $this->assertSame([8, 9], GameScore::whereNull('user_id')->orderBy('id')->pluck('score')->all());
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
