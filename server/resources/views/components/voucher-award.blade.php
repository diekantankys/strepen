@props(['transaction'])
@php($voucher = $transaction->awardedVoucher)
<div class="is-flex is-align-items-center is-justify-content-space-between">
    <span class="tag is-warning">{{ $transaction->game->name }} · #{{ $voucher->id }}</span>
    <x-money-format :money="$transaction->price" />
</div>
<p class="mt-2">@lang('wheel.cost') · <x-money-format :money="$transaction->prize_cost_cents / 100" /></p>
<p class="mt-2">
    @if ($voucher->trashed())
        @lang('wheel.revoked')
    @elseif ($voucher->remaining)
        @lang('wheel.redeem')
    @else
        @lang('wheel.used')
    @endif
</p>
