<?php

namespace App\Http\Livewire\Admin\Transactions;

use App\Http\Livewire\Components\ProductsChooser;
use App\Http\Livewire\Components\UserChooser;
use App\Http\Livewire\Concerns\ManagesChooserValidation;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Item extends Component
{
    use ManagesChooserValidation;

    public $transaction;

    public $oldUserId;

    public $createdAtDate;

    public $createdAtTime;

    public $selectedProducts = [];

    // The amount of vouchers that is used for each product id
    public $voucherAmounts = [];

    public $isEditing = false;

    public $isDeleting = false;

    public $rules = [
        'transaction.user_id' => 'required|integer|exists:users,id,deleted_at,NULL',
        'transaction.name' => 'required|min:2|max:48',
        'createdAtDate' => 'required|date_format:Y-m-d',
        'createdAtTime' => 'required|date_format:H:i:s',
        'selectedProducts.*.product_id' => 'required|integer|exists:products,id',
        'selectedProducts.*.price' => 'required|numeric|min:0',
        'selectedProducts.*.amount' => 'required|integer|min:1',
        'transaction.price' => 'required|numeric|min:0.01',
    ];

    public $listeners = ['inputValue'];

    public function mount()
    {
        $this->oldUserId = $this->transaction->user_id;

        $this->createdAtDate = $this->transaction->created_at->format('Y-m-d');
        $this->createdAtTime = $this->transaction->created_at->format('H:i:s');

        $this->selectedProducts = [];
        foreach ($this->transaction->products as $product) {
            $selectedProduct = [];
            $selectedProduct['product_id'] = $product->id;
            $selectedProduct['price'] = $product->pivot->price;
            $selectedProduct['amount'] = $product->pivot->amount;
            $this->selectedProducts[] = $selectedProduct;
        }

        $this->voucherAmounts = $this->transaction->voucherAmounts()->all();
    }

    // Always start with the saved transaction when the edit modal opens
    public function updatedIsEditing($isEditing)
    {
        if ($isEditing) {
            $this->resetErrorBag();
            $this->invalidInputs = [];
            $this->transaction->refresh();
            $this->mount();
            $this->fitVoucherAmounts();
        }
    }

    // Get the most vouchers that can be used for each selected product id
    private function maxVoucherAmounts(): array
    {
        if ($this->transaction->type != Transaction::TYPE_TRANSACTION || $this->transaction->user_id == null) {
            return [];
        }

        $available = Voucher::available($this->transaction->user_id)
            ->groupBy('product_id')
            ->map(fn ($vouchers) => $vouchers->sum('remaining'));
        $used = $this->transaction->user_id == $this->oldUserId ? $this->transaction->voucherAmounts() : collect();

        return collect($this->selectedProducts)
            ->mapWithKeys(fn ($selectedProduct) => [$selectedProduct['product_id'] => min(
                (int) $selectedProduct['amount'],
                $available->get($selectedProduct['product_id'], 0) + $used->get($selectedProduct['product_id'], 0)
            )])
            ->filter(fn ($max) => $max > 0)
            ->all();
    }

    private function fitVoucherAmounts(): void
    {
        foreach ($this->maxVoucherAmounts() as $productId => $max) {
            $this->voucherAmounts[$productId] = min((int) ($this->voucherAmounts[$productId] ?? 0), $max);
        }
    }

    public function inputValue($name, $value)
    {
        // The choosers send their values to all transactions on the page
        if (! $this->isEditing) {
            return;
        }

        if ($name == 'item_user') {
            $this->setInputInvalid('item_user', false);
            if ($this->transaction->user_id != $value) {
                $this->transaction->user_id = $value;
                $this->voucherAmounts = $value == $this->oldUserId ? $this->transaction->voucherAmounts()->all() : [];
                $this->fitVoucherAmounts();
            }
        }

        if ($name == 'item_products') {
            $this->setInputInvalid('item_products', false);
            $this->selectedProducts = $value;
            $this->fitVoucherAmounts();
        }
    }

    public function editTransaction()
    {
        abort_if($this->transaction->game_id !== null, 403);

        // Validate same input
        $this->requireInput('item_user', $this->transaction->user_id);
        $this->dispatch('inputValidate', 'item_user')->to(UserChooser::class);
        if ($this->transaction->type == Transaction::TYPE_TRANSACTION) {
            $this->requireInput('item_products', collect($this->selectedProducts)->filter(fn ($selectedProduct) => $selectedProduct['amount'] > 0));
            $this->dispatch('inputValidate', 'item_products')->to(ProductsChooser::class);
        }
        // Deposits and payments can't be moved to the kiosk user, which has no balance
        $this->validateOnly('transaction.user_id', $this->transaction->type == Transaction::TYPE_TRANSACTION ? null : [
            'transaction.user_id' => $this->rules['transaction.user_id'].'|not_in:1',
        ]);
        $this->validateOnly('transaction.name');
        $this->validateOnly('createdAtDate');
        $this->validateOnly('createdAtTime');

        if ($this->transaction->type == Transaction::TYPE_TRANSACTION) {
            // Validate input
            $this->validateOnly('selectedProducts.*.product_id');
            $this->validateOnly('selectedProducts.*.price');
            $this->validateOnly('selectedProducts.*.amount');
            $maxVoucherAmounts = $this->maxVoucherAmounts();
            foreach ($maxVoucherAmounts as $productId => $max) {
                $this->validate(
                    ['voucherAmounts.'.$productId => 'nullable|integer|min:0|max:'.$max],
                    attributes: ['voucherAmounts.'.$productId => __('admin/transactions.item.vouchers')]
                );
            }

            $selectedProducts = collect($this->selectedProducts)->map(function ($selectedProduct) {
                $product = Product::findOrFail($selectedProduct['product_id']);
                $product->selectedPrice = $selectedProduct['price'];
                $product->selectedAmount = $selectedProduct['amount'];

                return $product;
            });

            if ($selectedProducts->count() == 0) {
                return;
            }

            // Edit transaction
            $this->transaction->price = 0;
            foreach ($selectedProducts as $product) {
                $this->transaction->price += $product->selectedPrice * $product->selectedAmount;
            }

            // Detach and attach products to transaction
            $this->transaction->products()->detach();
            foreach ($selectedProducts as $product) {
                $this->transaction->products()->attach($product, [
                    'price' => $product->selectedPrice,
                    'amount' => $product->selectedAmount,
                ]);
            }
            $this->transaction->setVouchers(array_map('intval', array_intersect_key($this->voucherAmounts, $maxVoucherAmounts)));

            // Recalculate amounts of all products (Very slow)
            Product::chunk(50, function ($products) {
                foreach ($products as $product) {
                    $product->recalculateAmount();
                    $product->save();
                }
            });
        }

        if ($this->transaction->type == Transaction::TYPE_DEPOSIT || $this->transaction->type == Transaction::TYPE_PAYMENT) {
            // Validate input
            $this->validateOnly('transaction.price');
        }

        $this->transaction->created_at = $this->createdAtDate.' '.$this->createdAtTime;
        $this->transaction->save();

        // Recalculate old user balance
        if ($this->oldUserId != $this->transaction->user_id) {
            $user = User::find($this->oldUserId);
            $user->recalculateBalance();
            $user->save();
            $this->oldUserId = $this->transaction->user_id;
        }

        // Recalculate user balance
        $user = User::find($this->transaction->user_id);
        $user->recalculateBalance();
        $user->save();

        $this->isEditing = false;
        $this->dispatch('refresh')->to(Crud::class);
    }

    // A deleted game payment also takes back the won voucher, but what is already used stays free
    private function revokePrize(): void
    {
        if ($this->transaction->purchase_id === null) {
            return;
        }

        $award = Transaction::where('purchase_id', $this->transaction->purchase_id)
            ->where('type', Transaction::TYPE_VOUCHER)
            ->first();
        if ($award === null) {
            return;
        }

        $voucher = $award->awardedVoucher;
        if ($voucher !== null && ! $voucher->trashed() && $voucher->remaining > 0) {
            $voucher->delete();
        }
        $award->delete();
    }

    public function deleteTransaction()
    {
        $this->isDeleting = false;

        // Delete and recalculate user balance
        DB::transaction(function () {
            $this->revokePrize();
            $this->transaction->delete();
        });

        $user = $this->transaction->user;
        $user->recalculateBalance();
        $user->save();

        // Recalculate amounts of all inventory products
        foreach ($this->transaction->products as $product) {
            $product->recalculateAmount();
            $product->save();
        }

        $this->dispatch('refresh')->to(Crud::class);
    }

    public function render()
    {
        unset($this->transaction->user);
        unset($this->transaction->products);

        $maxVoucherAmounts = $this->isEditing ? $this->maxVoucherAmounts() : [];

        return view('livewire.admin.transactions.item', [
            'maxVoucherAmounts' => $maxVoucherAmounts,
            'voucherProducts' => count($maxVoucherAmounts) > 0
                ? Product::withTrashed()->whereKey(array_keys($maxVoucherAmounts))->orderByRaw('LOWER(name)')->get()
                : collect(),
        ]);
    }
}
