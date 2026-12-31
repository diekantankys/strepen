<?php

namespace App\Http\Livewire\Admin\Games;

class WheelSettings extends PaidGameSettings
{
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
}
