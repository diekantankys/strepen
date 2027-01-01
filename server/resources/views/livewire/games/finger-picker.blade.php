<div class="arcade fingers-page">
    @foreach (['games', 'fingers'] as $style)
        <link rel="stylesheet" href="/css/{{ $style }}.css?v={{ filemtime(public_path('css/'.$style.'.css')) }}">
    @endforeach
    <div class="fingers-stage" wire:ignore data-state="idle" data-texts="{{ json_encode(__('fingers')) }}">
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

        <div class="fingers-hint">
            <svg class="fingers-hand" viewBox="0 0 64 64" aria-hidden="true">
                <circle class="fingers-ripple" cx="31" cy="11" r="9"/>
                <path d="M26 36V12a5 5 0 0 1 10 0v15l11.5 2.6a6 6 0 0 1 4.7 6.9L50 54H29l-9.6-11.4a4.6 4.6 0 0 1 6.6-6.4z"/>
            </svg>
            <h1 class="arcade-title">@lang('fingers.title')</h1>
            <p role="status"></p>
        </div>

        <div class="fingers-panel" role="radiogroup" aria-label="@lang('fingers.mode')">
            <span>@lang('fingers.pick')</span>
            @foreach ([1, 2, 3] as $count)
                <button type="button" role="radio" aria-checked="false" data-mode="pick" data-count="{{ $count }}">{{ $count }}</button>
            @endforeach
            <span>@lang('fingers.teams')</span>
            @foreach ([2, 3, 4] as $count)
                <button type="button" role="radio" aria-checked="false" data-mode="teams" data-count="{{ $count }}">{{ $count }}</button>
            @endforeach
        </div>
    </div>
    @once
        <script src="/js/games/confetti.js?v={{ filemtime(public_path('js/games/confetti.js')) }}"></script>
        <script src="/js/games/finger-picker.js?v={{ filemtime(public_path('js/games/finger-picker.js')) }}"></script>
    @endonce
</div>
