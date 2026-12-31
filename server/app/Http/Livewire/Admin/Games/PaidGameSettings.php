<?php

namespace App\Http\Livewire\Admin\Games;

use App\Http\Livewire\PaginationComponent;
use App\Models\Game;
use App\Models\GamePrize;
use App\Models\Product;
use App\Models\Transaction;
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

    // Every prize has a product, an amount, an icon and its own chance
    public array $prizes = [];

    public $maxDeficit;

    abstract protected function slug(): string;

    // The language file with the texts that are different from the wheel
    abstract protected function lang(): string;

    // The most that one prize can have as chance
    abstract protected function maxSegments(): int;

    // Get the chance of a prize in percents
    abstract protected function percent(int $segments): float;

    abstract protected function canAddPrize(): bool;

    abstract protected function chanceError(): ?string;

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
            'icon' => $prize->icon,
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
            $this->prizes[] = ['product' => null, 'amount' => 1, 'segments' => 1, 'icon' => 'ticket'];
        }
    }

    public function removePrize(int $index): void
    {
        unset($this->prizes[$index]);
        $this->prizes = array_values($this->prizes);
        $this->resetValidation();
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
            'prizes.*.icon' => ['required', Rule::in(GamePrize::ICONS)],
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
                    'icon' => $prize['icon'],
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
        $products = Product::where('active', true)->where('price', '>', 0)->orderBy('name')->get();
        // Only show the prizes that are completely filled in
        $costs = collect($this->prizes)
            ->filter(fn ($prize) => is_numeric($prize['amount']) && $products->contains('id', $prize['product']))
            ->map(fn ($prize) => [
                'name' => (int) $prize['amount'].' × '.$products->firstWhere('id', $prize['product'])->name,
                'percent' => $this->percent((int) $prize['segments']),
                'cost' => (int) round($products->firstWhere('id', $prize['product'])->price * 100) * (int) $prize['amount'],
            ]);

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
            'icons' => GamePrize::ICONS,
            'colors' => GamePrize::COLORS,
            'rounds' => $rounds,
            'awards' => $awards,
            'segments' => $this->segments(),
            'maxSegments' => $this->maxSegments(),
            'canAddPrize' => $this->canAddPrize(),
        ])->layout('layouts.app', ['title' => $this->text('title').' - Admin']);
    }
}
