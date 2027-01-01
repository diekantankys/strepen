<?php

namespace App\Http\Livewire\Games;

use Livewire\Component;

class FingerPicker extends Component
{
    // The fingers are picked in the browser, nothing is sent to the server
    public function render()
    {
        return view('livewire.games.finger-picker')
            ->layout('layouts.app', ['title' => __('fingers.title')]);
    }
}
