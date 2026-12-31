<?php

namespace Tests\Feature\Games;

use App\Models\User;
use Tests\TestCase;

class ArcadeTest extends TestCase
{
    public function test_game_selector_links_to_each_game_with_a_preview(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->get(route('games.index'))->assertOk()->assertSee(__('games.title'));
        foreach (['flappy-bird', 'crossy-road', 'minesweeper', 'drink-sort'] as $slug) {
            $response->assertSeeInOrder([route('games.'.$slug), '/images/games/'.$slug.'-preview.svg'], false);
        }
    }

    public function test_each_game_loads_the_shared_controls_and_its_own_script(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['flappy-bird', 'crossy-road', 'minesweeper', 'drink-sort'] as $slug) {
            $this->get(route('games.'.$slug))->assertOk()
                ->assertSeeInOrder(['id="'.$slug.'-canvas"', 'id="pause"', 'id="play"', '/js/games/arcade.js', '/js/games/'.$slug.'.js'], false);
        }
    }
}
