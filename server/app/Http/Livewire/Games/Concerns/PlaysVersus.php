<?php

namespace App\Http\Livewire\Games\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;

// Two players can play side by side on a computer, each player chooses the user their score is saved for
trait PlaysVersus
{
    #[Locked]
    public array $versusUserIds = [null, null];

    public function mountVersus(): void
    {
        $this->versusUserIds = [$this->isKiosk ? null : Auth::id(), null];
    }

    public function chooseUser(string $name, $value): void
    {
        if (! preg_match('/^versus_user_([12])$/', $name, $match)) {
            $this->inputValue($name, $value);

            return;
        }

        $chosen = $value !== null && User::where('id', $value)->where('id', '!=', 1)->where('active', true)->exists();
        $this->versusUserIds[$match[1] - 1] = $chosen ? (int) $value : null;
    }

    public function handleVersusOver(array $scores): void
    {
        $game = $this->game();
        foreach ($this->versusUserIds as $index => $userId) {
            $score = $scores[$index] ?? null;
            if ($userId !== null && is_int($score) && $score >= 0) {
                $this->saveUserScore($game, $userId, $score);
            }
        }
    }
}
