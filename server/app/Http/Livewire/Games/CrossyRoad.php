<?php

namespace App\Http\Livewire\Games;

use App\Http\Livewire\Games\Concerns\HandlesGameOverScores;
use App\Http\Livewire\Games\Concerns\PlaysVersus;
use Livewire\Component;

class CrossyRoad extends Component
{
    use HandlesGameOverScores, PlaysVersus;

    protected $listeners = ['gameOver' => 'handleGameOver', 'versusOver' => 'handleVersusOver', 'inputValue' => 'chooseUser', 'game-over-play-again' => 'playAgain'];

    public function mount(): void
    {
        $this->mountGameOverScores();
        $this->mountVersus();
    }

    protected function gameSlug(): string
    {
        return 'crossy-road';
    }

    public function render()
    {
        $leaderboard = $this->monthlyLeaderboard();

        return view('livewire.games.crossy-road', compact('leaderboard'))
            ->layout('layouts.app', ['title' => __('games.crossy_road'), 'hideFooter' => true]);
    }
}
