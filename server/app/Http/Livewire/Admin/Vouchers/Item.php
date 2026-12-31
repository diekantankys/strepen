<?php

namespace App\Http\Livewire\Admin\Vouchers;

use App\Models\Voucher;
use Livewire\Component;

class Item extends Component
{
    public Voucher $voucher;

    public $isDeleting = false;

    public function deleteVoucher()
    {
        $this->isDeleting = false;

        // There is nothing left to revoke when the voucher is used up
        if ($this->voucher->remaining == 0) {
            return;
        }

        $this->voucher->delete();
        $this->dispatch('refresh')->to(Crud::class);
    }

    public function render()
    {
        return view('livewire.admin.vouchers.item', [
            'transactions' => $this->voucher->transactions()->orderBy('transactions.created_at', 'DESC')->get(),
        ]);
    }
}
