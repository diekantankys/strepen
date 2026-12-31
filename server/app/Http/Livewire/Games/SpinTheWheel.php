<?php

namespace App\Http\Livewire\Games;

use App\Http\Livewire\Games\Concerns\PlaysForVouchers;
use App\Models\Game;
use Livewire\Component;
use Random\Randomizer;

class SpinTheWheel extends Component
{
    use PlaysForVouchers;

    // Fill opposite segments first to spread the winning tickets around the wheel.
    private const SEGMENTS = [0, 4, 2, 6, 1, 5, 3, 7];

    protected function slug(): string
    {
        return 'spin-the-wheel';
    }

    // Get the index of the prize for each winning segment
    /**
     * @param  array<int, int>  $segments
     * @return array<int, int>
     */
    private function winners(array $segments): array
    {
        $winners = [];
        foreach ($segments as $index => $count) {
            foreach (array_slice(self::SEGMENTS, count($winners), $count) as $segment) {
                $winners[$segment] = $index;
            }
        }

        return $winners;
    }

    protected function gameUnavailable(Game $game): ?string
    {
        if ($game->free_only) {
            return __('wheel.free_only_note');
        }
        $prizes = $game->activePrizes();
        if ($prizes->isEmpty()) {
            return __('wheel.unavailable');
        }
        // Every prize can be won with each spin
        if (! $this->canPay($game, $prizes->sortByDesc(fn ($prize) => $prize->cost())->first())) {
            return __('wheel.empty');
        }

        return null;
    }

    public function openPurchase(): void
    {
        $this->startPurchase($this->game());
    }

    public function confirmPurchase(Randomizer $random): void
    {
        $quote = $this->quote;
        $payment = $this->pay(__('wheel.payment'), function (Game $game) use ($random) {
            $segment = $random->getInt(0, 7);
            $prizes = $game->activePrizes();
            $index = $this->winners($prizes->pluck('segments')->all())[$segment] ?? null;

            return [$segment, $index === null ? null : $prizes[$index]];
        });
        if ($payment === null) {
            return;
        }

        $index = $this->winners(array_column($quote['prizes'], 'segments'))[$payment->game_result] ?? null;
        $prize = $index === null ? null : $quote['prizes'][$index];
        $message = $prize !== null ? __('wheel.award', ['product' => $prize['productName'], 'count' => $prize['amount']]) : __('wheel.loss');
        $this->dispatch('wheel-spun', segment: $payment->game_result, won: $prize !== null, message: $this->announce($payment, $message));
    }

    public function render()
    {
        $game = $this->game();
        $prizes = $game->activePrizes();

        return view('livewire.games.spin-the-wheel', $this->purchaseData($game) + [
            'prizes' => $prizes,
            'winners' => $this->winners($prizes->pluck('segments')->all()),
        ])->layout('layouts.app', ['title' => __('wheel.title'), 'hideFooter' => true]);
    }
}
