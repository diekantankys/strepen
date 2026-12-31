<div class="arcade {{ $slug }}">
    @php($key = str_replace('-', '_', $slug))
    <link rel="stylesheet" href="/css/games.css?v={{ filemtime(public_path('css/games.css')) }}">
    <div wire:ignore id="game-container" class="stage" data-state="idle"
        data-shield="@lang('games.shield')" data-hit="@lang('games.hit')">
        <canvas id="{{ $slug }}-canvas" aria-label="@lang('games.'.$key)"
            @if ($slug === 'minesweeper')
                data-round="@lang('games.minesweeper_round')"
                data-cleared="@lang('games.minesweeper_cleared')"
            @elseif ($slug === 'drink-sort')
                data-drinks="{{ json_encode($drinks) }}"
                data-full="@lang('games.drink_sort_full')"
                data-mixed="@lang('games.drink_sort_mixed')"
                data-late="@lang('games.drink_sort_late')"
            @endif
        ></canvas>
        <div class="game-hud">
            <a href="{{ route('games.index') }}" class="tool" aria-label="@lang('games.title')">
                <svg viewBox="0 0 24 24"><path d="M10 3 1 12l9 9 2-2-5.5-5.5H22v-3H6.5L12 5z"/></svg>
            </a>
            <div class="points">
                <strong id="score" aria-label="@lang('games.'.$key.'_score_label')">0</strong>
                <span id="status"></span>
            </div>
            <button type="button" class="tool" id="sound" aria-label="@lang('games.sound')" aria-pressed="false">
                <svg viewBox="0 0 24 24">
                    <path d="M1 8h5l6-5v18l-6-5H1z"/>
                    <path class="off" d="m15 10 2-2 2.5 2.5L22 8l2 2-2.5 2.5L24 15l-2 2-2.5-2.5L17 17l-2-2 2.5-2.5z"/>
                    <path class="on" d="M14 8q5 4 0 8l1.5 2q7-6 0-12zm3-4q9 8 0 16l2 2q11-10 0-20z"/>
                </svg>
            </button>
            <button type="button" class="tool" id="pause" aria-label="@lang('games.pause')">
                <svg viewBox="0 0 24 24"><path d="M5 3h5v18H5zm9 0h5v18h-5z"/></svg>
            </button>
        </div>
        <div id="feedback" role="status"></div>
        <div class="curtain">
            <div class="intro">
                <img src="/images/games/{{ $slug }}-preview.svg" alt="">
                <h1 class="arcade-title">@lang('games.'.$key)</h1>
                <p>@lang('games.'.$key.'_controls')</p>
                <button type="button" class="arcade-button" id="play">@lang('games.play')</button>
            </div>
            <div class="break">
                <h2 class="arcade-title">@lang('games.paused')</h2>
                <button type="button" class="arcade-button" id="resume">@lang('games.resume')</button>
            </div>
        </div>
    </div>

    <livewire:games.game-over-modal
        :showModal="$showModal"
        :score="$score"
        :isKiosk="$isKiosk"
        :selectedUserId="$selectedUserId"
        :leaderboard="$leaderboard"
        :translationPrefix="$key"
    />

    @once
        @if ($slug === 'crossy-road')
            <script src="/js/three.min.js?v={{ config('app.version') }}"></script>
        @endif
        <script src="/js/games/arcade.js?v={{ config('app.version') }}"></script>
        <script src="/js/games/{{ $slug }}.js?v={{ config('app.version') }}"></script>
    @endonce
</div>
