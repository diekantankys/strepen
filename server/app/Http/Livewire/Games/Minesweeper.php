<?php

namespace App\Http\Livewire\Games;

use App\Http\Livewire\Games\Concerns\HandlesGameOverScores;
use Livewire\Component;

class Minesweeper extends Component
{
    use HandlesGameOverScores;

    protected $listeners = ['gameOver' => 'handleGameOver', 'inputValue', 'game-over-play-again' => 'playAgain'];

    public function mount(): void
    {
        $this->mountGameOverScores();
    }

    protected function gameSlug(): string
    {
        return 'minesweeper';
    }

    public function render()
    {
        $leaderboard = $this->monthlyLeaderboard();

        return view('livewire.games.minesweeper', compact('leaderboard'))
            ->layout('layouts.app', ['title' => __('games.minesweeper'), 'hideFooter' => true]);
    }
}
