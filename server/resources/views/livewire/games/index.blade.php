<div class="container">
    <h1 class="title">@lang('games.title')</h1>

    <div class="columns is-multiline">
        <div class="column is-one-third-desktop is-half-tablet">
            <a href="{{ route('games.flappy-bird') }}">
                <div class="card">
                    <div class="card-image">
                        <img src="/images/games/flappy-bird-preview.svg" alt="@lang('games.flappy_bird')" style="height: 220px; width: 100%; object-fit: contain; background: #1a1a2e url(/images/games/flappy-bird-scene.svg) center/cover; border-top-left-radius: 0.25rem; border-top-right-radius: 0.25rem; display: block;">
                    </div>
                    <div class="card-content">
                        <div class="media is-align-items-center">
                            <div class="media-content">
                                <p class="title is-4 mb-1">@lang('games.flappy_bird')</p>
                                <p class="subtitle is-6 has-text-grey">@lang('games.flappy_bird_description')</p>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="column is-one-third-desktop is-half-tablet">
            <a href="{{ route('games.crossy-road') }}">
                <div class="card">
                    <div class="card-image">
                        <img src="/images/games/crossy-road-preview.svg" alt="Kratje Hop" style="height: 220px; width: 100%; object-fit: contain; background: #8B5E3C url(/images/games/crossy-road-scene.svg) center/cover; border-top-left-radius: 0.25rem; border-top-right-radius: 0.25rem; display: block;">
                    </div>
                    <div class="card-content">
                        <div class="media is-align-items-center">
                            <div class="media-content">
                                <p class="title is-4 mb-1">Kratje Hop</p>
                                <p class="subtitle is-6 has-text-grey">@lang('games.crossy_road_description')</p>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="column is-one-third-desktop is-half-tablet">
            <a href="{{ route('games.minesweeper') }}">
                <div class="card">
                    <div class="card-image">
                        <img src="/images/games/minesweeper-preview.svg" alt="@lang('games.minesweeper')" style="height: 220px; width: 100%; object-fit: contain; background: #674047 url(/images/games/minesweeper-scene.svg) center/cover; border-top-left-radius: 0.25rem; border-top-right-radius: 0.25rem; display: block;">
                    </div>
                    <div class="card-content">
                        <div class="media is-align-items-center">
                            <div class="media-content">
                                <p class="title is-4 mb-1">@lang('games.minesweeper')</p>
                                <p class="subtitle is-6 has-text-grey">@lang('games.minesweeper_description')</p>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="column is-one-third-desktop is-half-tablet">
            <a href="{{ route('games.drink-sort') }}">
                <div class="card">
                    <div class="card-image">
                        <img src="/images/games/drink-sort-preview.svg" alt="@lang('games.drink_sort')" style="height: 220px; width: 100%; object-fit: contain; background: #6b4a3a url(/images/games/drink-sort-scene.svg) center/cover; border-top-left-radius: 0.25rem; border-top-right-radius: 0.25rem; display: block;">
                    </div>
                    <div class="card-content">
                        <div class="media is-align-items-center">
                            <div class="media-content">
                                <p class="title is-4 mb-1">@lang('games.drink_sort')</p>
                                <p class="subtitle is-6 has-text-grey">@lang('games.drink_sort_description')</p>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="column is-one-third-desktop is-half-tablet">
            <a href="{{ route('games.wheel-of-names') }}">
                <div class="card">
                    <div class="card-image">
                        <img src="/images/games/wheel-of-names-preview.svg" alt="@lang('names.title')" style="height: 220px; width: 100%; object-fit: fill; background: #362246; display: block;">
                    </div>
                    <div class="card-content">
                        <p class="title is-4 mb-1">@lang('names.title')</p>
                        <p class="subtitle is-6 has-text-grey">@lang('names.description')</p>
                    </div>
                </div>
            </a>
        </div>

        @if ($wheel)
            <div class="column is-one-third-desktop is-half-tablet">
                <a href="{{ route('games.spin-the-wheel') }}">
                    <div class="card">
                        <div class="card-image">
                            <img src="/images/games/spin-the-wheel-preview.svg" alt="@lang('wheel.title')" style="height: 220px; width: 100%; object-fit: contain; background: #362246; display: block;">
                            @unless ($wheel->free_only)
                                <div class="card-image-tags"><span class="tag is-warning">@lang('games.gambling')</span></div>
                            @endunless
                        </div>
                        <div class="card-content">
                            <p class="title is-4 mb-1">@lang('wheel.title')</p>
                            <p class="subtitle is-6 has-text-grey">@lang($wheel->free_only ? 'wheel.description_free' : 'wheel.description')</p>
                        </div>
                    </div>
                </a>
            </div>
        @endif

        @if ($race)
            <div class="column is-one-third-desktop is-half-tablet">
                <a href="{{ route('games.kratrace') }}">
                    <div class="card">
                        <div class="card-image">
                            <img src="/images/games/kratrace-preview.svg" alt="@lang('race.title')" style="height: 220px; width: 100%; object-fit: fill; background: #362246; display: block;">
                            @unless ($race->free_only)
                                <div class="card-image-tags"><span class="tag is-warning">@lang('games.gambling')</span></div>
                            @endunless
                        </div>
                        <div class="card-content">
                            <p class="title is-4 mb-1">@lang('race.title')</p>
                            <p class="subtitle is-6 has-text-grey">@lang($race->free_only ? 'race.description_free' : 'race.description')</p>
                        </div>
                    </div>
                </a>
            </div>
        @endif
    </div>
</div>
