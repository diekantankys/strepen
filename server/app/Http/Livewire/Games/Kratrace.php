<?php

namespace App\Http\Livewire\Games;

use App\Http\Livewire\Games\Concerns\PlaysForVouchers;
use App\Models\Game;
use App\Models\GamePrize;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Random\Randomizer;

class Kratrace extends Component
{
    use PlaysForVouchers;

    protected function slug(): string
    {
        return 'kratrace';
    }

    protected function gameUnavailable(Game $game): ?string
    {
        if ($game->free_only) {
            return __('wheel.free_only_note');
        }
        $racers = $game->activePrizes();
        if ($racers->count() < 2) {
            return __('race.unavailable');
        }
        if (! $racers->contains(fn ($racer) => $this->canPay($game, $racer))) {
            return __('race.empty');
        }

        return null;
    }

    public function openPurchase(int $racer): void
    {
        $game = $this->game();
        $prize = $game->activePrizes()->get($racer);
        if ($prize !== null && $this->canPay($game, $prize)) {
            $this->startPurchase($game, ['pick' => $racer]);
        }
    }

    public function confirmPurchase(Randomizer $random): void
    {
        $quote = $this->quote;
        if (! $quote) {
            return;
        }

        $pick = $quote['prizes'][$quote['pick']];
        $payment = $this->pay(__('race.payment', ['racer' => $pick['productName']]), function (Game $game) use ($quote, $random) {
            $racers = $game->activePrizes();
            if (! $this->canPay($game, $racers[$quote['pick']])) {
                throw ValidationException::withMessages(['purchase' => __('race.empty')]);
            }
            $winner = $this->draw($racers, $random);

            return [$winner, $winner === $quote['pick'] ? $racers[$winner] : null];
        });
        if ($payment === null) {
            return;
        }

        $winner = $quote['prizes'][$payment->game_result];
        $won = $payment->game_result === $quote['pick'];
        $message = $won
            ? __('wheel.award', ['product' => $winner['productName'], 'count' => $winner['amount']])
            : __('race.loss', ['winner' => $winner['productName']]);
        $this->dispatch('race-run', winner: $payment->game_result, pick: $quote['pick'], won: $won, message: $this->announce($payment, $message));
    }

    // Draw the winner, a racer with twice the chance wins twice as often
    /** @param Collection<int, GamePrize> $racers */
    private function draw(Collection $racers, Randomizer $random): int
    {
        $ticket = $random->getInt(1, $racers->sum('segments'));
        foreach ($racers as $index => $racer) {
            $ticket -= $racer->segments;
            if ($ticket <= 0) {
                return $index;
            }
        }

        return $racers->count() - 1;
    }

    public function render()
    {
        $game = $this->game();
        $prizes = $game->activePrizes();
        $total = max(1, $prizes->sum('segments'));

        return view('livewire.games.kratrace', $this->purchaseData($game) + [
            'racers' => $prizes->map(fn ($prize, $index) => [
                'name' => $prize->product->name,
                'amount' => $prize->amount,
                'image' => $prize->image(),
                'color' => GamePrize::COLORS[$index % count(GamePrize::COLORS)],
                'weight' => $prize->segments,
                'chance' => round($prize->segments / $total * 100, 1),
                'open' => $this->canPay($game, $prize),
            ])->all(),
        ])->layout('layouts.app', ['title' => __('race.title'), 'hideFooter' => true]);
    }
}
