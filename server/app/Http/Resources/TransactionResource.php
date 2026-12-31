<?php

namespace App\Http\Resources;

use App\Models\Transaction;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Transaction
 */
class TransactionResource extends JsonResource
{
    public function toArray($request)
    {
        $type = 'unknown';
        if ($this->type == Transaction::TYPE_TRANSACTION) {
            $type = 'transaction';
        }
        if ($this->type == Transaction::TYPE_DEPOSIT) {
            $type = 'deposit';
        }
        if ($this->type == Transaction::TYPE_PAYMENT) {
            $type = 'food'; // For backwards compatability
        }

        if ($this->type == Transaction::TYPE_VOUCHER) {
            $type = 'voucher';
        }

        return [
            'id' => $this->id,
            'type' => $type,
            'name' => $this->name,
            'price' => $this->price,
            'created_at' => $this->created_at,
            'updated_at' => $this->when($request->user()->manager, $this->updated_at),
            'user' => new UserResource($this->whenLoaded('user')),
            'products' => ProductResource::collection($this->whenLoaded('products')),
            'awarded_voucher_id' => $this->when($type === 'voucher', $this->awarded_voucher_id),
            'vouchers' => $this->whenLoaded('vouchers', fn () => $this->vouchers->map(fn ($voucher) => [
                'id' => $voucher->id,
                'product_id' => $voucher->product_id,
                'amount' => $voucher->pivot->amount,
            ])),
        ];
    }
}
