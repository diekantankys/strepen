<div class="arcade {{ $slug }}">
    @php($key = str_replace('-', '_', $slug))
    @php($versusKeys = isset($versusUserIds) ? [1 => 'W A S D', 2 => '↑ ← ↓ →'] : [])
    <link rel="stylesheet" href="/css/games.css?v={{ filemtime(public_path('css/games.css')) }}">
    <div wire:ignore id="game-container" class="stage" data-state="idle"
        data-shield="@lang('games.shield')" data-hit="@lang('games.hit')"
        @if ($versusKeys)
            data-players="1" data-versus="{{ json_encode(['player' => __('games.versus_player'), 'wins' => __('games.versus_wins'), 'draw' => __('games.versus_draw')]) }}"
        @endif
    >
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
                <strong id="score" class="score" aria-label="@lang('games.'.$key.'_score_label')">0</strong>
                <span id="status" class="status"></span>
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
        <div id="feedback" class="feedback" role="status"></div>
        {{-- After the score of one player, so that one is found first --}}
        @if ($versusKeys)
            <div class="versus">
                @foreach ($versusKeys as $player => $keys)
                    <div class="versus-side">
                        <canvas aria-label="@lang('games.versus_player', ['number' => $player])"></canvas>
                        <div class="points"><span class="versus-name"></span><strong class="score">0</strong><span class="status"></span></div>
                        <div class="feedback"></div>
                    </div>
                @endforeach
            </div>
        @endif
        <div class="curtain">
            <div class="intro">
                <img src="/images/games/{{ $slug }}-preview.svg" alt="">
                <h1 class="arcade-title">@lang('games.'.$key)</h1>
                <p>@lang('games.'.$key.'_controls')</p>
                <button type="button" class="arcade-button" id="play">@lang('games.play')</button>
            </div>
            @if ($versusKeys)
                <div class="result">
                    <h2 class="arcade-title"></h2>
                    <p></p>
                    <button type="button" class="arcade-button" id="again">@lang('games.versus_again')</button>
                </div>
            @endif
            <div class="break">
                <h2 class="arcade-title">@lang('games.paused')</h2>
                <button type="button" class="arcade-button" id="resume">@lang('games.resume')</button>
            </div>
        </div>
    </div>

    @if ($versusKeys)
        <div class="versus-bar">
            <div class="versus-modes" role="radiogroup" aria-label="@lang('games.versus_players')" wire:ignore>
                <button type="button" role="radio" aria-checked="true" data-players="1">@lang('games.versus_one')</button>
                <button type="button" role="radio" aria-checked="false" data-players="2">@lang('games.versus_two')</button>
            </div>
        </div>
        @if ($versusScores !== null)
            <div class="versus-dialogs">
                @foreach ($versusKeys as $player => $keys)
                    <div class="versus-dialog">
                        <p><strong>@lang('games.versus_player', ['number' => $player])</strong> <kbd>{{ $keys }}</kbd></p>
                        <strong class="versus-dialog-score">{{ $versusScores[$player - 1] }}</strong>
                        @if ($versusSaved[$player - 1])
                            <p class="versus-saved">@lang('games.versus_saved', ['name' => App\Models\User::find($versusUserIds[$player - 1])->name ?? __('components.user_chooser.anonymous')])</p>
                        @else
                            <livewire:components.user-chooser :name="'versus_user_'.$player" :userId="$versusUserIds[$player - 1]" :anonymous="true" :inline="true" :key="'versus-user-'.$player" />
                            <button type="button" class="arcade-button" wire:click="saveVersus({{ $player - 1 }})" wire:loading.attr="disabled">@lang('games.versus_save')</button>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    @endif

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
