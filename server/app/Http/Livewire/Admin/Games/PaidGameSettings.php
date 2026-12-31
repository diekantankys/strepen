<?php

namespace App\Http\Livewire\Admin\Games;

use App\Http\Livewire\PaginationComponent;
use App\Models\Game;
use App\Models\GamePrize;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

// The settings that are shared by the games where a voucher can be won
abstract class PaidGameSettings extends PaginationComponent
{
    public bool $enabled;

    // Only practice rounds, without payments and vouchers
    public bool $freeOnly;

    public $price;

    // Every prize has a product, an amount and its own chance
    public array $prizes = [];

    public $maxDeficit;

    // The part of the price in percents that players should win back on average
    public $payout = 90;

    abstract protected function slug(): string;

    // The language file with the texts that are different from the wheel
    abstract protected function lang(): string;

    // The most that one prize can have as chance
    abstract protected function maxSegments(): int;

    // Get the chance of a prize in percents
    abstract protected function percent(int $segments): float;

    abstract protected function canAddPrize(): bool;

    abstract protected function chanceError(): ?string;

    // Get the value in cents that players win on average per round
    abstract protected function averagePayout(Collection $costs): float;

    // Get fair chances for prizes with these values in cents, with the same keys
    abstract protected function balancedSegments(array $costs, float $budget): array;

    // The prizes to start with when nothing is set up yet
    abstract protected function startPrizes(): int;

    protected function text(string $key, array $replace = []): string
    {
        return __((Lang::has($this->lang().'.'.$key) ? $this->lang() : 'wheel').'.'.$key, $replace);
    }

    private function game(): Game
    {
        return Game::where('slug', $this->slug())->firstOrFail();
    }

    public function mount(): void
    {
        $game = $this->game();
        $this->enabled = $game->enabled;
        $this->freeOnly = $game->free_only;
        $this->price = number_format($game->price_cents / 100, 2, '.', '');
        $this->prizes = $game->prizes->map(fn ($prize) => [
            'product' => $prize->product?->id,
            'amount' => $prize->amount,
            'segments' => $prize->segments,
        ])->all();
        if (count($this->prizes) == 0) {
            for ($i = 0; $i < $this->startPrizes(); $i++) {
                $this->addPrize();
            }
        }
        $this->maxDeficit = number_format($game->max_deficit_cents / 100, 2, '.', '');
    }

    public function addPrize(): void
    {
        if ($this->canAddPrize()) {
            $this->prizes[] = ['product' => null, 'amount' => 1, 'segments' => 1];
        }
    }

    public function removePrize(int $index): void
    {
        unset($this->prizes[$index]);
        $this->prizes = array_values($this->prizes);
        $this->resetValidation();
    }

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

    private function products(): Collection
    {
        return Product::where('active', true)->where('price', '>', 0)->orderBy('name')->get();
    }

    // Get the current value of the prizes that are completely filled in
    private function costs(Collection $products): Collection
    {
        return collect($this->prizes)
            ->filter(fn ($prize) => is_numeric($prize['amount']) && $prize['amount'] >= 1 && $products->contains('id', $prize['product']))
            ->map(function ($prize) use ($products) {
                $product = $products->firstWhere('id', $prize['product']);
                $percent = $this->percent((int) $prize['segments']);
                $cost = (int) round($product->price * 100) * (int) $prize['amount'];

                return [
                    'name' => (int) $prize['amount'].' × '.$product->name,
                    'percent' => $percent,
                    'cost' => $cost,
                    'average' => $cost * $percent / 100,
                ];
            });
    }

    private function money(float $money): string
    {
        return Setting::get('currency_symbol').' '.(App::isLocale('nl') ? number_format($money, 2, ',', '.') : number_format($money, 2, '.', ','));
    }

    // Get the chances of all prizes together
    protected function segments(): int
    {
        return (int) collect($this->prizes)->sum(fn ($prize) => (int) ($prize['segments'] ?? 0));
    }

    public function save(): void
    {
        abort_unless(Auth::user()->manager, 403);
        // A discontinued prize must not prevent switching off an active game.
        if (! $this->enabled) {
            $products = Product::where('active', true)->pluck('id');
            $this->prizes = collect($this->prizes)->filter(fn ($prize) => $products->contains($prize['product'] ?? null))->values()->all();
        }
        $this->validate([
            'price' => 'required|numeric|decimal:0,2|min:0.01|max:9999.99',
            'prizes' => [Rule::requiredIf($this->enabled), 'array'],
            'prizes.*.product' => ['required', 'integer',
                Rule::exists('products', 'id')->where('active', true)->whereNull('deleted_at')],
            'prizes.*.amount' => 'required|integer|min:1|max:1000',
            'prizes.*.segments' => 'required|integer|between:1,'.$this->maxSegments(),
            'maxDeficit' => 'required|numeric|decimal:0,2|min:0|max:999999.99',
        ], attributes: [
            'prizes' => $this->text('prizes'),
            'prizes.*.product' => $this->text('product'),
            'prizes.*.amount' => $this->text('quantity'),
            'prizes.*.segments' => $this->text('odds'),
        ]);
        if ($error = $this->chanceError()) {
            throw ValidationException::withMessages(['prizes' => $error]);
        }

        DB::transaction(function () {
            $game = Game::where('slug', $this->slug())->lockForUpdate()->firstOrFail();
            $game->enabled = $this->enabled;
            $game->free_only = $this->freeOnly;
            $game->price_cents = (int) round($this->price * 100);
            $game->max_deficit_cents = (int) round($this->maxDeficit * 100);
            $game->prizes()->delete();
            foreach ($this->prizes as $prize) {
                $game->prizes()->create([
                    'product_id' => $prize['product'],
                    'amount' => $prize['amount'],
                    'segments' => $prize['segments'],
                ]);
            }
            if ($game->enabled && $game->activePrizes()->count() < count($this->prizes)) {
                throw ValidationException::withMessages(['prizes' => __('wheel.unavailable')]);
            }
            if ($game->enabled && ! $game->free_only && $game->totals()['pot'] < -$game->max_deficit_cents) {
                throw ValidationException::withMessages(['maxDeficit' => __('wheel.limit_error')]);
            }
            $game->save();
        });

        session()->flash('game-saved', __('wheel.saved'));
    }

    public function render()
    {
        abort_unless(Auth::user()->manager, 403);
        $game = $this->game();
        $products = $this->products();
        $costs = $this->costs($products);

        // Every round is a payment, and a won prize has the same purchase id
        $rounds = Transaction::with('user')->where('game_id', $game->id)
            ->where('type', Transaction::TYPE_PAYMENT)
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(10);
        $awards = Transaction::whereIn('purchase_id', $rounds->pluck('purchase_id'))
            ->where('type', Transaction::TYPE_VOUCHER)->get()->keyBy('purchase_id');

        return view('livewire.admin.games.paid-game-settings', [
            'game' => $game,
            'text' => $this->text(...),
            'percent' => $this->percent(...),
            'totals' => $game->totals(),
            'products' => $products,
            'costs' => $costs,
            'average' => $costs->isEmpty() ? 0 : $this->averagePayout($costs),
            'suggestedPrice' => $this->suggestedPrice($costs),
            'money' => $this->money(...),
            'colors' => GamePrize::COLORS,
            'rounds' => $rounds,
            'awards' => $awards,
            'segments' => $this->segments(),
            'maxSegments' => $this->maxSegments(),
            'canAddPrize' => $this->canAddPrize(),
        ])->layout('layouts.app', ['title' => $this->text('title').' - Admin']);
    }
}
