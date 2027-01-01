<?php

namespace Tests\Feature\Games;

use App\Models\ApiKey;
use App\Models\Game;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class GamesListTest extends TestCase
{
    private function apiHeaders(User $user): array
    {
        // Sanctum caches the authenticated user between requests in one test
        Auth::forgetGuards();

        return [
            'X-Api-Key' => ApiKey::firstOrFail()->key,
            'Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken,
        ];
    }

    private function playUrl(User $user, string $slug): string
    {
        return $this->withHeaders($this->apiHeaders($user))->postJson(route('api.games.play', $slug))
            ->assertOk()->json('url');
    }

    public function test_navbar_links_to_each_game(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('transactions.history'))->assertOk()
            ->assertSeeInOrder([route('games.index'), route('games.flappy-bird'), route('games.crossy-road'),
                route('games.minesweeper'), route('games.drink-sort'), route('games.wheel-of-names'), route('games.finger-picker')], false)
            ->assertDontSee(route('games.kratrace'), false);
    }

    public function test_api_lists_the_games_with_their_tiles(): void
    {
        $user = User::factory()->create(['language' => User::LANGUAGE_DUTCH]);
        $response = $this->withHeaders($this->apiHeaders($user))->getJson(route('api.games.index'))
            ->assertOk()
            ->assertJsonPath('data.0', [
                'slug' => 'flappy-bird',
                'name' => __('games.flappy_bird', [], 'nl'),
                'description' => __('games.flappy_bird_description', [], 'nl'),
                'gambling' => false,
                'image' => asset('/images/games/flappy-bird-tile.webp'),
            ]);
        $this->assertSame(['flappy-bird', 'crossy-road', 'minesweeper', 'drink-sort', 'wheel-of-names', 'finger-picker'], $response->json('data.*.slug'));
        foreach ($response->json('data.*.slug') as $slug) {
            $this->assertFileExists(public_path('images/games/'.$slug.'-tile.webp'));
        }
    }

    public function test_api_lists_the_games_in_the_language_of_the_user(): void
    {
        $user = User::factory()->create(['language' => User::LANGUAGE_ENGLISH]);
        $this->withHeaders($this->apiHeaders($user))->getJson(route('api.games.index'))
            ->assertOk()
            ->assertJsonPath('data.0.description', __('games.flappy_bird_description', [], 'en'));
    }

    public function test_api_lists_enabled_games_with_a_stake_as_gambling(): void
    {
        Game::where('slug', 'kroegpoker')->update(['enabled' => true, 'free_only' => false]);
        Game::where('slug', 'kratrace')->update(['enabled' => true, 'free_only' => false]);
        Game::where('slug', 'spin-the-wheel')->update(['enabled' => true, 'free_only' => true]);

        $this->withHeaders($this->apiHeaders(User::factory()->create(['birthday' => now()->subYears(30)])))->getJson(route('api.games.index'))
            ->assertOk()
            ->assertJsonPath('data.6.slug', 'spin-the-wheel')->assertJsonPath('data.6.gambling', false)
            ->assertJsonPath('data.7.slug', 'kratrace')->assertJsonPath('data.7.gambling', true)
            ->assertJsonPath('data.8.slug', 'kroegpoker')->assertJsonPath('data.8.gambling', true);
        $this->assertFileExists(public_path('images/games/kroegpoker-tile.webp'));
        $this->assertFileExists(public_path('images/games/spin-the-wheel-tile.webp'));
        $this->assertFileExists(public_path('images/games/kratrace-tile.webp'));
    }

    public function test_api_hides_the_games_of_chance_for_minors(): void
    {
        Game::where('slug', 'kratrace')->update(['enabled' => true, 'free_only' => false]);
        Game::where('slug', 'spin-the-wheel')->update(['enabled' => true, 'free_only' => true]);

        $minor = User::factory()->create(['birthday' => now()->subYears(12)]);
        $this->assertSame(['flappy-bird', 'crossy-road', 'minesweeper', 'drink-sort', 'wheel-of-names', 'finger-picker', 'spin-the-wheel'],
            $this->withHeaders($this->apiHeaders($minor))->getJson(route('api.games.index'))->assertOk()->json('data.*.slug'));
        $this->withHeaders($this->apiHeaders($minor))->postJson(route('api.games.play', 'kratrace'))->assertNotFound();
        $this->playUrl(User::factory()->create(['birthday' => null]), 'kratrace');
    }

    public function test_play_link_logs_in_once_and_embeds_the_game(): void
    {
        $user = User::factory()->create();
        $url = $this->playUrl($user, 'minesweeper');

        $this->get($url)->assertRedirect(route('games.minesweeper'));
        $this->assertAuthenticatedAs($user, 'web');
        $this->get(route('games.minesweeper'))->assertOk()
            ->assertSee('is-embedded', false)
            ->assertDontSee('navbar-menu', false);

        auth('web')->logout();
        $this->get($url)->assertForbidden();
    }

    public function test_play_link_needs_an_available_game_and_an_active_user(): void
    {
        $user = User::factory()->create();
        $headers = $this->apiHeaders($user);
        $this->withHeaders($headers)->postJson(route('api.games.play', 'kratrace'))->assertNotFound();
        $this->withHeaders($headers)->postJson(route('api.games.play', 'wanted'))->assertNotFound();

        $url = $this->playUrl($user, 'flappy-bird');
        $user->active = false;
        $user->save();
        $this->get($url)->assertForbidden();
        $this->assertGuest('web');
    }

    public function test_website_shows_the_navbar_without_a_play_link(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('games.minesweeper'))->assertOk()
            ->assertSee('navbar-menu', false)
            ->assertDontSee('is-embedded', false);
    }
}
