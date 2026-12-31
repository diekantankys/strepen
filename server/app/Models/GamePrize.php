<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A voucher that can be won with a game, the chance is the amount of segments on the wheel, or the percentage in the race
 */
class GamePrize extends Model
{
    // The drawings in public/images/games/prizes
    public const ICONS = ['ticket', 'beer', 'special-beer', 'radler', 'bottle', 'wine', 'shot', 'cola', 'ice-tea', 'chips', 'tosti', 'frikandel'];

    // Every prize of a game has its own color
    public const COLORS = ['#23c9a1', '#3a9df0', '#f0569a', '#8fd14b', '#ee6f45', '#35c4d8', '#c7a6ff', '#b98a5a'];

    protected $fillable = ['product_id', 'amount', 'segments', 'icon'];

    protected $casts = [
        'amount' => 'integer',
        'segments' => 'integer',
    ];

    // A prize belongs to a product, discontinued products can't be won
    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->where('active', true);
    }

    // Get the value of the voucher in cents
    public function cost(): int
    {
        return (int) round($this->product->price * 100) * $this->amount;
    }
}
