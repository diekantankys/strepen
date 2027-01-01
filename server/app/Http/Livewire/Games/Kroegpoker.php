<?php

namespace App\Http\Livewire\Games;

use App\Http\Livewire\Games\Concerns\PlaysForVouchers;
use App\Models\Game;
use App\Models\Transaction;
use App\Services\GameCheckout;
use App\Services\PictureHand;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Random\Randomizer;

class Kroegpoker extends Component
{
    use PlaysForVouchers;

    // Bind draws to the hand shown on this page, even if another tab plays a new hand.
    #[Locked]
    public ?int $handId = null;

    // A free hand, its cards don't have to stay secret
    #[Locked]
    public ?array $practiceHand = null;

    public function mount(): void
    {
        $this->handId = $this->openHand($this->game())?->id;
    }

    protected function slug(): string
    {
        return 'kroegpoker';
    }

    protected function gameUnavailable(Game $game): ?string
    {
        if ($game->free_only) {
            return __('poker.free_only_note');
        }
        $prizes = $game->activePrizes();
        if ($prizes->isEmpty()) {
            return __('wheel.unavailable');
        }
        // Each unfinished hand can still win the largest prize offered when it was dealt.
        if (! $this->canPay($game, $prizes->sortByDesc(fn ($prize) => $prize->cost())->first())) {
            return __('poker.empty');
        }

        return null;
    }

    // The hands that are paid but not finished yet
    /** @return Builder<Transaction> */
    private function openHands(Game $game): Builder
    {
        return Transaction::where('game_id', $game->id)->where('type', Transaction::TYPE_PAYMENT)->whereNotNull('game_state');
    }

    private function openHand(Game $game): ?Transaction
    {
        if ($this->isKiosk()) {
            return $this->handId !== null ? $this->openHands($game)->find($this->handId) : null;
        }

        return $this->openHands($game)->where('user_id', Auth::id())->first();
    }

    public function openPurchase(): void
    {
        $game = $this->game();
        if ($this->openHand($game) === null) {
            $this->practiceHand = null;
            if ($this->isKiosk() && $this->openHands($game)->exists() && $this->gameUnavailable($game)) {
                $this->cancelPurchase();
                $this->quote = ['resumeOnly' => true];
            } else {
                $this->startPurchase($game);
            }
        }
    }

    public function confirmPurchase(Randomizer $random, bool $resume = false): void
    {
        $game = $this->game();
        // A player that walked away from the kiosk continues their hand
        if ($this->isKiosk() && $this->quote && $this->playerId !== null
            && $hand = $this->openHands($game)->where('user_id', $this->playerId)->first()) {
            $this->cancelPurchase();
            $this->resume($hand);

            return;
        }

        if ($resume || isset($this->quote['resumeOnly'])) {
            throw ValidationException::withMessages(['purchase' => __('poker.no_hand')]);
        }

        $payment = $this->pay(__('poker.payment'), function (Game $game) use ($random) {
            if ($this->openHands($game)->where('user_id', $this->player()->id)->exists()) {
                throw ValidationException::withMessages(['purchase' => __('poker.open_hand')]);
            }

            return [null, null, PictureHand::deal($random) + ['prizes' => $this->quote['prizes']]];
        });
        if ($payment?->game_state !== null) {
            $this->resume($payment);
        }
    }

    private function resume(Transaction $hand): void
    {
        $this->handId = $hand->id;
        $this->dispatch('poker-dealt', ...$this->hand($hand->game_state['cards']), practice: false);
    }

    public function practice(Randomizer $random): void
    {
        if ($this->openHand($this->game()) === null) {
            $this->practiceHand = PictureHand::deal($random);
            $this->dispatch('poker-dealt', ...$this->hand($this->practiceHand['cards']), practice: true);
        }
    }

    // Swap the cards that are not held and show the hand of the dealer
    public function draw(array $holds): void
    {
        $holds = array_map(fn ($index) => (bool) ($holds[$index] ?? false), range(0, 4));
        if ($this->practiceHand !== null) {
            $show = PictureHand::showdown($this->practiceHand, $holds);
            $this->practiceHand = null;
            $this->dispatch('poker-shown', ...$this->result($show, null), practice: true,
                message: __(['poker.practice_loss', 'poker.practice_draw', 'poker.practice_win'][$show['outcome'] + 1]));

            return;
        }

        $hand = $this->openHand($this->game());
        if ($hand === null || $hand->id !== $this->handId) {
            return;
        }
        $show = null;
        $prize = null;
        $payment = GameCheckout::finish($hand->id, function (array $state) use ($holds, &$show, &$prize) {
            $show = PictureHand::showdown($state, $holds);
            // Award the highest eligible prize from the original offer.
            $prize = $show['outcome'] > 0
                ? collect($state['prizes'])->where('segments', '<=', $show['hand'])->sortByDesc('segments')->first()
                : null;

            return [$show['hand'] * 10 + $show['dealerHand'], $prize];
        });
        $this->handId = null;
        if ($payment === null) {
            return;
        }

        $message = match (true) {
            $prize !== null => __('wheel.award', ['product' => $prize['productName'], 'count' => $prize['amount']]),
            $show['outcome'] > 0 => __('poker.win_no_prize'),
            $show['outcome'] == 0 => __('poker.draw'),
            default => __('poker.loss'),
        };
        $this->dispatch('poker-shown', ...$this->result($show, $prize), practice: false, message: $this->announce($payment, $message));
    }

    private function handName(int $hand): string
    {
        return __('poker.hands.'.PictureHand::HANDS[$hand]);
    }

    private function hand(array $cards): array
    {
        return ['cards' => $cards, 'name' => $this->handName(PictureHand::score($cards)[0])];
    }

    private function result(array $show, ?array $prize): array
    {
        return $show + [
            'name' => $this->handName($show['hand']),
            'dealerName' => $this->handName($show['dealerHand']),
            'prize' => $prize['segments'] ?? null,
            'image' => $prize['image'] ?? null,
        ];
    }

    public function render()
    {
        $game = $this->game();
        $hand = $this->openHand($game);

        return view('livewire.games.kroegpoker', $this->purchaseData($game) + [
            'hand' => $hand !== null ? $this->hand($hand->game_state['cards']) : null,
            'ranks' => PictureHand::RANKS,
            'canResume' => $this->isKiosk() && $this->openHands($game)->exists(),
            'resuming' => isset($this->quote['resumeOnly']) || ($this->isKiosk() && $this->playerId !== null
                && $this->openHands($game)->where('user_id', $this->playerId)->exists()),
            'prizes' => $game->activePrizes()->sortByDesc('segments')->map(fn ($prize) => [
                'hand' => $prize->segments,
                'name' => $this->handName($prize->segments),
                'amount' => $prize->amount,
                'product' => $prize->product->name,
                'image' => $prize->photo(),
            ])->values()->all(),
        ])->layout('layouts.app', ['title' => __('poker.title'), 'hideFooter' => true]);
    }
}
