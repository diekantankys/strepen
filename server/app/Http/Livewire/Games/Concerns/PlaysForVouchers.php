<?php

namespace App\Http\Livewire\Games\Concerns;

use App\Http\Livewire\Components\UserChooser;
use App\Models\Game;
use App\Models\GamePrize;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\NewTransaction;
use App\Services\GameCheckout;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;

// The payment flow that is shared by the games where a voucher can be won
trait PlaysForVouchers
{
    #[Locked]
    public ?array $quote = null;

    // The user that pays on the kiosk
    #[Locked]
    public ?int $playerId = null;

    abstract protected function slug(): string;

    // Get the reason why nobody can play for a voucher right now
    abstract protected function gameUnavailable(Game $game): ?string;

    protected function game(): Game
    {
        // Like the games list, minors can only open the games without a stake
        return Game::with('prizes.product')->where('slug', $this->slug())->where('enabled', true)
            ->when(Auth::user()->minor, fn ($query) => $query->where('free_only', true))->firstOrFail();
    }

    protected function isKiosk(): bool
    {
        return Auth::id() === 1;
    }

    protected function player(): ?User
    {
        return User::find($this->isKiosk() ? $this->playerId : Auth::id());
    }

    #[On('inputValue')]
    public function inputValue($name, $value): void
    {
        if ($name == 'purchase_user' && $this->isKiosk()) {
            $this->resetValidation();
            $this->playerId = $value;
            if ($value !== null) {
                // Hide the error of the chooser
                $this->dispatch('inputValidate', 'purchase_user')->to(UserChooser::class);
            }
        }
    }

    // The pot must be able to pay the prize
    protected function canPay(Game $game, GamePrize $prize): bool
    {
        return $game->totals()['available'] + $game->price_cents + $game->max_deficit_cents >= $prize->cost();
    }

    // Get the reason why this user can't play for a voucher
    protected function playerUnavailable(User $user): ?string
    {
        if ($user->id === 1 || ! $user->active) {
            return __('wheel.personal');
        }
        if ($user->birthday?->isFuture() || $user->minor) {
            return __('wheel.age');
        }

        return null;
    }

    // On the kiosk the player is chosen later in the purchase modal
    protected function unavailable(Game $game): ?string
    {
        return $this->gameUnavailable($game) ?? ($this->isKiosk() ? null : $this->playerUnavailable(Auth::user()));
    }

    protected function startPurchase(Game $game, array $choice = []): void
    {
        $this->resetValidation();
        if ($this->unavailable($game) === null) {
            $this->playerId = null;
            $this->quote = GameCheckout::quote($game, $choice);
        }
    }

    public function cancelPurchase(): void
    {
        $this->quote = null;
        $this->playerId = null;
        $this->resetValidation();
    }

    /**
     * Pay for one round, the callback returns the outcome and the prize that is won, if any,
     * and optionally the secret state of a round that is finished later
     *
     * @param  Closure(Game): array{?int, ?GamePrize, 2?: array}  $resolve
     */
    protected function pay(string $item, Closure $resolve): ?Transaction
    {
        if (! $this->quote) {
            return null;
        }
        if ($this->isKiosk() && $this->playerId === null) {
            $this->dispatch('inputValidate', 'purchase_user')->to(UserChooser::class);

            return null;
        }

        $payment = GameCheckout::buy($this->quote, $item, function (Game $game, User $user) use ($resolve) {
            if ($reason = $this->gameUnavailable($game) ?? $this->playerUnavailable($user)) {
                throw ValidationException::withMessages(['purchase' => $reason]);
            }

            return $resolve($game);
        }, $this->playerId);

        // Let the player know that the kiosk is used with their account
        if ($this->isKiosk() && $payment->wasRecentlyCreated) {
            $payment->user->notify(new NewTransaction($payment));
        }

        $this->quote = null;
        $this->playerId = null;

        return $payment;
    }

    // On the kiosk everybody must see who has played
    protected function announce(Transaction $payment, string $message): string
    {
        return $this->isKiosk() ? $payment->user->firstname.' · '.$message : $message;
    }

    protected function purchaseData(Game $game): array
    {
        $player = $this->player();

        return [
            'game' => $game,
            'isKiosk' => $this->isKiosk(),
            'balance' => $player?->balance,
            'reason' => $player !== null ? $this->playerUnavailable($player) : null,
            'unavailable' => $this->unavailable($game),
            'colors' => GamePrize::COLORS,
        ];
    }
}
