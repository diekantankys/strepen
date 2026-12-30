<?php

namespace App\Providers;

use App\Http\Middleware\VerifyAdmin;
use App\Http\Middleware\VerifyLeaderboards;
use App\Http\Middleware\VerifyManager;
use App\Http\Middleware\VerifyNoKiosk;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        JsonResource::withoutWrapping();

        // Re-apply the role middleware of the page route on Livewire update requests
        Livewire::addPersistentMiddleware([
            VerifyManager::class,
            VerifyAdmin::class,
            VerifyNoKiosk::class,
            VerifyLeaderboards::class,
        ]);
    }
}
