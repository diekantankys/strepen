<div class="arcade wheel-page names-page">
    @foreach (['games', 'wheel', 'names'] as $style)
        <link rel="stylesheet" href="/css/{{ $style }}.css?v={{ filemtime(public_path('css/'.$style.'.css')) }}">
    @endforeach
    <div class="names-layout" wire:ignore data-recent="{{ json_encode($recent) }}" data-texts="{{ json_encode(__('names')) }}">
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

        <div class="names-machine">
            <button type="button" class="names-wheel" aria-label="@lang('names.spin')"><canvas aria-hidden="true"></canvas></button>
        </div>

        <section class="names-panel">
            <h1 class="arcade-title">@lang('names.title')</h1>
            <div class="names-tabs" role="tablist">
                <button type="button" role="tab" id="names-tab" aria-controls="names-list" aria-selected="true">@lang('names.names') <b>0</b></button>
                <button type="button" role="tab" id="results-tab" aria-controls="results-list" aria-selected="false">@lang('names.results') <b>0</b></button>
            </div>

            <form id="names-form" autocomplete="off">
                <input type="text" id="names-input" placeholder="@lang('names.add')" aria-label="@lang('names.add')" title="@lang('names.add_help')" enterkeyhint="done"
                    role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="names-options">
                <button aria-label="@lang('names.add_button')">+</button>
                <ul id="names-options" role="listbox" hidden></ul>
            </form>
            <ul class="names-list" id="names-list" role="tabpanel" aria-labelledby="names-tab"></ul>
            <ol class="names-list" id="results-list" role="tabpanel" aria-labelledby="results-tab" hidden></ol>
            <p class="names-note" role="status" hidden></p>

            <div class="names-tools">
                <button type="button" id="names-shuffle">@lang('names.shuffle')</button>
                <button type="button" id="names-sort">@lang('names.sort')</button>
                <button type="button" id="names-recent">@lang('names.recent')</button>
                <button type="button" id="names-clear">@lang('names.clear')</button>
            </div>
            <label class="names-switch"><input type="checkbox" id="names-auto"><i></i> @lang('names.auto_remove')</label>
            <button type="button" class="arcade-button" id="names-spin">@lang('names.spin')</button>
        </section>

        <div class="winner" role="alertdialog" aria-modal="true" aria-labelledby="winner-name" aria-describedby="winner-title" hidden>
            <div class="winner-rays"></div>
            <div class="winner-card">
                <p class="winner-title" id="winner-title">@lang('names.winner')</p>
                <h2 class="winner-name" id="winner-name"></h2>
                <div class="winner-actions">
                    <button type="button" class="arcade-button" id="winner-again">@lang('names.again')</button>
                    <button type="button" id="winner-remove">@lang('names.take_off')</button>
                    <button type="button" id="winner-close">@lang('names.close')</button>
                </div>
            </div>
        </div>
    </div>
    @once
        <script src="/js/games/confetti.js?v={{ filemtime(public_path('js/games/confetti.js')) }}"></script>
        <script src="/js/games/wheel-of-names.js?v={{ filemtime(public_path('js/games/wheel-of-names.js')) }}"></script>
    @endonce
</div>
