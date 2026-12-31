<div class="column is-one-third">
    <div class="card">
        <div class="card-content content">
            <h4>{{ $voucher->name ?? __('admin/vouchers.item.name_default') }}</h4>
            <p><i>{{ __('admin/vouchers.item.voucher_for', ['user.name' => $voucher->user->name, 'voucher.created_at' => $voucher->created_at->format('Y-m-d H:i')]) }}</i></p>
            @if ($voucher->award !== null)
                <p><span class="tag is-warning">@lang('admin/vouchers.item.won')</span></p>
            @endif

            <div class="media" style="align-items: center;">
                <div class="media-left">
                    <div class="image is-large is-rounded" style="background-image: url(/storage/products/{{ $voucher->product->image ?? App\Models\Setting::get('default_product_image') }});"></div>
                </div>
                <div class="media-content">
                    <p class="mb-0"><b>{{ $voucher->product->name }}</b></p>
                    <p class="has-text-grey"><x-amount-format :amount="$voucher->amount" :isBold="false" /></p>
                </div>
                <div class="media-right">
                    <span @class(['tag', 'is-success' => $voucher->remaining > 0])>
                        @if ($voucher->remaining > 0)
                            @lang('admin/vouchers.item.remaining', ['amount' => $voucher->remaining])
                        @else
                            @lang('admin/vouchers.item.used_up')
                        @endif
                    </span>
                </div>
            </div>

            <p class="mb-2"><b>@lang('admin/vouchers.item.used_at')</b></p>
            @forelse ($transactions as $transaction)
                <div class="media" style="align-items: center;" wire:key="transaction-{{ $transaction->id }}">
                    <div class="media-content">
                        <p class="mb-0"><a href="{{ route('admin.transactions.crud', ['query' => $transaction->name, 'user_id' => $transaction->user_id]) }}" wire:navigate>{{ $transaction->name }}</a></p>
                        <p class="has-text-grey">{{ $transaction->created_at->format('Y-m-d H:i') }}</p>
                    </div>
                    <div class="media-right">
                        <p><x-amount-format :amount="$transaction->pivot->amount" /></p>
                    </div>
                </div>
            @empty
                <p><i>@lang('admin/vouchers.item.unused')</i></p>
            @endforelse
        </div>

        @if ($voucher->remaining > 0)
            <div class="card-footer">
                <a class="card-footer-item has-text-danger" wire:click.prevent="$set('isDeleting', true)">@lang('admin/vouchers.item.delete')</a>
            </div>
        @endif
    </div>

    @if ($isDeleting)
        <div class="modal is-active">
            <div class="modal-background" wire:click="$set('isDeleting', false)"></div>

            <div class="modal-card">
                <div class="modal-card-head">
                    <p class="modal-card-title">@lang('admin/vouchers.item.delete_voucher')</p>
                    <button type="button" class="delete" wire:click="$set('isDeleting', false)"></button>
                </div>

                <div class="modal-card-body">
                    <p>@lang('admin/vouchers.item.delete_description')</p>
                </div>

                <div class="modal-card-foot">
                    <button class="button is-danger" wire:click="deleteVoucher()" wire:loading.attr="disabled">@lang('admin/vouchers.item.delete_voucher')</button>
                    <button class="button" wire:click="$set('isDeleting', false)" wire:loading.attr="disabled">@lang('admin/vouchers.item.cancel')</button>
                </div>
            </div>
        </div>
    @endif
</div>
