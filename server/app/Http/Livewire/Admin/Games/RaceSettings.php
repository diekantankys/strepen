<?php

namespace App\Http\Livewire\Admin\Games;

use Illuminate\Support\Collection;

class RaceSettings extends PaidGameSettings
{
    use BalancesPrizes;

    private const MIN_RACERS = 2;

    private const MAX_RACERS = 6;

    protected function slug(): string
    {
        return 'kratrace';
    }

    protected function lang(): string
    {
        return 'race';
    }

    protected function maxSegments(): int
    {
        return 100;
    }

    protected function percent(int $segments): float
    {
        return $segments;
    }

    protected function canAddPrize(): bool
    {
        return count($this->prizes) < self::MAX_RACERS;
    }

    // One racer always wins, so all chances together must be 100%
    protected function chanceError(): ?string
    {
        if (! $this->enabled) {
            return null;
        }
        if (count($this->prizes) < self::MIN_RACERS || count($this->prizes) > self::MAX_RACERS) {
            return __('race.wrong_count', ['min' => self::MIN_RACERS, 'max' => self::MAX_RACERS]);
        }

        return $this->segments() !== 100 ? __('race.not_complete') : null;
    }

    protected function startPrizes(): int
    {
        return 4;
    }

    public function mount(): void
    {
        parent::mount();
        if ($this->segments() == count($this->prizes)) {
            $this->shareEvenly();
        }
    }

    // The player picks the racer, so the best racer counts
    protected function averagePayout(Collection $costs): float
    {
        return $costs->max('average') ?? 0;
    }

    // The more expensive the prize, the smaller the chance, so that every racer is worth picking
    protected function balancedSegments(array $costs, float $budget): array
    {
        $segments = array_map(fn () => 1, $costs);
        while (array_sum($segments) < 100) {
            // Give the next percent to the racer that stays the least valuable with it
            $values = array_map(fn ($count, $cost) => ($count + 1) * $cost, $segments, $costs);
            $segments[array_keys($costs)[array_search(min($values), $values)]]++;
        }

        return $segments;
    }

    // Give every racer the same chance
    public function shareEvenly(): void
    {
        $count = count($this->prizes);
        foreach (array_keys($this->prizes) as $index) {
            $this->prizes[$index]['segments'] = intdiv(100, $count) + ($index < 100 % $count ? 1 : 0);
        }
        $this->resetValidation('prizes');
    }
}
