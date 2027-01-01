<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** @property ProductPivot $pivot */
class Transaction extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const TYPE_TRANSACTION = 0;

    public const TYPE_DEPOSIT = 1;

    public const TYPE_PAYMENT = 2;

    public const TYPE_VOUCHER = 3;

    public const FILTER_TYPES = [
        'transaction' => self::TYPE_TRANSACTION,
        'deposit' => self::TYPE_DEPOSIT,
        'payment' => self::TYPE_PAYMENT,
        'voucher' => self::TYPE_VOUCHER,
    ];

    protected $hidden = [
        'purchase_id',
        'game_state',
        'game_reserve_cents',
        'deleted_at',
    ];

    protected $casts = [
        'price' => 'double',
        'game_state' => 'array',
    ];

    // A transaction belongs to a user
    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    // A transaction belongs to many products
    /** @return BelongsToMany<Product, $this, ProductPivot> */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'transaction_product')->using(ProductPivot::class)->withPivot('price', 'amount')->withTimestamps()->withTrashed();
    }

    // Save as product transaction and atomically decrement the product amounts and the user balance
    // @param iterable<array{product: Product, price: float, amount: int}> $selectedProducts
    public function saveWithProducts(iterable $selectedProducts): void
    {
        DB::transaction(function () use ($selectedProducts) {
            // Lock the user before the products, in the same order as a game purchase
            User::withTrashed()->whereKey($this->user_id)->lockForUpdate()->first();

            $this->type = self::TYPE_TRANSACTION;
            $this->price = 0;
            foreach ($selectedProducts as $selectedProduct) {
                $this->price += $selectedProduct['price'] * $selectedProduct['amount'];
            }
            $this->save();

            foreach ($selectedProducts as $selectedProduct) {
                $this->products()->attach($selectedProduct['product'], [
                    'price' => $selectedProduct['price'],
                    'amount' => $selectedProduct['amount'],
                ]);
                $selectedProduct['product']->decrement('amount', $selectedProduct['amount']);
            }

            $this->redeemVouchers();

            // The kiosk user (id 1) has no balance
            if ($this->user_id != 1) {
                $this->user->decrement('balance', $this->price);
            }
        });
    }

    // A transaction can belong to a game
    /** @return BelongsTo<Game, $this> */
    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class)->withTrashed();
    }

    // Issuing a prize must never count as using it.
    /** @return BelongsTo<Voucher, $this> */
    public function awardedVoucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class, 'awarded_voucher_id')->withTrashed();
    }

    // A transaction can be paid with many vouchers
    /** @return BelongsToMany<Voucher, $this, VoucherPivot> */
    public function vouchers(): BelongsToMany
    {
        return $this->belongsToMany(Voucher::class, 'transaction_voucher')->using(VoucherPivot::class)->withPivot('amount')->withTimestamps()->withTrashed();
    }

    // Get the amount that is paid with vouchers for each product id
    /** @return Collection<int, int> */
    public function voucherAmounts(): Collection
    {
        return $this->vouchers()->get()
            ->groupBy('product_id')
            ->map(fn ($vouchers) => (int) $vouchers->sum('pivot.amount'));
    }

    // Pay the attached products with the available vouchers of the user, this lowers the price
    public function redeemVouchers(): void
    {
        DB::transaction(function () {
            // Prevent that two transactions at the same time use the same voucher
            User::withTrashed()->whereKey($this->user_id)->lockForUpdate()->first();

            $vouchers = Voucher::available($this->user_id)->groupBy('product_id');
            if ($vouchers->isEmpty()) {
                return;
            }

            foreach ($this->products()->get() as $product) {
                $left = $product->pivot->amount;
                foreach ($vouchers->get($product->id, []) as $voucher) {
                    $amount = min($left, $voucher->remaining);
                    if ($amount > 0) {
                        $this->vouchers()->attach($voucher, ['amount' => $amount]);
                        $left -= $amount;
                    }
                }
            }
            $this->subtractVouchers();
        });
    }

    // Change the amount of vouchers that is used for each product id, this lowers the full price
    /** @param array<int, int> $amounts */
    public function setVouchers(array $amounts): void
    {
        DB::transaction(function () use ($amounts) {
            // Prevent that two transactions at the same time use the same voucher
            User::withTrashed()->whereKey($this->user_id)->lockForUpdate()->first();

            $left = $this->products()->get()
                ->mapWithKeys(fn ($product) => [$product->id => min($amounts[$product->id] ?? 0, $product->pivot->amount)])
                ->all();
            $used = [];
            $use = function (Voucher $voucher, int $max) use (&$left, &$used) {
                $amount = min($left[$voucher->product_id] ?? 0, $max);
                if ($amount > 0) {
                    $used[$voucher->id] = ['amount' => ($used[$voucher->id]['amount'] ?? 0) + $amount];
                    $left[$voucher->product_id] -= $amount;
                }
            };

            // Keep the vouchers that are already used, also when they are revoked, before using new ones
            foreach ($this->vouchers()->where('vouchers.user_id', $this->user_id)->orderBy('vouchers.id')->get() as $voucher) {
                $use($voucher, $voucher->pivot->amount);
            }
            foreach (Voucher::available($this->user_id) as $voucher) {
                $use($voucher, $voucher->remaining);
            }

            $this->vouchers()->sync($used);
            $this->subtractVouchers();
        });
    }

    // Lower the full price with the products that are paid with vouchers
    private function subtractVouchers(): void
    {
        $voucherAmounts = $this->voucherAmounts();
        if ($voucherAmounts->isEmpty()) {
            return;
        }
        $discount = $this->products()->get()
            ->sum(fn ($product) => $product->pivot->price * $voucherAmounts->get($product->id, 0));
        $this->price = round($this->price - $discount, 2);
        $this->save();
    }

    // Search by a query
    public static function search($query, $searchQuery)
    {
        return $query->where(fn ($query) => $query->where('name', 'LIKE', '%'.$searchQuery.'%')
            ->orWhere('created_at', 'LIKE', '%'.$searchQuery.'%'));
    }
}
