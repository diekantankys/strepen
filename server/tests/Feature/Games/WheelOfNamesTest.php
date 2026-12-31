<?php

namespace Tests\Feature\Games;

use App\Http\Livewire\Games\WheelOfNames;
use App\Models\Transaction;
use App\Models\User;
use Livewire;
use Tests\TestCase;

class WheelOfNamesTest extends TestCase
{
    public function test_everybody_can_open_the_wheel_from_the_games_page(): void
    {
        $this->get(route('games.wheel-of-names'))->assertRedirect(route('auth.login'));

        $this->actingAs(User::factory()->create());
        $this->get(route('games.index'))->assertOk()
            ->assertSeeInOrder([route('games.wheel-of-names'), '/images/games/wheel-of-names-preview.svg', __('names.description')], false);
        $this->get(route('games.wheel-of-names'))->assertOk()
            ->assertSeeInOrder(['id="names-input"', '/js/games/wheel-of-names.js'], false);
    }

    public function test_only_active_users_that_recently_striped_are_suggested(): void
    {
        $recent = User::factory()->create(['firstname' => 'Zoë', 'lastname' => "O'Keefe </div>"]);
        $old = User::factory()->create();
        $inactive = User::factory()->create(['active' => false]);
        User::factory()->create();
        foreach ([[1, 0], [$recent->id, 2], [$recent->id, 3], [$old->id, 30], [$inactive->id, 1]] as [$user, $hours]) {
            $transaction = new Transaction;
            $transaction->user_id = $user;
            $transaction->type = Transaction::TYPE_TRANSACTION;
            $transaction->name = 'Test';
            $transaction->price = 1;
            $transaction->created_at = now()->subHours($hours);
            $transaction->save();
        }

        $this->actingAs($recent);
        Livewire::test(WheelOfNames::class)
            ->assertViewHas('recent', fn ($names) => $names->all() === [$recent->name])
            ->assertDontSee("O'Keefe </div>", false);
    }

    public function test_names_are_completed_with_active_users_without_leaking_other_data(): void
    {
        $user = User::factory()->create(['firstname' => 'Wilhelmina', 'insertion' => 'van der', 'lastname' => 'Bierkraan', 'email' => 'geheim@example.com']);
        User::factory()->create(['firstname' => 'Wilhelmina', 'lastname' => 'Inactief', 'active' => false]);
        User::findOrFail(1)->update(['firstname' => 'Kioskgebruiker']);
        $this->actingAs(User::factory()->create(['firstname' => 'Anders', 'insertion' => null, 'lastname' => 'Persoon']));

        $search = fn ($name) => (new WheelOfNames)->search($name);
        foreach (['wilhel', 'bierkr', 'wilhelmina van der bier'] as $name) {
            $this->assertSame([['name' => $user->name, 'avatar' => $search($name)[0]['avatar']]], $search($name));
        }
        foreach (['', '  ', '%', 'geheim', 'example.com', 'Kioskgebruiker'] as $name) {
            $this->assertSame([], $search($name));
        }
    }
}
