<div class="container">
    <h2 class="title">@lang('admin/vouchers.crud.header')</h2>

    <x-search-header :itemName="__('admin/vouchers.crud.vouchers')">
        <div class="buttons">
            <button class="button is-link" wire:click="openCreateVoucher" wire:loading.attr="disabled">@lang('admin/vouchers.crud.create_voucher')</button>
        </div>

        <x-slot name="sorters">
            <option value="">@lang('admin/vouchers.crud.created_at_desc')</option>
            <option value="created_at">@lang('admin/vouchers.crud.created_at_asc')</option>
            <option value="amount_desc">@lang('admin/vouchers.crud.amount_desc')</option>
            <option value="amount">@lang('admin/vouchers.crud.amount_asc')</option>
        </x-slot>

        <x-slot name="filters">
            <livewire:components.user-chooser name="user_filter" :userId="$user_id" includeInactive="true" inline="true" relationship="true" wire:key="admin-vouchers-filter-user-chooser" />

            <livewire:components.product-chooser name="product_filter" :productId="$product_id" includeInactive="true" inline="true" relationship="true" wire:key="admin-vouchers-filter-product-chooser" />
        </x-slot>
    </x-search-header>

    @if ($vouchers->count() > 0)
        {{ $vouchers->links() }}

        <div class="columns is-multiline">
            @foreach ($vouchers as $voucher)
                <livewire:admin.vouchers.item :voucher="$voucher" wire:key="voucher-{{ $voucher->id }}" />
            @endforeach
        </div>

        {{ $vouchers->links() }}
    @else
        <p><i>@lang('admin/vouchers.crud.empty')</i></p>
    @endif

    @if ($isCreating)
        <div class="modal is-active">
            <div class="modal-background" wire:click="$set('isCreating', false)"></div>

            <form wire:submit.prevent="createVoucher" class="modal-card">
                <div class="modal-card-head">
                    <p class="modal-card-title">@lang('admin/vouchers.crud.create_voucher')</p>
                    <button type="button" class="delete" wire:click="$set('isCreating', false)"></button>
                </div>

                <div class="modal-card-body">
                    <livewire:components.user-chooser name="user" :userId="$voucherUserId" :invalid="$this->isInputInvalid('user')" wire:key="admin-vouchers-create-user-chooser" />

                    <div class="field">
                        <label class="label" for="name">@lang('admin/vouchers.crud.name')</label>
                        <div class="control">
                            <input class="input @error('name') is-danger @enderror" type="text" id="name"
                                wire:model="name" required>
                        </div>
                        @error('name') <p class="help is-danger">{{ $message }}</p> @enderror
                    </div>

                    <livewire:components.product-chooser name="product" :productId="$voucherProductId" :invalid="$this->isInputInvalid('product')" wire:key="admin-vouchers-create-product-chooser" />

                    <div class="field">
                        <label class="label" for="amount">@lang('admin/vouchers.crud.amount')</label>
                        <div class="control">
                            <input class="input @error('amount') is-danger @enderror" type="number" min="1" max="1000" id="amount"
                                wire:model="amount" required>
                        </div>
                        @error('amount') <p class="help is-danger">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="modal-card-foot">
                    <button type="submit" class="button is-link" wire:loading.attr="disabled">@lang('admin/vouchers.crud.create_voucher')</button>
                    <button type="button" class="button" wire:click="$set('isCreating', false)" wire:loading.attr="disabled">@lang('admin/vouchers.crud.cancel')</button>
                </div>
            </form>
        </div>
    @endif
</div>
