@props(['item', 'price', 'balance' => null, 'reason' => null, 'isKiosk' => false, 'resume' => null])
@php($blocked = $errors->has('purchase') || $reason !== null || ($balance !== null && ! App\Services\GameCheckout::canAfford($balance, $price)))
<div class="modal results purchase is-active" role="dialog" aria-modal="true" aria-labelledby="purchase-title">
    <div class="modal-background" wire:click="cancelPurchase"></div>
    <div class="modal-card">
        <header class="modal-card-head">
            <p class="modal-card-title" id="purchase-title">@lang('wheel.confirm')</p>
            <button type="button" class="delete" aria-label="@lang('wheel.cancel')" wire:click="cancelPurchase"></button>
        </header>
        <section class="modal-card-body">
            @if ($isKiosk)
                <livewire:components.user-chooser name="purchase_user" sortBy="last_transaction" wire:key="game-purchase-user-chooser" />
            @endif

            {{ $slot }}

            <dl class="purchase-costs">
                <div class="purchase-price">
                    <dt>{{ $item }}</dt>
                    <dd><x-money-format :money="$price" /></dd>
                </div>
                @if ($balance !== null)
                    <div>
                        <dt>@lang($isKiosk ? 'wheel.balance_kiosk' : 'wheel.balance')</dt>
                        <dd><x-money-format :money="$balance" /></dd>
                    </div>
                    <div>
                        <dt>@lang('wheel.after')</dt>
                        <dd><x-money-format :money="$balance - $price" /></dd>
                    </div>
                @endif
            </dl>

            @if ($blocked)
                <p class="purchase-error" role="alert">{{ $errors->first('purchase') ?: $reason ?? __('wheel.insufficient') }}</p>
            @endif
        </section>
        <footer class="modal-card-foot">
            <a href="#" role="button" wire:click.prevent="cancelPurchase" data-modal-cancel-action>@lang('wheel.cancel')</a>
            <button type="button" class="arcade-button" wire:click="{{ $resume ? 'confirmPurchase(true)' : 'confirmPurchase' }}" wire:loading.attr="disabled" @disabled($blocked)>
                @if ($resume)
                    {{ $resume }}
                @else
                    <span>@lang('wheel.pay') <x-money-format :money="$price" /></span>
                @endif
            </button>
        </footer>
    </div>
</div>
