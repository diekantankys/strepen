<?php

namespace App\View\Components;

use Illuminate\View\Component;

class TransactionTypeChooser extends Component
{
    public function __construct(public bool $vouchers = true) {}

    public function render()
    {
        return view('components.transaction-type-chooser');
    }
}
