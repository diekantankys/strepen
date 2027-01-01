<?php

namespace App\Http\Livewire\Games\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;

// Two players can play side by side on a computer, after a round each player saves their score for a user or anonymous
trait PlaysVersus
{
    #[Locked]
    public array $versusUserIds = [null, null];

    #[Locked]
    public ?array $versusScores = null;

    #[Locked]
    public array $versusSaved = [false, false];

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
        $scores = array_values($scores);
        if (count($scores) !== 2 || array_filter($scores, fn ($score) => ! is_int($score) || $score < 0)) {
            return;
        }

        $this->versusScores = $scores;
        $this->versusSaved = [false, false];
    }

    public function saveVersus(int $index): void
    {
        if (! isset($this->versusScores[$index]) || $this->versusSaved[$index]) {
            return;
        }

        $userId = $this->versusUserIds[$index];
        if ($userId !== null) {
            $this->saveUserScore($this->game(), $userId, $this->versusScores[$index]);
        } else {
            $this->saveAnonymousScore($this->game(), $this->versusScores[$index]);
        }
        $this->versusSaved[$index] = true;
    }
}
