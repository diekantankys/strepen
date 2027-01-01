<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class Game extends Model
{
    use SoftDeletes;

    // The games that a manager has to set up, only these are shown on the admin games page
    public const WITH_SETUP = ['spin-the-wheel', 'kratrace', 'kroegpoker'];

    protected $hidden = ['deleted_at'];

    protected $fillable = ['name', 'slug'];

    protected $casts = [
        'enabled' => 'boolean',
        'free_only' => 'boolean',
        'price_cents' => 'integer',
        'max_deficit_cents' => 'integer',
    ];

    // Keep the pot reconstructible from the actual payments and the price at award time.
    public function totals(): array
    {
        $totals = Transaction::where('game_id', $this->id)
            ->selectRaw('SUM(price) as revenue, SUM(prize_cost_cents) as costs, SUM(game_reserve_cents) as reserved, COUNT(prize_cost_cents) as wins, COUNT(*) as entries')
            ->toBase()->first();
        $revenue = (int) round($totals->revenue * 100);
        $costs = (int) $totals->costs;

        return [
            'revenue' => $revenue,
            'costs' => $costs,
            'pot' => $revenue - $costs,
            'reserved' => (int) $totals->reserved,
            'available' => $revenue - $costs - (int) $totals->reserved,
            'wins' => $totals->wins,
            'spins' => $totals->entries - $totals->wins,
        ];
    }

    /** @return HasMany<GamePrize, $this> */
    public function prizes(): HasMany
    {
        return $this->hasMany(GamePrize::class)->orderBy('id');
    }

    // Get the prizes that can be won right now
    /** @return Collection<int, GamePrize> */
    public function activePrizes(): Collection
    {
        return $this->prizes->filter(fn ($prize) => $prize->product !== null && $prize->cost() > 0)->values()->toBase();
    }

    public function scores(): HasMany
    {
        return $this->hasMany(GameScore::class);
    }
}
