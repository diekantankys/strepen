<?php

namespace App\Http\Controllers\Api;

use App\Helpers\Games;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ApiGamesController extends Controller
{
    // The seconds that a play link can be opened, it can only be opened once
    public const PLAY_LINK_TTL = 60;

    // Api games index route, minors don't see the games of chance
    public function index(Request $request)
    {
        return ['data' => array_map(fn ($game) => [
            'slug' => $game['slug'],
            'name' => $game['name'],
            'description' => $game['description'],
            'gambling' => $game['gambling'],
            'image' => asset($game['image']),
        ], Games::available(! $request->user()->minor))];
    }

    // Api games play route, a link that logs the user in on the website to play the game in an app
    public function play(Request $request, string $slug)
    {
        abort_if(Games::find($slug, ! $request->user()->minor) == null, 404);

        $token = Str::random(64);
        Cache::put('games.play.'.$token, $request->user()->id, self::PLAY_LINK_TTL);

        return ['url' => route('games.play', ['slug' => $slug, 'token' => $token])];
    }
}
