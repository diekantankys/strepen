<?php

namespace App\Http\Livewire\Games;

use App\Helpers\Games;
use Livewire\Component;

class Index extends Component
{
    public function render()
    {
        return view('livewire.games.index', ['games' => Games::available()])
            ->layout('layouts.app', ['title' => __('games.title')]);
    }
}
