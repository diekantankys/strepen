<?php

namespace App\Http\Livewire\Admin\Transactions;

use App\Http\Livewire\Components\ProductsChooser;
use App\Http\Livewire\Components\UserChooser;
use App\Http\Livewire\Concerns\ManagesChooserValidation;
use App\Http\Livewire\PaginationComponent;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\NewDeposit;
use App\Notifications\NewTransaction;
use Illuminate\Support\Facades\DB;

class Crud extends PaginationComponent
{
    use ManagesChooserValidation;

    public $user_id;

    public $userIdTemp;

    public $type;

    public $product_id;

    public $productIdTemp;

    public $transaction;

    public $selectedProducts = [];

    public $users;

    public $userAmounts;

    public $isCreatingTransaction = false;

    public $isCreatingDeposit = false;

    public $creatingDepositTab = 'single';

    public $isCreatingPayment = false;

    public $creatingPaymentTab = 'single';

    public $sendNotification = true;

    public $rules = [
        'transaction.user_id' => 'required|integer|exists:users,id,deleted_at,NULL',
        'transaction.name' => 'required|min:2|max:48',
        'selectedProducts.*.product_id' => 'required|integer|exists:products,id',
        'selectedProducts.*.price' => 'required|numeric|min:0',
        'selectedProducts.*.amount' => 'required|integer|min:1',
        'transaction.price' => 'required|numeric|min:0.01',
        'userAmounts.*' => 'nullable|numeric|min:0.01',
    ];

    public $queryString = [
        'sort_by' => ['except' => ''],
        'query' => ['except' => ''],
        'type' => ['except' => ''],
        'user_id',
        'product_id',
    ];

    public $listeners = ['refresh' => '$refresh', 'inputValue'];

    public function mount()
    {
        if (
            $this->sort_by != 'created_at' && $this->sort_by != 'name' && $this->sort_by != 'name_desc' &&
            $this->sort_by != 'price_desc' && $this->sort_by != 'price'
        ) {
            $this->sort_by = null;
        }

        if ($this->type != 'transaction' && $this->type != 'deposit' && $this->type != 'payment') {
            $this->type = null;
        }

        if ($this->user_id != 1 && User::where('id', $this->user_id)->count() == 0) {
            $this->user_id = null;
        }

        if (Product::where('id', $this->product_id)->count() == 0) {
            $this->product_id = null;
        }

        $this->transaction = new Transaction;
        $this->sendNotification = true;

        $this->users = User::where('active', true)
            ->where('id', '!=', 1)
            ->orderByRaw('active DESC, LOWER(firstname)')
            ->get();
        $this->userAmounts = array_fill(0, $this->users->count(), '');
    }

    public function inputValue($name, $value)
    {
        if ($name == 'user_filter') {
            $this->userIdTemp = $value;
        }

        if ($name == 'product_filter') {
            $this->productIdTemp = $value;
        }

        if ($name == 'user') {
            $this->setInputInvalid('user', false);
            $this->transaction->user_id = $value;
        }

        if ($name == 'products') {
            $this->setInputInvalid('products', false);
            $this->selectedProducts = $value;
        }
    }

    public function search()
    {
        if ($this->type != 'transaction' && $this->type != 'deposit' && $this->type != 'payment') {
            $this->type = null;
        }

        $this->user_id = $this->userIdTemp;
        $this->product_id = $this->productIdTemp;
        $this->resetPage();
    }

    // Create transaction model
    public function openCreateTransaction()
    {
        $this->transaction->name = __('admin/transactions.crud.name_default_transaction').' '.date('Y-m-d H:i:s');
        $this->isCreatingTransaction = true;
    }

    public function createTransaction()
    {
        // Validate input
        $this->requireInput('user', $this->transaction->user_id);
        $this->requireInput('products', collect($this->selectedProducts)->filter(fn ($selectedProduct) => $selectedProduct['amount'] > 0));
        $this->dispatch('inputValidate', 'user')->to(UserChooser::class);
        $this->dispatch('inputValidate', 'products')->to(ProductsChooser::class);
        $this->validateOnly('transaction.user_id');
        $this->validateOnly('transaction.name');
        $this->validateOnly('selectedProducts.*.product_id');
        $this->validateOnly('selectedProducts.*.price');
        $this->validateOnly('selectedProducts.*.amount');

        $selectedProducts = collect($this->selectedProducts)->map(fn ($selectedProduct) => [
            'product' => Product::findOrFail($selectedProduct['product_id']),
            'price' => $selectedProduct['price'],
            'amount' => $selectedProduct['amount'],
        ]);

        if ($selectedProducts->count() == 0) {
            return;
        }

        $this->transaction->saveWithProducts($selectedProducts);

        // Send user new transaction notification after the transaction is committed
        if ($this->sendNotification && $this->transaction->user_id != 1) {
            $this->transaction->user->notifySafely(new NewTransaction($this->transaction));
        }

        // Refresh page
        $this->dispatch('inputClear', 'user')->to(UserChooser::class);
        $this->dispatch('inputClear', 'products')->to(ProductsChooser::class);
        $this->mount();
        $this->isCreatingTransaction = false;
    }

