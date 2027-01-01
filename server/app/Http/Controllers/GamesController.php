<?php

namespace App\Http\Controllers;

use App\Helpers\Games;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class GamesController extends Controller
{
    // Open a play link of the API: login the user and show the game without the navbar and footer
    public function play(string $slug, string $token)
    {
        $user = User::find(Cache::pull('games.play.'.$token));
        abort_if($user == null || ! $user->active || Games::find($slug, ! $user->minor) == null, 403);

        Auth::guard('web')->login($user, true);
        session()->regenerate();
        session(['embedded' => true]);

        return redirect()->route('games.'.$slug);
    }
}
