<?php

namespace Tests\Feature\Games;

use App\Models\User;
use Tests\TestCase;

class FingerPickerTest extends TestCase
{
    public function test_everybody_can_open_the_finger_picker_from_the_games_page(): void
    {
        $this->get(route('games.finger-picker'))->assertRedirect(route('auth.login'));

        $this->actingAs(User::factory()->create());
        $this->get(route('games.index'))->assertOk()
            ->assertSeeInOrder([route('games.finger-picker'), '/images/games/finger-picker-tile.webp', __('fingers.description')], false);
        $this->get(route('games.finger-picker'))->assertOk()
            ->assertSeeInOrder(['class="fingers-stage"', 'data-mode="pick"', 'data-mode="teams"', '/js/games/finger-picker.js'], false);
    }
}
