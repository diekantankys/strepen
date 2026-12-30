<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/** @property ProductPivot $pivot */
class Transaction extends Model
{
    use HasFactory;
    use SoftDeletes;

    // A transaction can be a normal transaction, a deposit or a payment
    public const TYPE_TRANSACTION = 0;

    public const TYPE_DEPOSIT = 1;

    public const TYPE_PAYMENT = 2;

    protected $hidden = [
        'deleted_at',
    ];

    protected $casts = [
        'price' => 'double',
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

            // The kiosk user (id 1) has no balance
            if ($this->user_id != 1) {
                $this->user->decrement('balance', $this->price);
            }
        });
    }

    // Search by a query
    public static function search($query, $searchQuery)
    {
        return $query->where(fn ($query) => $query->where('name', 'LIKE', '%'.$searchQuery.'%')
            ->orWhere('created_at', 'LIKE', '%'.$searchQuery.'%'));
    }
}
