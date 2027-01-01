@php
    $changePeriod = $leaderboards['change_period'];
    $valueWidth = $changePeriod != null ? '20%' : '40%';
    $live = $leaderboards['live'];
    $totals = $leaderboards['totals'];
    $boards = [
        ['header' => 'best_beer_header', 'column' => 'amount', 'users' => $leaderboards['best_beer'], 'value' => 'amount', 'isMoney' => false],
        ['header' => 'best_soda_header', 'column' => 'amount', 'users' => $leaderboards['best_soda'], 'value' => 'amount', 'isMoney' => false],
        ['header' => 'best_snack_header', 'column' => 'amount', 'users' => $leaderboards['best_snacks'], 'value' => 'amount', 'isMoney' => false],
        ['header' => 'best_spenders_header', 'column' => 'cost', 'users' => $leaderboards['best_spenders'], 'value' => 'spending', 'isMoney' => true],
        ['header' => 'biggest_gamblers_header', 'column' => 'staked', 'users' => $leaderboards['biggest_gamblers'], 'value' => 'spending', 'isMoney' => true],
        ['header' => 'luckiest_header', 'column' => 'won', 'users' => $leaderboards['luckiest'], 'value' => 'spending', 'isMoney' => true],
        ['header' => 'best_balance_header', 'column' => 'balance', 'users' => $leaderboards['best_balance'], 'value' => 'balance', 'isMoney' => true],
        ['header' => 'worst_balance_header', 'column' => 'balance', 'users' => $leaderboards['worst_balance'], 'value' => 'balance', 'isMoney' => true],
    ];
    $ranges = [
        'month_to_date' => 'range_chooser_month_to_date',
        'month' => 'range_chooser_month',
        'half_year' => 'range_chooser_half_year',
        'null' => 'range_chooser_year_to_date',
        'year' => 'range_chooser_year',
        'two_year' => 'range_chooser_two_year',
        'five_year' => 'range_chooser_five_year',
        'ten_year' => 'range_chooser_ten_year',
        'everything' => 'range_chooser_everything',
    ];
    $rangeStartDate = fn ($value) => \App\Helpers\Leaderboards::startDate(
        \App\Helpers\Leaderboards::normalizeRange($value), $leaderboards['oldest_item_date']);
@endphp

