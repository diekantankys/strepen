<?php

namespace App\Http\Livewire\Games\Concerns;

use App\Models\Game;
use App\Models\GameScore;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;

trait HandlesGameOverScores
{
    public bool $showModal = false;

    #[Locked]
    public int $score = 0;

    #[Locked]
    public $selectedUserId = null;

    #[Locked]
    public bool $isKiosk = false;

    #[Locked]
    public ?int $persistedScoreId = null;

    #[Locked]
    public $persistedScoreUserId = null;

    abstract protected function gameSlug(): string;

    public function mountGameOverScores(): void
    {
        $this->isKiosk = ! Auth::check() || Auth::id() === 1;

        if (! $this->isKiosk) {
            $this->selectedUserId = Auth::id();
        }
    }

    public function inputValue(string $name, $value): void
    {
        // Only the kiosk can choose for which user the score is saved
        if ($name !== 'game_user' || ! $this->isKiosk) {
            return;
        }
        if ($value !== null && ! User::where('id', $value)->where('active', true)->exists()) {
            return;
        }

        $this->selectedUserId = $value;

        if ($this->showModal) {
            $this->persistScore();
        }
    }

    public function handleGameOver(int $score): void
    {
        $this->score = $score;
        $this->persistedScoreId = null;
        $this->persistedScoreUserId = null;
        $this->persistScore();
        $this->showModal = true;
    }

    public function playAgain(): void
    {
        $this->persistScore();
        $this->showModal = false;
        $this->dispatch('game-restart');
    }

    protected function game(): Game
    {
        return Game::where('slug', $this->gameSlug())->firstOrFail();
    }

    protected function monthlyLeaderboard()
    {
        return GameScore::with('user')
            ->where('game_id', $this->game()->id)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->orderByDesc('score')
            ->limit(10)
            ->get();
    }

    private function persistScore(): void
    {
        $game = $this->game();
        $selectedUserId = $this->selectedUserId !== null ? (int) $this->selectedUserId : null;

        if ($this->persistedScoreId !== null && $this->sameUser($this->persistedScoreUserId, $selectedUserId)) {
            return;
        }

        if ($this->persistedScoreId !== null) {
            GameScore::where('id', $this->persistedScoreId)
                ->where('game_id', $game->id)
                ->where('user_id', $this->persistedScoreUserId)
                ->where('score', $this->score)
                ->delete();

            $this->persistedScoreId = null;
            $this->persistedScoreUserId = null;
        }

        if ($selectedUserId === null) {
            $this->persistAnonymousScore($game);

            return;
        }

        $this->persistUserScore($game, $selectedUserId);
    }

    private function persistAnonymousScore(Game $game): void
    {
        $score = $this->saveAnonymousScore($game, $this->score);
        if ($score !== null) {
            $this->persistedScoreId = $score->id;
            $this->persistedScoreUserId = null;
        }
    }

    // An anonymous score is only kept when it beats the best anonymous score of this month
    protected function saveAnonymousScore(Game $game, int $score): ?GameScore
    {
        $existing = GameScore::where('game_id', $game->id)
            ->whereNull('user_id')
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->orderByDesc('score')
            ->first();

        if ($existing && $score <= $existing->score) {
            return null;
        }

        return GameScore::create([
            'game_id' => $game->id,
            'user_id' => null,
            'score' => $score,
        ]);
    }

    private function persistUserScore(Game $game, int $selectedUserId): void
    {
        $this->persistedScoreId = $this->saveUserScore($game, $selectedUserId, $this->score)->id;
        $this->persistedScoreUserId = $selectedUserId;
    }

    // A user keeps one score a month, the best one
    protected function saveUserScore(Game $game, int $userId, int $score): GameScore
    {
        $scores = GameScore::where('game_id', $game->id)
            ->where('user_id', $userId)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->orderByDesc('score')
            ->orderBy('id')
            ->get();

        $existing = $scores->first();

        if ($existing) {
            $duplicateIds = $scores->skip(1)->pluck('id');
            if ($duplicateIds->isNotEmpty()) {
                GameScore::whereIn('id', $duplicateIds)->delete();
            }

            if ($score > $existing->score) {
                $existing->update(['score' => $score]);
            }

            return $existing;
        }

        return GameScore::create([
            'game_id' => $game->id,
            'user_id' => $userId,
            'score' => $score,
        ]);
    }

    private function sameUser($left, $right): bool
    {
        return ($left !== null ? (int) $left : null) === ($right !== null ? (int) $right : null);
    }
}
