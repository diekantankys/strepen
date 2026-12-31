<div class="arcade wheel-page">
    <link rel="stylesheet" href="/css/games.css?v={{ filemtime(public_path('css/games.css')) }}">
    <link rel="stylesheet" href="/css/wheel.css?v={{ filemtime(public_path('css/wheel.css')) }}">
    <div class="wheel-layout" wire:ignore.self data-spinning="@lang('wheel.spinning')" data-practice="@lang('wheel.practice_result')"
        data-win="@lang('wheel.demo_win')" data-loss="@lang('wheel.demo_loss')"
        data-you-win="@lang('wheel.you_win')" data-you-lose="@lang('wheel.you_lose')" data-no-prize="@lang('wheel.no_prize')">
        <a class="tool wheel-back" href="{{ route('games.index') }}" aria-label="@lang('games.title')">
            <svg viewBox="0 0 24 24"><path d="M10 3 1 12l9 9 2-2-5.5-5.5H22v-3H6.5L12 5z"/></svg>
        </a>
        <div class="wheel-machine" wire:key="wheel-{{ md5(json_encode([$winners, $prizes->map(fn ($prize) => [$prize->product->name, $prize->amount, $prize->image()])])) }}" wire:ignore
            data-winners="{{ json_encode((object) array_map(fn ($index) => __('wheel.ticket', ['count' => $prizes[$index]->amount, 'product' => $prizes[$index]->product->name]), $winners)) }}">
            <svg class="wheel-svg" viewBox="0 0 480 480" aria-hidden="true">
                <defs>
                    <linearGradient id="brass" x2="0" y2="1">
                        <stop stop-color="#fff5a2"/><stop offset=".48" stop-color="#ffb331"/><stop offset="1" stop-color="#c85826"/>
                    </linearGradient>
                    <clipPath id="prize-photo"><circle r="35"/></clipPath>
                </defs>
                <circle cx="240" cy="248" r="220" fill="#130f23"/>
                <circle cx="240" cy="240" r="219" fill="url(#brass)" stroke="#180f27" stroke-width="7"/>
                <circle cx="240" cy="240" r="208" fill="#b64548" stroke="#762638" stroke-width="3"/>
                @for ($i = 0; $i < 32; $i++)
                    <g transform="rotate({{ $i * 11.25 }} 240 240)">
                        <circle cx="240" cy="41" r="7" fill="#773040"/>
                        <circle class="wheel-lamp" style="--i: {{ $i }}" cx="240" cy="40" r="5.6" fill="#fff9bd"/>
                    </g>
                @endfor
                <circle cx="240" cy="240" r="191" fill="#ffca49" stroke="#5b2536" stroke-width="3"/>
                <g id="wheel-disc">
                    @for ($i = 0; $i < 8; $i++)
                        @php($winner = isset($winners[$i]))
                        <g transform="translate(240 240) rotate({{ $i * 45 }})" @if ($winner) data-prize="{{ $winners[$i] }}" data-color="{{ $colors[$winners[$i]] }}" data-title="{{ __('wheel.win', ['count' => $prizes[$winners[$i]]->amount, 'product' => $prizes[$winners[$i]]->product->name]) }}" @endif>
                            <path color="{{ $winner ? $colors[$winners[$i]] : ($i % 2 ? '#744298' : '#45275f') }}"
                                d="M0 0L-70.41-169.99A184 184 0 0 1 70.41-169.99Z" stroke="#281732" stroke-width="4"/>
                            <path color="#ffffff24" d="M-69-168A182 182 0 0 1 69-168L65-157A170 170 0 0 0-65-157Z"/>
                            @if ($winner)
                                <g transform="translate(0 -127)">
                                    <g class="prize-photo">
                                        <circle r="37" fill="#fff4d6" stroke="#281732" stroke-width="4"/>
                                        <image href="{{ $prizes[$winners[$i]]->image() }}" x="-35" y="-35" width="70" height="70" preserveAspectRatio="xMidYMid slice" clip-path="url(#prize-photo)"/>
                                    </g>
                                </g>
                            @else
                                <path transform="rotate({{ -$i * 45 }} 0 -127)" color="#c79bda" d="M-19-136L-9-146L0-137L9-146L19-136L10-127L19-118L9-108L0-117L-9-108L-19-118L-10-127Z" stroke="#342041" stroke-width="4" stroke-linejoin="round"/>
                            @endif
                            <circle cy="-79" r="4" fill="#fff4cc" opacity=".6"/>
                        </g>
                    @endfor
                </g>
                <g transform="translate(240 240)" stroke="#24132e" stroke-width="5" stroke-linejoin="round">
                    <circle r="59" fill="url(#brass)"/>
                    <circle r="47" fill="#ee515a"/>
                    <g transform="rotate(-13)">
                        <rect x="7" y="-7" width="27" height="27" rx="8" fill="none" stroke-width="8"/>
                        <path color="#ffbc24" d="M-24-14H17V30H-24Z"/>
                        <path d="M-13 3V19M-3 3V19M7 3V19" stroke="#fff094" stroke-linecap="round" stroke-width="4"/>
                        <path color="#fff4d6" d="M-25 3Q-34 2-30-14Q-31-26-19-24Q-12-40 1-28Q16-33 18-21Q29-17 19-9H-10Q-17-10-17-3Q-17 4-25 3Z"/>
                    </g>
                </g>
                <g id="wheel-pointer">
                    <path color="#ff5669" d="M215 17Q240-6 265 17L240 72Z" stroke="#27162e" stroke-width="6" stroke-linejoin="round"/>
                    <circle cx="240" cy="24" r="8" fill="#ffe38a" stroke="#291732" stroke-width="4"/>
                </g>
            </svg>
        </div>
        <section class="wheel-panel">
            <h1 class="arcade-title">@lang('wheel.title')</h1>
            <div class="wheel-offer">
                @if ($prizes->isNotEmpty())
                    <p class="wheel-caption">@lang($game->free_only ? 'wheel.on_the_wheel' : 'wheel.prize')</p>
                    @if ($prizes->count() == 1)
                        <h2>{{ __('wheel.ticket', ['count' => $prizes[0]->amount, 'product' => $prizes[0]->product->name]) }}</h2>
                    @else
                        <ul class="wheel-prizes">
                            @foreach ($prizes as $index => $prize)
                                <li>
                                    <span class="prize-tile" style="background: {{ $colors[$index] }}"><img src="{{ $prize->image() }}" alt=""></span>
                                    <span class="wheel-prize">{{ $prize->amount }} × {{ $prize->product->name }}</span>
                                    <strong>{{ $prize->segments * 12.5 }}%</strong>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @endif
                <div class="wheel-details">
                    <div>@lang('wheel.odds')<strong>{{ $prizes->sum('segments') * 12.5 }}%</strong></div>
                    @unless ($game->free_only)
                        <div>@lang('wheel.price')<strong><x-money-format :money="$game->price_cents / 100" /></strong></div>
                        @if (! $isKiosk)
                            <div>@lang('wheel.balance')<strong id="wheel-balance"><x-money-format :money="$balance" /></strong></div>
                        @endif
                    @endunless
                </div>
                @if ($unavailable)
                    <p class="wheel-note">{{ $unavailable }}</p>
                @endif
                <div class="wheel-actions">
                    @unless ($unavailable)
                        <button class="arcade-button" wire:click="openPurchase" wire:loading.attr="disabled">@lang('wheel.spin')</button>
                    @endunless
                    <button class="arcade-button {{ $unavailable ? '' : 'wheel-practice' }}" id="practice" wire:loading.attr="disabled">@lang('wheel.practice')</button>
                </div>
                <div wire:ignore class="wheel-outcome" aria-live="polite">
                    <p id="wheel-message"></p>
                    <p class="wheel-note" id="wheel-hint" hidden>@lang('wheel.redeem')</p>
                </div>
            </div>
        </section>
    </div>

    <x-game-winner />

    @if ($quote)
        <x-game-purchase :item="__('wheel.payment')" :price="$quote['price'] / 100" :balance="$balance" :reason="$reason"
            :isKiosk="$isKiosk">
            <p class="wheel-caption">@lang('wheel.prize')</p>
            <ul class="wheel-prizes">
                @foreach ($quote['prizes'] as $index => $prize)
                    <li>
                        <span class="prize-tile" style="background: {{ $colors[$index] }}"><img src="{{ $prize['image'] }}" alt=""></span>
                        <span class="wheel-prize">{{ $prize['amount'] }} × {{ $prize['productName'] }}</span>
                        <strong>{{ $prize['segments'] * 12.5 }}%</strong>
                    </li>
                @endforeach
            </ul>
            <p class="wheel-note mt-3 mb-0">@lang('wheel.notice')</p>
        </x-game-purchase>
    @endif
    @once
        <script src="/js/games/confetti.js?v={{ filemtime(public_path('js/games/confetti.js')) }}"></script>
        <script src="/js/games/spin-the-wheel.js?v={{ filemtime(public_path('js/games/spin-the-wheel.js')) }}"></script>
    @endonce
</div>
