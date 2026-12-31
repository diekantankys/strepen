<?php

namespace App\Http\Livewire\Admin\Vouchers;

use App\Http\Livewire\Components\ProductChooser;
use App\Http\Livewire\Components\UserChooser;
use App\Http\Livewire\Concerns\ManagesChooserValidation;
use App\Http\Livewire\PaginationComponent;
use App\Models\Setting;
use App\Models\Voucher;

class Crud extends PaginationComponent
{
    use ManagesChooserValidation;

    public $user_id;

    public $userIdTemp;

    public $product_id;

    public $productIdTemp;

    public $voucherUserId;

    public $voucherProductId;

    public $name = '';

    public $amount = 1;

    public $isCreating = false;

    public $rules = [
        'voucherUserId' => 'required|integer|exists:users,id',
        'voucherProductId' => 'required|integer|exists:products,id',
        'name' => 'required|min:2|max:48',
        'amount' => 'required|integer|min:1|max:1000',
    ];

    public $queryString = [
        'sort_by' => ['except' => ''],
        'query' => ['except' => ''],
        'user_id',
        'product_id',
    ];

    public $listeners = ['refresh' => '$refresh', 'inputValue'];

    public function mount()
    {
        if (! in_array($this->sort_by, ['created_at', 'amount_desc', 'amount'])) {
            $this->sort_by = null;
        }
        $this->userIdTemp = $this->user_id;
        $this->productIdTemp = $this->product_id;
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
            $this->voucherUserId = $value;
        }

        if ($name == 'product') {
            $this->setInputInvalid('product', false);
            $this->voucherProductId = $value;
        }
    }

    public function search()
    {
        $this->user_id = $this->userIdTemp;
        $this->product_id = $this->productIdTemp;
        $this->resetPage();
    }

    public function openCreateVoucher()
    {
        $this->name = __('admin/vouchers.crud.name_default').' '.date('Y-m-d H:i:s');
        $this->isCreating = true;
    }

    public function createVoucher()
    {
        // Validate input
        $this->requireInput('user', $this->voucherUserId);
        $this->requireInput('product', $this->voucherProductId);
        $this->dispatch('inputValidate', 'user')->to(UserChooser::class);
        $this->dispatch('inputValidate', 'product')->to(ProductChooser::class);
        $this->validate();

        // Create voucher
        Voucher::create([
            'user_id' => $this->voucherUserId,
            'product_id' => $this->voucherProductId,
            'name' => $this->name,
            'amount' => $this->amount,
        ]);

        $this->reset('voucherUserId', 'voucherProductId', 'name', 'amount', 'isCreating');
    }

    public function render()
    {
        $vouchers = Voucher::search(Voucher::withUsed(), $this->query);
        if ($this->user_id != null) {
            $vouchers = $vouchers->where('user_id', $this->user_id);
        }
        if ($this->product_id != null) {
            $vouchers = $vouchers->where('product_id', $this->product_id);
        }

        if ($this->sort_by == null) {
            $vouchers = $vouchers->orderBy('created_at', 'DESC')->orderBy('id', 'DESC');
        }
        if ($this->sort_by == 'created_at') {
            $vouchers = $vouchers->orderBy('created_at')->orderBy('id');
        }
        if ($this->sort_by == 'amount_desc') {
            $vouchers = $vouchers->orderBy('amount', 'DESC');
        }
        if ($this->sort_by == 'amount') {
            $vouchers = $vouchers->orderBy('amount');
        }

        return view('livewire.admin.vouchers.crud', [
            'vouchers' => $vouchers->with(['user', 'product'])
                ->paginate(Setting::get('pagination_rows') * 3)->withQueryString(),
        ])->layout('layouts.app', ['title' => __('admin/vouchers.crud.title')]);
    }
}