    // Create deposit model
    public function openCreateDeposit()
    {
        $this->transaction->name = __('admin/transactions.crud.name_default_deposit').' '.date('Y-m-d H:i:s');
        $this->isCreatingDeposit = true;
    }

    public function createDeposit()
    {
        $this->createBalanceTransactions(Transaction::TYPE_DEPOSIT, $this->creatingDepositTab);
        $this->isCreatingDeposit = false;
    }

    // Create payment model
    public function openCreatePayment()
    {
        $this->transaction->name = __('admin/transactions.crud.name_default_payment').' '.date('Y-m-d H:i:s');
        $this->isCreatingPayment = true;
    }

    public function createPayment()
    {
        $this->createBalanceTransactions(Transaction::TYPE_PAYMENT, $this->creatingPaymentTab);
        $this->isCreatingPayment = false;
    }

    // Create deposit or payment transactions for a single user or multiple users
    private function createBalanceTransactions(int $type, string $tab)
    {
        $transactions = [];

        if ($tab == 'single') {
            $this->requireInput('user', $this->transaction->user_id);
            $this->dispatch('inputValidate', 'user')->to(UserChooser::class);
            $this->validateOnly('transaction.name');
            // The kiosk user (id 1) has no balance
            $this->validateOnly('transaction.user_id', ['transaction.user_id' => $this->rules['transaction.user_id'].'|not_in:1']);
            $this->validateOnly('transaction.price');

            $this->transaction->type = $type;
            $transactions[] = $this->transaction;
        }

        if ($tab == 'multiple') {
            $this->validateOnly('transaction.name');
            $this->validateOnly('userAmounts.*');

            foreach ($this->users as $index => $user) {
                $userAmount = $this->userAmounts[$index];
                if ($userAmount != '') {
                    $transaction = new Transaction;
                    $transaction->user_id = $user->id;
                    $transaction->type = $type;
                    $transaction->name = $this->transaction->name;
                    $transaction->price = $userAmount;
                    $transactions[] = $transaction;
                }
            }
        }

        // Create transactions and update balances of users
        DB::transaction(function () use ($type, $transactions) {
            foreach ($transactions as $transaction) {
                $transaction->save();
                if ($type == Transaction::TYPE_DEPOSIT) {
                    $transaction->user->increment('balance', $transaction->price);
                } else {
                    $transaction->user->decrement('balance', $transaction->price);
                }
            }
        });

        // Send users notifications after the transactions are committed
        if ($this->sendNotification) {
            foreach ($transactions as $transaction) {
                $transaction->user->notifySafely($type == Transaction::TYPE_DEPOSIT ? new NewDeposit($transaction) : new NewTransaction($transaction));
            }
        }

        $this->dispatch('inputClear', 'user')->to(UserChooser::class);
        $this->mount();
    }

    public function render()
    {
        $transactions = Transaction::search(Transaction::select(), $this->query);
        if ($this->type != null) {
            $type = null;
            if ($this->type == 'transaction') {
                $type = Transaction::TYPE_TRANSACTION;
            }
            if ($this->type == 'deposit') {
                $type = Transaction::TYPE_DEPOSIT;
            }
            if ($this->type == 'payment') {
                $type = Transaction::TYPE_PAYMENT;
            }
            $transactions = $transactions->where('type', $type);
        }
        if ($this->user_id != null) {
            $transactions = $transactions->where('user_id', $this->user_id);
        }
        if ($this->product_id != null) {
            $transactions = $transactions->whereHas('products', function ($query) {
                return $query->where('product_id', $this->product_id);
            });
        }

        if ($this->sort_by == null) {
            $transactions = $transactions->orderBy('created_at', 'DESC');
        }
        if ($this->sort_by == 'created_at') {
            $transactions = $transactions->orderBy('created_at');
        }
        if ($this->sort_by == 'name') {
            $transactions = $transactions->orderByRaw('LOWER(name)');
        }
        if ($this->sort_by == 'name_desc') {
            $transactions = $transactions->orderByRaw('LOWER(name) DESC');
        }
        if ($this->sort_by == 'price_desc') {
            $transactions = $transactions->orderBy('price', 'DESC');
        }
        if ($this->sort_by == 'price') {
            $transactions = $transactions->orderBy('price');
        }

        return view('livewire.admin.transactions.crud', [
            'transactions' => $transactions->with('products')
                ->paginate(Setting::get('pagination_rows') * 3)->withQueryString(),
        ])->layout('layouts.app', ['title' => __('admin/transactions.crud.title')]);
    }
}
