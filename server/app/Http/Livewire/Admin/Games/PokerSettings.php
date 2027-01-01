<?php

namespace App\Http\Livewire\Admin\Games;

use App\Services\PictureHand;
use Illuminate\Support\Collection;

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

    // Winning hands in 2 million PictureHand deals (Mt19937 seed 183).
    // Both sides use dealerHolds. Losses, ties and junk pay nothing.
    private const WINS = [1 => 82652, 305556, 319761, 216122, 72962, 1722];

    protected function percentages(Collection $prizes): Collection
    {
        // Each win pays the highest configured hand at or below its rank.
        $remaining = self::BEST_HAND;
        $percentages = collect();
        foreach ($prizes->sortByDesc('segments') as $index => $prize) {
            $wins = 0;
            while ($remaining >= max(1, (int) $prize['segments'])) {
                $wins += self::WINS[$remaining--];
            }
            $percentages[$index] = $wins / 2000000 * 100;
        }

        return $percentages;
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
