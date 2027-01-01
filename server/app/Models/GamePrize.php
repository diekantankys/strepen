<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A voucher that can be won with a game, the chance is the amount of segments on the wheel, or the percentage in the race
 */
class GamePrize extends Model
{
    // Every prize of a game has its own color
    public const COLORS = ['#23c9a1', '#3a9df0', '#f0569a', '#8fd14b', '#ee6f45', '#35c4d8', '#c7a6ff', '#b98a5a'];

    protected $fillable = ['product_id', 'amount', 'segments'];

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

    // Snapshot the actual product photo without a placeholder.
    public function photo(): ?string
    {
        return $this->product?->image ? '/storage/products/'.$this->product->image : null;
    }

    public function image(): string
    {
        return $this->photo() ?? '/storage/products/'.Setting::get('default_product_image');
    }

    // Get the value of the voucher in cents
    public function cost(): int
    {
        return (int) round($this->product->price * 100) * $this->amount;
    }
}
