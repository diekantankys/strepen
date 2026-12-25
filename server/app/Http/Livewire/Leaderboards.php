<?php

namespace App\Http\Livewire;

use App\Helpers\Leaderboards as LeaderboardsHelper;
use Livewire\Component;

class Leaderboards extends Component
{
    public $range;

    public $amountUsers = 10;

    public $queryString = ['range' => ['except' => '']];

    public function mount()
    {
        $this->range = LeaderboardsHelper::normalizeRange($this->range);
    }

    public function select()
    {
        $this->mount();
    }

    public function render()
    {
        return view('livewire.leaderboards', [
            'leaderboards' => LeaderboardsHelper::get($this->range, (int) $this->amountUsers),
        ])->layout('layouts.app', ['title' => __('leaderboards.title')]);
    }
}
