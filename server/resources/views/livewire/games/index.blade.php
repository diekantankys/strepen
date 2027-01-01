<div class="container">
    <h1 class="title">@lang('games.title')</h1>

    <div class="columns is-multiline">
        @foreach ($games as $game)
            <div class="column is-one-third-desktop is-half-tablet">
                <a href="{{ $game['url'] }}">
                    <div class="card">
                        <div class="card-image">
                            <img class="game-tile" src="{{ $game['image'] }}" alt="{{ $game['name'] }}" width="1440" height="660" loading="lazy" decoding="async">
                            @if ($game['gambling'])
                                <div class="card-image-tags"><span class="tag is-warning">@lang('games.gambling')</span></div>
                            @endif
                        </div>
                        <div class="card-content">
                            <p class="title is-4 mb-1">{{ $game['name'] }}</p>
                            <p class="subtitle is-6 has-text-grey">{{ $game['description'] }}</p>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
</div>
