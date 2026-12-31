<?php

namespace App\Http\Livewire\Games;

use App\Models\Game;
use Livewire\Component;

class Index extends Component
{
    public function render()
    {
        return view('livewire.games.index', [
            'race' => Game::where('slug', 'kratrace')->where('enabled', true)->first(),
            'wheel' => Game::where('slug', 'spin-the-wheel')->where('enabled', true)->first(),
        ])
            ->layout('layouts.app', ['title' => __('games.title')]);
    }
}
