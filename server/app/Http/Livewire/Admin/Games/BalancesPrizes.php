<?php

namespace App\Http\Livewire\Admin\Games;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

trait BalancesPrizes
{
    abstract protected function percent(int $segments): float;

    protected function odds(int $segments): string
    {
        return $this->percent($segments).'%';
    }

    // The part of the price in percents that players should win back on average
    public $payout = 90;

    // Get the value in cents that players win on average per round
    abstract protected function averagePayout(Collection $costs): float;

    // Get fair chances for prizes with these values in cents, with the same keys
    abstract protected function balancedSegments(array $costs, float $budget): array;

    // Balance the chances with the current prices of the products
    public function balance(): void
    {
        abort_unless(Auth::user()->manager, 403);
        $this->resetValidation();
        $this->validate([
            'price' => 'required|numeric|min:0.01|max:9999.99',
            'payout' => 'required|integer|between:10,100',
        ], attributes: ['price' => $this->text('price'), 'payout' => $this->text('payout')]);
        $costs = $this->costs($this->products());
        if ($costs->isEmpty() || $costs->count() < count($this->prizes)) {
            throw ValidationException::withMessages(['prizes' => $this->text('balance_incomplete')]);
        }
        foreach ($this->balancedSegments($costs->pluck('cost')->all(), $this->price * $this->payout) as $index => $segments) {
            $this->prizes[$index]['segments'] = $segments;
        }
    }

    // Use the price where players win back the chosen part on average
    public function useSuggestedPrice(): void
    {
        abort_unless(Auth::user()->manager, 403);
        if ($price = $this->suggestedPrice($this->costs($this->products()))) {
            $this->price = number_format($price / 100, 2, '.', '');
            $this->resetValidation('price');
        }
    }

    // Get the suggested price in cents, rounded up to 5 cents
    private function suggestedPrice(Collection $costs): ?int
    {
        if ($costs->isEmpty() || ! is_numeric($this->payout) || $this->payout < 10 || $this->payout > 100) {
            return null;
        }

        return (int) ceil(round($this->averagePayout($costs) / $this->payout * 100 / 5, 4)) * 5;
    }

    protected function averageCost(int $cost, int $segments): float
    {
        return $cost * $this->percent($segments) / 100;
    }

    protected function estimates(Collection $costs): array
    {
        return [
            'average' => $costs->isEmpty() ? 0 : $this->averagePayout($costs),
            'suggestedPrice' => $this->suggestedPrice($costs),
        ];
    }
}
