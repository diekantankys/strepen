<?php

namespace Tests\Feature;

use App\Helpers\Leaderboards;
use App\Http\Livewire\Games\FlappyBird;
use App\Http\Livewire\Posts\Comments;
use App\Models\Game;
use App\Models\GameScore;
use App\Models\Post;
use App\Models\User;
use Livewire;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Tests\TestCase;

class KioskRestrictionsTest extends TestCase
{
    public function test_kiosk_user_can_not_comment()
    {
        $post = Post::factory()->for(User::factory()->manager()->create())->create();
        $this->actingAs(User::find(1));

        Livewire::test(Comments::class, ['post' => $post])
            ->set('body', 'Hello')
            ->call('submitComment')
            ->assertForbidden();
        $this->assertDatabaseCount('post_comments', 0);
    }

    public function test_normal_user_can_not_save_game_score_for_other_user()
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(FlappyBird::class)
            ->dispatch('gameOver', 10)
            ->dispatch('inputValue', 'game_user', $other->id)
            ->assertSet('selectedUserId', $user->id);

        $gameId = Game::where('slug', 'flappy-bird')->value('id');
        $this->assertDatabaseHas('game_scores', ['game_id' => $gameId, 'user_id' => $user->id, 'score' => 10]);
        $this->assertDatabaseMissing('game_scores', ['user_id' => $other->id]);
    }

    public function test_game_score_properties_are_locked()
    {
        $this->actingAs(User::factory()->create());

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(FlappyBird::class)->set('persistedScoreId', 1);
    }

    public function test_kiosk_user_switch_does_not_delete_other_users_score()
    {
        $game = Game::where('slug', 'flappy-bird')->firstOrFail();
        $first = User::factory()->create();
        $second = User::factory()->create();

        Livewire::test(FlappyBird::class)
            ->dispatch('gameOver', 10)
            ->dispatch('inputValue', 'game_user', $first->id)
            ->dispatch('inputValue', 'game_user', $second->id);

        $this->assertSame(1, GameScore::where('game_id', $game->id)->where('user_id', $second->id)->count());
        $this->assertSame(0, GameScore::where('game_id', $game->id)->where('user_id', $first->id)->count());
    }

    public function test_leaderboards_exclude_kiosk_user()
    {
        $kiosk = User::find(1);
        $kiosk->active = true;
        $kiosk->balance = 1000;
        $kiosk->save();
        User::factory()->create(['balance' => -50]);

        $leaderboards = Leaderboards::get(null, 50);

        $this->assertNotEmpty($leaderboards['best_balance']);
        $this->assertFalse($leaderboards['best_balance']->pluck('id')->contains(1));
        $this->assertFalse($leaderboards['worst_balance']->pluck('id')->contains(1));
    }
}
