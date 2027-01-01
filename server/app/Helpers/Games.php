<?php

namespace App\Helpers;

use App\Models\Game;

class Games
{
    // The games that can be played, in the order of the games page, the navbar menu and the API, minors get no games of chance
    public static function available(bool $withGambling): array
    {
        $games = [
            ['slug' => 'flappy-bird', 'name' => __('games.flappy_bird'), 'description' => __('games.flappy_bird_description')],
            ['slug' => 'crossy-road', 'name' => __('games.crossy_road'), 'description' => __('games.crossy_road_description')],
            ['slug' => 'minesweeper', 'name' => __('games.minesweeper'), 'description' => __('games.minesweeper_description')],
            ['slug' => 'drink-sort', 'name' => __('games.drink_sort'), 'description' => __('games.drink_sort_description')],
            ['slug' => 'wheel-of-names', 'name' => __('names.title'), 'description' => __('names.description')],
            ['slug' => 'finger-picker', 'name' => __('fingers.title'), 'description' => __('fingers.description')],
        ];

        // The games that a manager has to set up are only shown when they are enabled
        $enabledGames = Game::whereIn('slug', Game::WITH_SETUP)->where('enabled', true)->get()->keyBy('slug');
        foreach (['spin-the-wheel' => 'wheel', 'kratrace' => 'race', 'kroegpoker' => 'poker'] as $slug => $langKey) {
            $game = $enabledGames->get($slug);
            if ($game != null && ($withGambling || $game->free_only)) {
                $games[] = [
                    'slug' => $slug,
                    'name' => __($langKey.'.title'),
                    'description' => __($langKey.($game->free_only ? '.description_free' : '.description')),
                    'gambling' => ! $game->free_only,
                ];
            }
        }

        return array_map(fn ($game) => $game + [
            'gambling' => false,
            'url' => route('games.'.$game['slug']),
            'image' => '/images/games/'.$game['slug'].'-tile.webp',
        ], $games);
    }

    // Find an available game by its slug
    public static function find(string $slug, bool $withGambling): ?array
    {
        return collect(self::available($withGambling))->firstWhere('slug', $slug);
    }
}
