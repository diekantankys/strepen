<?php

namespace Tests\Feature\Games;

use App\Models\User;
use Tests\TestCase;

class GamesListTest extends TestCase
{
    public function test_navbar_links_to_each_game(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('transactions.history'))->assertOk()
            ->assertSeeInOrder([route('games.index'), route('games.flappy-bird'), route('games.crossy-road'),
                route('games.minesweeper'), route('games.drink-sort'), route('games.wheel-of-names')], false)
            ->assertDontSee(route('games.kratrace'), false);
    }
}
