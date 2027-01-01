<?php

namespace App\Http\Livewire\Games;

use App\Helpers\Games;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Index extends Component
{
    public function render()
    {
        return view('livewire.games.index', ['games' => Games::available(! Auth::user()->minor)])
            ->layout('layouts.app', ['title' => __('games.title')]);
    }
}
