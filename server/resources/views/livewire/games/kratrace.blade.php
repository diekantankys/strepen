<div class="arcade kratrace">
    @foreach (['games', 'wheel', 'race'] as $style)
        <link rel="stylesheet" href="/css/{{ $style }}.css?v={{ filemtime(public_path('css/'.$style.'.css')) }}">
    @endforeach
    <div class="stage race-stage" wire:ignore.self data-race="idle"
        data-texts="{{ json_encode(collect(['you', 'go', 'you_lead', 'leads', 'close', 'last', 'wins', 'practice_win', 'practice_loss', 'your_racer'])->mapWithKeys(fn ($key) => [$key => __('race.'.$key)])->merge(['practice_result' => __('wheel.practice_result'), 'you_win' => __('wheel.you_win'), 'you_lose' => __('wheel.you_lose')])) }}">
        <div wire:ignore>
            <canvas aria-hidden="true"></canvas>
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
            <div class="race-call" role="status"></div>
        </div>
        <section class="race-panel" data-racers="{{ json_encode($racers) }}">
            <h1 class="arcade-title">@lang('race.title')</h1>
            <fieldset class="race-cards">
                <legend class="wheel-caption">@lang('race.choose')</legend>
                @foreach ($racers as $index => $racer)
                    <label @class(['race-card', 'is-locked' => ! $game->free_only && ! $racer['open']]) style="--color: {{ $racer['color'] }}" wire:key="racer-{{ $index }}">
                        <input type="radio" name="racer" value="{{ $index }}" @checked($index === 0)>
                        <img src="{{ $racer['image'] }}" alt="">
                        <span>{{ $racer['amount'] }} × {{ $racer['name'] }}</span>
                        <strong>{{ $racer['chance'] }}%</strong>
                        @if (! $game->free_only && ! $racer['open'])
                            <small>@lang('race.locked')</small>
                        @endif
                    </label>
                @endforeach
            </fieldset>
            @if ($unavailable)
                <p class="wheel-note">{{ $unavailable }}</p>
            @endif
            <div class="wheel-actions">
                @unless ($unavailable)
                    <button type="button" class="arcade-button race-pay" wire:loading.attr="disabled"
                        x-on:click="$wire.openPurchase(Number(document.querySelector('[name=racer]:checked').value))">
                        <span>@lang('race.start') <x-money-format :money="$game->price_cents / 100" /></span>
                    </button>
                @endunless
                @if (count($racers) > 1)
                    <button type="button" class="arcade-button {{ $unavailable ? '' : 'wheel-practice' }}" id="practice" wire:loading.attr="disabled">@lang('race.practice')</button>
                @endif
            </div>
            @if (! $isKiosk && ! $game->free_only)
                <p class="race-balance">@lang('wheel.balance') · <b id="race-balance"><x-money-format :money="$balance" /></b></p>
            @endif
            <div wire:ignore aria-live="polite">
                <p id="race-message"></p>
                <p class="wheel-note" id="race-hint" hidden>@lang('wheel.redeem')</p>
            </div>
        </section>
    </div>

    <x-game-winner />

    @if ($quote)
        @php($pick = $quote['prizes'][$quote['pick']])
        <x-game-purchase :item="__('race.payment', ['racer' => $pick['productName']])" :price="$quote['price'] / 100" :balance="$balance" :reason="$reason" :isKiosk="$isKiosk">
            <p class="wheel-caption">@lang('race.your_racer')</p>
            <ul class="wheel-prizes">
                <li>
                    <span class="prize-tile" style="background: {{ $colors[$quote['pick']] }}"><img src="{{ $pick['image'] }}" alt=""></span>
                    <span class="wheel-prize">{{ $pick['amount'] }} × {{ $pick['productName'] }}</span>
                    <strong>{{ $racers[$quote['pick']]['chance'] ?? '?' }}%</strong>
                </li>
            </ul>
            <p class="wheel-note mt-3 mb-0">@lang('race.notice')</p>
        </x-game-purchase>
    @endif
    @once
        <script src="/js/games/confetti.js?v={{ filemtime(public_path('js/games/confetti.js')) }}"></script>
        <script src="/js/games/kratrace.js?v={{ filemtime(public_path('js/games/kratrace.js')) }}"></script>
    @endonce
</div>
