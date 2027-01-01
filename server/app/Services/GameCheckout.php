<?php

namespace App\Services;

use App\Models\Game;
use App\Models\GamePrize;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Voucher;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GameCheckout
{
    // Players may pay until their balance after paying would drop below the minimal user balance setting
    public static function canAfford(float $balance, float $price): bool
    {
        return round($balance - $price, 2) >= (float) Setting::get('min_user_balance');
    }

    // Store this snapshot in a locked property until the player confirms.
    public static function quote(Game $game, array $choice = []): array
    {
        return ['id' => (string) Str::uuid(), 'choice' => array_keys($choice)] + $choice + self::offer($game);
    }

    private static function offer(Game $game): array
    {
        return [
            'user' => Auth::id(),
            'game' => $game->id,
            'price' => $game->price_cents,
            'prizes' => $game->activePrizes()->map(fn ($prize) => [
                'product' => $prize->product_id,
                'productName' => $prize->product->name,
                'value' => $prize->cost(),
                'amount' => $prize->amount,
                'segments' => $prize->segments,
                'image' => $prize->image(),
            ])->all(),
        ];
    }

    /**
     * Resolve the purchase server-side while holding the account and pot locks.
     * The callback returns the outcome and the prize that is won, if any.
     * On the kiosk the chosen player pays, everybody else always pays for themselves.
     *
     * @param  Closure(Game, User): array{int, ?GamePrize}  $resolve
     */
    public static function buy(array $quote, string $item, Closure $resolve, ?int $kioskPlayerId = null): Transaction
    {
        abort_unless(Auth::check() && Auth::id() === $quote['user'], 403);
        $playerId = Auth::id() === 1 ? $kioskPlayerId : Auth::id();
        abort_if($playerId === null || $playerId === 1, 403);

        return DB::transaction(function () use ($quote, $item, $resolve, $playerId) {
            $user = User::lockForUpdate()->findOrFail($playerId);
            abort_unless($user->active, 403);
            // Lock the game before any snapshot reads so concurrent spins see the latest pot.
            $game = Game::lockForUpdate()->findOrFail($quote['game']);
            $previous = Transaction::where('purchase_id', $quote['id'])
                ->where('type', Transaction::TYPE_PAYMENT)->first();
            if ($previous) {
                return $previous;
            }

            $game->setRelation('prizes', $game->prizes()->with(['product' => fn ($query) => $query->lockForUpdate()])->get());
            if (! $game->enabled || $game->price_cents < 1 || self::offer($game) !== Arr::except($quote, ['id', 'choice', ...$quote['choice']])) {
                throw ValidationException::withMessages(['purchase' => __('wheel.changed')]);
            }

            $price = $game->price_cents / 100;
            if (! self::canAfford($user->balance, $price)) {
                throw ValidationException::withMessages(['purchase' => __('wheel.insufficient')]);
            }

            [$result, $prize] = $resolve($game, $user);
            $payment = new Transaction;
            $payment->type = Transaction::TYPE_PAYMENT;
            $payment->game_id = $game->id;
            $payment->purchase_id = $quote['id'];
            $payment->game_result = $result;
            $payment->name = $item;
            $payment->price = $price;
            $user->transactions()->save($payment);
            $user->decrement('balance', $price);

            if ($prize !== null) {
                self::awardVoucher($payment, $prize);
            }

            return $payment;
        }, 3);
    }

    private static function awardVoucher(Transaction $payment, GamePrize $prize): void
    {
        $voucher = Voucher::create([
            'user_id' => $payment->user_id,
            'product_id' => $prize->product_id,
            'name' => $payment->name,
            'amount' => $prize->amount,
        ]);

        $award = new Transaction;
        $award->user_id = $payment->user_id;
        $award->type = Transaction::TYPE_VOUCHER;
        $award->game_id = $prize->game_id;
        $award->purchase_id = $payment->purchase_id;
        $award->awarded_voucher_id = $voucher->id;
        $award->prize_cost_cents = $prize->cost();
        $award->name = __('wheel.award', ['product' => $prize->product->name, 'count' => $voucher->amount]);
        $award->price = 0;
        $award->save();
    }
}
