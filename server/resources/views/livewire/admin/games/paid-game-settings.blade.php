<div class="container">
    <link rel="stylesheet" href="/css/wheel.css?v={{ filemtime(public_path('css/wheel.css')) }}">
    <div class="level">
        <h1 class="title mb-0">{{ $text('title') }} <span class="tag {{ $game->enabled ? 'is-success' : '' }}">{{ $text($game->enabled ? ($game->free_only ? 'enabled_free' : 'enabled') : 'disabled') }}</span></h1>
        <a href="{{ route('admin.games.index') }}">@lang('admin/games.index.title')</a>
    </div>

    <div class="columns">
        <div class="column">
            <form wire:submit="save" class="box">
                <div class="field">
                    <label class="checkbox"><input type="checkbox" wire:model="enabled"> {{ $text('activate') }}</label>
                </div>
                <div class="field mb-5">
                    <label class="checkbox"><input type="checkbox" wire:model.live="freeOnly"> {{ $text('free_only') }}</label>
                    <p class="help">{{ $text('free_only_help') }}</p>
                </div>
                <div class="field mb-5">
                    <label class="label">{{ $text('prizes') }}</label>
                    @foreach ($prizes as $index => $prize)
                        <div class="columns is-mobile is-multiline is-variable is-1 mb-0" wire:key="prize-{{ $index }}">
                            <div class="column is-12-mobile">
                                <div class="select is-fullwidth @error('prizes.'.$index.'.product') is-danger @enderror">
                                    <select aria-label="{{ $text('product') }}" wire:model.live="prizes.{{ $index }}.product">
                                        <option value="">{{ $text($fixedPrizes ? 'no_prize' : 'choose') }}</option>
                                        @foreach ($products as $item)
                                            <option value="{{ $item->id }}">{{ $item->name }} · {{ $money($item->price) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            @php($product = $products->firstWhere('id', $prize['product']))
                            @if (! $fixedPrizes || $product?->image)
                                <div class="column is-narrow">
                                    <span class="prize-tile" @unless ($fixedPrizes) style="background: {{ $colors[$index % count($colors)] }}" @endunless>
                                        @if ($product)
                                            <img src="/storage/products/{{ $product->image ?? App\Models\Setting::get('default_product_image') }}" alt="">
                                        @endif
                                    </span>
                                </div>
                            @endif
                            <div class="column is-narrow">
                                <input class="input @error('prizes.'.$index.'.amount') is-danger @enderror" type="number" style="width: 5rem;" aria-label="{{ $text('quantity') }}" title="{{ $text('quantity') }}"
                                    wire:model.live.debounce.300ms="prizes.{{ $index }}.amount" min="1" max="1000" required>
                            </div>
                            <div class="column is-narrow" @if ($fixedPrizes) style="order: -1;" @endif>
                                @if ($fixedPrizes)
                                    <span class="tag is-medium" style="min-width: 9rem;">{{ $odds((int) $prize['segments']) }}</span>
                                @elseif ($maxSegments < 100)
                                    <div class="select @error('prizes.'.$index.'.segments') is-danger @enderror">
                                        <select aria-label="{{ $text('odds') }}" title="{{ $text('odds') }}" wire:model.live="prizes.{{ $index }}.segments">
                                            @foreach ($oddsOptions((int) $prize['segments']) as $n)
                                                <option value="{{ $n }}">{{ $odds($n) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @else
                                    <div class="control has-icons-right">
                                        <input class="input @error('prizes.'.$index.'.segments') is-danger @enderror" type="number" style="width: 5.5rem;" aria-label="{{ $text('odds') }}" title="{{ $text('odds') }}"
                                            wire:model.live.debounce.300ms="prizes.{{ $index }}.segments" min="1" max="100" required>
                                        <span class="icon is-right">%</span>
                                    </div>
                                @endif
                            </div>
                            @unless ($fixedPrizes)
                                <div class="column is-narrow is-flex is-align-items-center">
                                    <button type="button" class="delete" aria-label="{{ $text('remove_prize') }}" title="{{ $text('remove_prize') }}" wire:click="removePrize({{ $index }})"></button>
                                </div>
                            @endunless
                        </div>
                        @foreach (['product', 'amount', 'segments'] as $field)
                            @error('prizes.'.$index.'.'.$field) <p class="help is-danger mb-3">{{ $message }}</p> @enderror
                        @endforeach
                    @endforeach
                    @error('prizes') <p class="help is-danger">{{ $message }}</p> @enderror
                    <div class="is-flex is-align-items-center is-justify-content-space-between is-flex-wrap-wrap mt-3" style="gap: .5rem;">
                        @if ($fixedPrizes)
                            <p class="help">{{ $text('fixed_help') }}</p>
                        @else
                            <button type="button" class="button is-small" wire:click="addPrize" @disabled(! $canAddPrize)>{{ $text('add_prize') }}</button>
                        @endif
                        @if ($maxSegments == 100)
                            <button type="button" class="button is-small" wire:click="shareEvenly" @disabled(count($prizes) == 0)>{{ $text('share_evenly') }}</button>
                        @endif
                        @if ($totalOdds !== null)
                            <span>{{ $text('total_odds') }} · <b @class(['has-text-danger' => $maxSegments == 100 && $segments != 100])>{{ $totalOdds }}</b> @if ($maxSegments < 100)({{ $text('segments', ['wins' => $segments]) }})@endif</span>
                        @endif
                    </div>
                    @if ($products->isEmpty())
                        <p class="help">{{ $text('no_products') }} <a href="{{ route('admin.products.crud') }}">{{ $text('products') }}</a></p>
                    @endif
                </div>
                @unless ($freeOnly)
                    @unless ($fixedPrizes)
                        <div class="notification mb-5">
                            <p class="has-text-weight-bold">{{ $text('balance_title') }}</p>
                            <p class="help mb-3">{{ $text('balance_help') }}</p>
                            <label class="label is-small" for="payout">{{ $text('payout') }}</label>
                            <div class="field has-addons mb-0">
                                <div class="control has-icons-right">
                                    <input class="input @error('payout') is-danger @enderror" type="number" id="payout" style="width: 6rem;" min="10" max="100"
                                        wire:model.live.debounce.300ms="payout">
                                    <span class="icon is-right">%</span>
                                </div>
                                <div class="control">
                                    <button type="button" class="button is-link" wire:click="balance" wire:loading.attr="disabled">{{ $text('balance_chances') }}</button>
                                </div>
                            </div>
                            @error('payout') <p class="help is-danger">{{ $message }}</p> @enderror
                            @if ($costs->isNotEmpty() && is_numeric($price) && $price > 0)
                                @php($share = round($average / $price))
                                <p class="mt-3">{{ $text('average_payout') }} · <b>{{ $money($average / 100) }}</b> (<b @class(['has-text-danger' => $share > 100])>{{ $share }}%</b>)</p>
                                @if ($share > 100)
                                    <p class="has-text-danger">{{ $text('pot_loses') }}</p>
                                @endif
                            @endif
                            @if ($suggestedPrice)
                                <div class="is-flex is-align-items-center is-flex-wrap-wrap mt-2" style="gap: .5rem;">
                                    <span>{{ $text('suggested_price', ['percent' => (int) $payout]) }} · <b>{{ $money($suggestedPrice / 100) }}</b></span>
                                    @if (! is_numeric($price) || (int) round($price * 100) != $suggestedPrice)
                                        <button type="button" class="button is-small" wire:click="useSuggestedPrice">{{ $text('use_price') }}</button>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endunless
                    @foreach (['price' => 'price', 'maxDeficit' => 'deficit'] as $field => $label)
                        <div class="field">
                            <label class="label" for="{{ $field }}">{{ $text($label) }} ({{ App\Models\Setting::get('currency_symbol') }})</label>
                            <input class="input" type="number" id="{{ $field }}" step="0.01" min="{{ $field === 'price' ? '0.01' : '0' }}"
                                wire:model.live.debounce.300ms="{{ $field }}" required>
                            @error($field) <p class="help is-danger">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                    <p class="help mb-4">{{ $text('limit_help') }}</p>
                @endunless
                <button class="button is-link" wire:loading.attr="disabled">{{ $text('save') }}</button>
                @if (session('game-saved'))
                    <span class="has-text-success ml-2" role="status">{{ session('game-saved') }}</span>
                @endif
            </form>
        </div>
        <div class="column">
            <div class="box not-fullheight" wire:poll.15s.visible>
                <p class="heading">{{ $text('pot') }}</p>
                <p class="title is-2 mb-2"><x-money-format :money="$totals['pot'] / 100" /></p>
                <p class="mb-4">{{ $text('rounds', $totals) }}</p>
                <div class="table-container">
                    <table class="table is-fullwidth">
                        @foreach ($fixedPrizes ? ['revenue', 'costs', 'reserved'] : ['revenue', 'costs'] as $metric)
                            <tr>
                                <td>{{ $text($metric) }}</td>
                                <td class="has-text-right"><x-money-format :money="$totals[$metric] / 100" /></td>
                            </tr>
                        @endforeach
                    </table>
                </div>
                <p>{{ $text('accounting') }}</p>
                @if (! $freeOnly && $costs->isNotEmpty() && is_numeric($price) && is_numeric($maxDeficit))
                    @php($cost = $costs->max('cost'))
                    @php($after = $totals['available'] + round($price * 100) - $cost)
                    <hr>
                    <div class="table-container">
                        <table class="table is-fullwidth">
                            <tr>
                                <th>{{ $text('prizes') }}</th>
                                <th class="has-text-right">{{ $text('odds') }}</th>
                                <th class="has-text-right">{{ $text('value') }}</th>
                                @unless ($fixedPrizes)
                                    <th class="has-text-right">{{ $text('average') }}</th>
                                @endunless
                            </tr>
                            @foreach ($costs as $prize)
                                <tr>
                                    <td>{{ $prize['name'] }}</td>
                                    <td class="has-text-right">{{ $prize['odds'] }}</td>
                                    <td class="has-text-right"><x-money-format :money="$prize['cost'] / 100" /></td>
                                    @unless ($fixedPrizes)
                                        <td class="has-text-right"><x-money-format :money="$prize['average'] / 100" /></td>
                                    @endunless
                                </tr>
                            @endforeach
                        </table>
                    </div>
                    <p>{{ $text('after_win') }} · <x-money-format :money="$after / 100" /></p>
                    @if ($after < -round($maxDeficit * 100))
                        <p class="notification is-warning is-light mt-3">
                            {{ $text('blocked') }}
                            {{ $text('required_deficit') }} <x-money-format :money="-$after / 100" />
                        </p>
                    @endif
                @endif
            </div>
        </div>
    </div>

    <div class="box">
        <h2 class="title is-4">{{ $text('transactions') }}</h2>
        @if ($rounds->isNotEmpty())
            <div class="table-container">
                <div class="table-container">
                    <table class="table is-fullwidth">
                        <thead>
                            <tr>
                                <th>{{ $text('date') }}</th>
                                <th>{{ $text('player') }}</th>
                                <th>{{ $text('result') }}</th>
                                <th class="has-text-right">{{ $text('paid') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rounds as $round)
                                <tr wire:key="round-{{ $round->id }}">
                                    <td><a href="{{ route('admin.transactions.crud', ['query' => $round->created_at->format('Y-m-d H:i:s'), 'user_id' => $round->user_id]) }}" wire:navigate>{{ $round->created_at->format('Y-m-d H:i') }}</a></td>
                                    <td>{{ $round->user->name }}</td>
                                    <td>
                                        @if ($awards->has($round->purchase_id))
                                            <span class="has-text-success">{{ $awards[$round->purchase_id]->name }}</span>
                                        @elseif ($round->game_state !== null)
                                            <span class="has-text-grey">{{ $text('open') }}</span>
                                        @else
                                            <span class="has-text-grey">{{ $text('no_prize') }}</span>
                                        @endif
                                    </td>
                                    <td class="has-text-right"><x-money-format :money="$round->price" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            {{ $rounds->links() }}
        @else
            <p><i>{{ $text('no_transactions') }}</i></p>
        @endif
    </div>
</div>