<div class="container">
    <div class="columns">
        <div class="column is-two-thirds">
            <h2 class="title is-4">@lang('leaderboards.header')</h2>
        </div>
        <div class="column is-one-third">
            <form wire:submit.prevent="select">
                <div class="field has-addons is-block-mobile">
                    <div class="control" style="width: 100%;">
                        <div class="select is-fullwidth">
                            <select wire:model="range">
                                @foreach ($ranges as $value => $label)
                                    <option value="{{ $value }}">@lang('leaderboards.'.$label) (@lang('leaderboards.range_chooser_from') {{ $rangeStartDate($value) }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="control">
                        <input class="input" type="number" wire:model="amountUsers" placeholder="@lang('leaderboards.amount_users')">
                    </div>
                    <div class="control">
                        <button class="button is-link" type="submit" style="width: 100%;">@lang('leaderboards.select')</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if (!$leaderboards['product_ids_configured'])
        <div class="notification is-danger">
            The admin has not configured all the product IDs, so this page isn't calculated correctly!
        </div>
    @endif

    <div class="columns is-multiline">
        <div class="column is-full-tablet is-half-desktop">
            <div class="box">
                <h2 class="title is-4 has-text-centered">@lang('leaderboards.live_stats')</h2>

                <div class="table-container">
                    <table class="table is-fullwidth">
                        <thead>
                            <tr>
                                <th>@lang('leaderboards.product')</th>
                                <th>@lang('leaderboards.amount')</th>
                                <th>@lang('leaderboards.per_hour')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach (['beer', 'soda', 'snacks'] as $product)
                                <tr>
                                    <td><strong>@lang('leaderboards.'.$product)</strong></td>
                                    <td><x-amount-format :amount="$live[$product]['amount']" /></td>
                                    <td><x-amount-format :amount="$live[$product]['per_hour']" isPerHour /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div style="font-size: 1.25rem;">
                    <p>@lang("leaderboards.total_spend"): <x-money-format :money="$live['total_spend']" /></p>
                    <p>@lang("leaderboards.average_per_hour_spend"): <x-money-format :money="$live['average_per_hour_spend']" isPerHour /></p>
                    <p>@lang("leaderboards.by_different_users"): <x-amount-format :amount="$live['different_users']" /></p>
                </div>
            </div>
        </div>

        <div class="column is-full-tablet is-half-desktop">
            <div class="box">
                <h2 class="title is-4 has-text-centered">@lang('leaderboards.live_best_spenders')</h2>

                @if (count($leaderboards['live_best_spenders']) > 0)
                    <div class="table-container">
                        <table class="table is-fullwidth">
                            <thead>
                                <tr>
                                    <th class="medal-column">#</th>
                                    <th>@lang('leaderboards.name')</th>
                                    <th>@lang('leaderboards.beer')</th>
                                    <th>@lang('leaderboards.soda')</th>
                                    <th>@lang('leaderboards.snacks')</th>
                                    <th style="width: {{ $valueWidth }};">@lang('leaderboards.cost')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($leaderboards['live_best_spenders'] as $index => $user)
                                    <tr>
                                        <td><x-index-medal :index="$index" /></td>
                                        <td style="vertical-align: middle;">
                                            <div class="image is-small is-round is-inline" style="background-image: url(/storage/avatars/{{ $user->avatar ?? App\Models\Setting::get('default_user_avatar') }});"></div>
                                            {{ $user->name }}
                                        </td>
                                        <td><x-amount-format :amount="$user->beer" /></td>
                                        <td><x-amount-format :amount="$user->soda" /></td>
                                        <td><x-amount-format :amount="$user->snacks" /></td>
                                        <td><x-money-format :money="$user->spending" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="has-text-centered"><i>@lang('leaderboards.live_best_spenders_none')</i></p>
                @endif
            </div>
        </div>
    </div>

    <div class="columns is-multiline">
        @foreach (array_filter($boards, fn ($board) => $board['users']->isNotEmpty()) as $board)
            <div class="column is-full-tablet is-half-desktop">
                <div class="box">
                    <h2 class="title is-4 has-text-centered">@lang('leaderboards.'.$board['header'])</h2>

                    <div class="table-container">
                        <table class="table is-fullwidth">
                            <thead>
                                <tr>
                                    <th class="medal-column">#</th>
                                    <th>@lang('leaderboards.name')</th>
                                    <th style="width: {{ $valueWidth }};">@lang('leaderboards.'.$board['column'])</th>
                                    @if ($changePeriod != null)
                                        <th style="width: 20%;">@lang('leaderboards.change_'.$changePeriod)</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($board['users'] as $index => $user)
                                    <tr>
                                        <td><x-index-medal :index="$index" /></td>
                                        <td style="vertical-align: middle;">
                                            <div class="image is-small is-round is-inline" style="background-image: url(/storage/avatars/{{ $user->avatar ?? App\Models\Setting::get('default_user_avatar') }});"></div>
                                            {{ $user->name }}
                                        </td>
                                        <td>
                                            @if ($board['isMoney'])
                                                <x-money-format :money="$user->{$board['value']}" />
                                            @else
                                                <x-amount-format :amount="$user->{$board['value']}" />
                                            @endif
                                        </td>
                                        @if ($changePeriod != null)
                                            <td><x-change-format :change="$user->change" :isMoney="$board['isMoney']" /></td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="box">
        <h2 class="title is-4 has-text-centered">@lang('leaderboards.totals')</h2>

        <div class="table-container">
            <table class="table is-fullwidth">
                <thead>
                    <tr>
                        <th>@lang('leaderboards.product')</th>
                        <th>@lang('leaderboards.total_amount')</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (['beer', 'soda', 'snacks'] as $product)
                        <tr>
                            <td><strong>@lang('leaderboards.'.$product)</strong></td>
                            <td><x-amount-format :amount="$totals[$product]" /></td>
                        </tr>
                    @endforeach
                    <tr>
                        <td><strong>@lang('leaderboards.total_spend')</strong></td>
                        <td><x-money-format :money="$totals['spend']" /></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
