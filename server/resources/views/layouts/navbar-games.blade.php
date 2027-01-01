<div class="navbar-item has-dropdown is-hoverable">
    <a @class(['navbar-link', 'is-active' => Route::is('games.*'), 'is-arrowless']) href="{{ route('games.index') }}">@lang('layout.navbar.games')</a>
    <div class="navbar-dropdown">
        @foreach (App\Helpers\Games::available(! Auth::user()->minor) as $game)
            <a @class(['navbar-item', 'is-active' => Route::is('games.'.$game['slug'])]) href="{{ $game['url'] }}">{{ $game['name'] }}</a>
        @endforeach
    </div>
</div>
