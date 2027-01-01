<?php

namespace App\Http\Livewire\Admin\Games;

use App\Services\PictureHand;

// Every winning hand has its own row, the segments are the hand
class PokerSettings extends PaidGameSettings
{
    private const BEST_HAND = 6;

    protected function slug(): string
    {
        return 'kroegpoker';
    }

    protected function lang(): string
    {
        return 'poker';
    }

    protected function maxSegments(): int
    {
        return self::BEST_HAND;
    }

    protected function odds(int $segments): string
    {
        return __('poker.hands.'.PictureHand::HANDS[min(max($segments, 0), self::BEST_HAND)]);
    }

    protected function fixedPrizes(): bool
    {
        return true;
    }

    // The chance depends on how well somebody plays
    protected function totalOdds(): ?string
    {
        return null;
    }

    protected function canAddPrize(): bool
    {
        return false;
    }

    protected function chanceError(): ?string
    {
        $won = array_filter($this->prizes, fn ($prize) => ! empty($prize['product']));

        return $this->enabled && ! $this->freeOnly && count($won) === 0 ? __('poker.no_prizes') : null;
    }

    protected function startPrizes(): int
    {
        return 0;
    }

    // Show every winning hand, the best one first
    public function mount(): void
    {
        parent::mount();
        $prizes = collect($this->prizes)->keyBy('segments');
        $this->prizes = array_map(fn ($hand) => $prizes[$hand] ?? ['product' => null, 'amount' => 1, 'segments' => $hand],
            range(self::BEST_HAND, 1));
    }
}
