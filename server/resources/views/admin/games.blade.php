@component('layouts.app')
    @slot('title', __('admin/games.index.title'))
    <div class="container">
        <h1 class="title">@lang('admin/games.index.header')</h1>
        <p class="mb-5">@lang('admin/games.index.description')</p>

        <div class="columns is-multiline">
            @foreach (App\Models\Game::whereIn('slug', App\Models\Game::WITH_SETUP)->orderByRaw('LOWER(name)')->get() as $game)
                @php($settings = ['spin-the-wheel' => 'admin.games.wheel', 'kratrace' => 'admin.games.race', 'kroegpoker' => 'admin.games.poker'][$game->slug])
                <div class="column is-one-third-desktop is-half-tablet">
                    <div class="card">
                        <div class="card-content content">
                            <h4>{{ $game->name }}</h4>
                            <span class="tag {{ $game->enabled ? 'is-success' : '' }}">@lang($game->enabled ? ($game->free_only ? 'wheel.enabled_free' : 'wheel.enabled') : 'wheel.disabled')</span>
                            <p class="mt-2">@lang('wheel.pot') · <x-money-format :money="$game->totals()['pot'] / 100" /></p>
                        </div>
                        <div class="card-footer">
                            <a class="card-footer-item" href="{{ route($settings) }}" wire:navigate>@lang('admin/games.index.manage')</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endcomponent
