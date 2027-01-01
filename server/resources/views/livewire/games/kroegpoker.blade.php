<div class="arcade kroegpoker">
    @foreach (['games', 'wheel', 'poker'] as $style)
        <link rel="stylesheet" href="/css/{{ $style }}.css?v={{ filemtime(public_path('css/'.$style.'.css')) }}">
    @endforeach
    <div class="stage poker-stage" wire:ignore.self data-poker="idle" data-ranks="{{ json_encode($ranks) }}"
        data-texts="{{ json_encode(collect(['win', 'lose', 'tie', 'swap', 'stand', 'lines'])->mapWithKeys(fn ($key) => [$key => __('poker.'.$key)])) }}">
        <div class="poker-room" wire:ignore>
            <div class="game-hud">
                <a href="{{ route('games.index') }}" class="tool" aria-label="@lang('games.title')">
                    <svg viewBox="0 0 24 24"><path d="M10 3 1 12l9 9 2-2-5.5-5.5H22v-3H6.5L12 5z"/></svg>
                </a>
                <button type="button" class="tool" id="sound" aria-label="@lang('games.sound')" aria-pressed="false">
                    <svg viewBox="0 0 24 24">
                        <path d="M1 8h5l6-5v18l-6-5H1z"/>
                        <path class="off" d="m15 10 2-2 2.5 2.5L22 8l2 2-2.5 2.5L24 15l-2 2-2.5-2.5L17 17l-2-2 2.5-2.5z"/>
                        <path class="on" d="M14 8q5 4 0 8l1.5 2q7-6 0-12zm3-4q9 8 0 16l2 2q11-10 0-20z"/>
                    </svg>
                </button>
            </div>

            <div class="poker-scene">
                <canvas aria-hidden="true"></canvas>
                <p class="dealer-bubble"></p>
                @foreach (['dealer', 'player'] as $side)
                    <div class="poker-row is-{{ $side }}">
                        @for ($i = 0; $i < 5; $i++)
                            @if ($side === 'player')
                                <button type="button" class="poker-card is-down is-gone" data-index="{{ $i }}" disabled>
                                    <span class="card-tag">@lang('poker.swap')</span>
                                </button>
                            @else
                                <div class="poker-card is-down is-gone"></div>
                            @endif
                        @endfor
                    </div>
                    <p class="poker-label is-{{ $side }}"><b>@lang($side === 'player' ? 'poker.you' : 'poker.dealer')</b> <span></span></p>
                @endforeach
                <div class="poker-controls">
                    <p class="poker-hint">@lang('poker.hint')</p>
                    <button type="button" class="arcade-button" id="poker-draw" disabled>@lang('poker.stand')</button>
                </div>
            </div>
            <div class="poker-call" role="status"></div>
        </div>

        <section class="poker-panel" data-hand="{{ json_encode($hand) }}">
            <h1 class="arcade-title">@lang('poker.title')</h1>
            @if (! $game->free_only && count($prizes))
                <p class="wheel-caption">@lang('poker.paytable')</p>
                <ul class="poker-paytable">
                    @foreach ($prizes as $prize)
                        <li data-hand="{{ $prize['hand'] }}" wire:key="prize-{{ $prize['hand'] }}">
                            <span>{{ $prize['name'] }}</span>
                            @if ($prize['image'])
                                <img src="{{ $prize['image'] }}" alt="">
                            @endif
                            <strong>{{ $prize['amount'] }} × {{ $prize['product'] }}</strong>
                        </li>
                    @endforeach
                </ul>
            @endif
            <p class="poker-rules">@lang('poker.rules')</p>
            <div class="poker-ranks">
                <span>@lang('poker.ranks')</span>
                @foreach ($ranks as $rank)
                    <b>{{ $rank }}</b>
                @endforeach
            </div>
            @if ($unavailable)
                <p class="wheel-note">{{ $unavailable }}</p>
            @endif
            <div class="wheel-actions">
                @if (! $unavailable || $canResume)
                    <button type="button" class="arcade-button" wire:click="openPurchase" wire:loading.attr="disabled">
                        @if ($unavailable)
                            @lang('poker.resume')
                        @else
                            <span>@lang('poker.deal')</span> <span class="arcade-price"><x-money-format :money="$game->price_cents / 100" /></span>
                        @endif
                    </button>
                @endif
                <button type="button" class="arcade-button {{ $unavailable ? '' : 'wheel-practice' }}" wire:click="practice" wire:loading.attr="disabled">@lang('poker.practice')</button>
            </div>
            @if (! $isKiosk && ! $game->free_only)
                <p class="poker-balance">@lang('wheel.balance') · <b id="poker-balance"><x-money-format :money="$balance" /></b></p>
            @endif
            <div wire:ignore aria-live="polite">
                <img id="poker-award" alt="" hidden>
                <p id="poker-message"></p>
                <p class="wheel-note" id="poker-redeem" hidden>@lang('wheel.redeem')</p>
            </div>
        </section>
    </div>

    @if ($quote)
        <x-game-purchase :item="__('poker.payment')"
            :price="$resuming ? 0 : $quote['price'] / 100" :balance="$resuming ? null : $balance"
            :reason="$resuming ? null : $reason" :isKiosk="$isKiosk" :resume="$resuming ? __('poker.resume') : null">
            @if (! $resuming && count($prizes))
                <p class="wheel-caption">@lang('poker.paytable')</p>
                <ul class="wheel-prizes">
                    @foreach ($prizes as $prize)
                        <li>
                            @if ($prize['image'])
                                <span class="prize-tile"><img src="{{ $prize['image'] }}" alt=""></span>
                            @endif
                            <span class="wheel-prize">{{ $prize['amount'] }} × {{ $prize['product'] }}</span>
                            <strong>{{ $prize['name'] }}</strong>
                        </li>
                    @endforeach
                </ul>
            @endif
            <p class="wheel-note mt-3 mb-0">@lang($resuming ? 'poker.resume_note' : 'poker.notice')</p>
        </x-game-purchase>
    @endif
    @once
        <script src="/js/games/confetti.js?v={{ filemtime(public_path('js/games/confetti.js')) }}"></script>
        <script src="/js/three.min.js?v={{ config('app.version') }}"></script>
        <script src="/js/games/poker-table.js?v={{ filemtime(public_path('js/games/poker-table.js')) }}"></script>
        <script src="/js/games/kroegpoker.js?v={{ filemtime(public_path('js/games/kroegpoker.js')) }}"></script>
    @endonce
</div>
