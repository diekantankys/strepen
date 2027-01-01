<?php

namespace App\Http\Livewire\Admin\Games;

use Illuminate\Support\Collection;

class WheelSettings extends PaidGameSettings
{
    use BalancesPrizes;

    private const SEGMENTS = 8;

    protected function slug(): string
    {
        return 'spin-the-wheel';
    }

    protected function lang(): string
    {
        return 'wheel';
    }

    protected function maxSegments(): int
    {
        return self::SEGMENTS;
    }

    protected function percent(int $segments): float
    {
        return $segments / self::SEGMENTS * 100;
    }

    protected function canAddPrize(): bool
    {
        return $this->segments() < self::SEGMENTS;
    }

    protected function chanceError(): ?string
    {
        return $this->segments() > self::SEGMENTS ? __('wheel.too_many') : null;
    }

    protected function startPrizes(): int
    {
        return 1;
    }

    protected function averagePayout(Collection $costs): float
    {
        return $costs->sum('average');
    }

    // Find the segments that pay out as much as possible within the budget
    protected function balancedSegments(array $costs, float $budget): array
    {
        // A more expensive prize never gets more segments than a cheaper one
        asort($costs);
        $options = [[]];
        foreach (array_keys($costs) as $position => $index) {
            $next = [];
            foreach ($options as $option) {
                // Keep a segment free for every prize that still has to come
                $free = self::SEGMENTS - array_sum($option) - (count($costs) - $position - 1);
                for ($count = 1; $count <= min($free, end($option) ?: $free); $count++) {
                    $next[] = $option + [$index => $count];
                }
            }
            $options = $next;
        }

        $best = array_map(fn () => 1, $costs);
        $highest = 0;
        foreach ($options as $option) {
            $payout = array_sum(array_map(fn ($index) => $option[$index] * $costs[$index], array_keys($costs))) / self::SEGMENTS;
            if ($payout <= $budget + .0001 && $payout > $highest) {
                $best = $option;
                $highest = $payout;
            }
        }

        return $best;
    }
}
