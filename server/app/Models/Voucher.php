<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

/**
 * A voucher gives a user an amount of a product for free
 *
 * @property VoucherPivot $pivot
 * @property-read int $remaining
 */
class Voucher extends Model
{
    use SoftDeletes;

    protected $hidden = [
        'deleted_at',
    ];

    protected $fillable = ['user_id', 'product_id', 'name', 'amount'];

    protected $casts = [
        'amount' => 'integer',
    ];

    // A voucher belongs to a user
    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    // A voucher belongs to a product
    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    // A voucher is used by many transactions, deleted transactions give their vouchers back
    /** @return BelongsToMany<Transaction, $this, VoucherPivot> */
    public function transactions(): BelongsToMany
    {
        return $this->belongsToMany(Transaction::class, 'transaction_voucher')->using(VoucherPivot::class)->withPivot('amount')->withTimestamps();
    }

    // A voucher can be won with a game
    /** @return HasOne<Transaction, $this> */
    public function award(): HasOne
    {
        return $this->hasOne(Transaction::class, 'awarded_voucher_id')->withTrashed();
    }

    // Load the used amount together with the vouchers
    /** @return Builder<static> */
    public static function withUsed(): Builder
    {
        return static::query()->withSum('transactions as used', 'transaction_voucher.amount');
    }

    // Get the amount of products that are still free
    public function getRemainingAttribute(): int
    {
        $used = array_key_exists('used', $this->attributes)
            ? $this->attributes['used']
            : $this->transactions()->sum('transaction_voucher.amount');

        return max(0, $this->amount - (int) $used);
    }

    // Get the vouchers a user can still use, the oldest first
    /** @return Collection<int, static> */
    public static function available(int $userId): Collection
    {
        return static::withUsed()->with('product')
            ->where('user_id', $userId)
            ->orderBy('id')
            ->get()
            ->filter(fn ($voucher) => $voucher->remaining > 0)
            ->values();
    }

    // Get the amount of products a user can still get for free, by product id
    /** @return Collection<int, int> */
    public static function availableAmounts(int $userId): Collection
    {
        return static::available($userId)
            ->groupBy('product_id')
            ->map(fn ($vouchers) => $vouchers->sum('remaining'));
    }

    // Search by a query
    public static function search($query, $searchQuery)
    {
        return $query->where(fn ($query) => $query->where('name', 'LIKE', '%'.$searchQuery.'%')
            ->orWhere('created_at', 'LIKE', '%'.$searchQuery.'%')
            ->orWhereHas('product', fn ($query) => $query->where('name', 'LIKE', '%'.$searchQuery.'%'))
            ->orWhereHas('user', fn ($query) => User::search($query, $searchQuery)));
    }
}
