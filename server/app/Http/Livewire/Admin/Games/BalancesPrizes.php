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

    protected function percentages(Collection $prizes): Collection
    {
        return $prizes->map(fn ($prize) => $this->percent((int) $prize['segments']));
    }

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
}
