<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GamesController;
use App\Http\Livewire\Admin\ApiKeys\Crud as ApiKeysCrud;
use App\Http\Livewire\Admin\Games\PokerSettings;
use App\Http\Livewire\Admin\Games\RaceSettings;
use App\Http\Livewire\Admin\Games\WheelSettings;
use App\Http\Livewire\Admin\Inventories\Crud as InventoriesCrud;
use App\Http\Livewire\Admin\PostComments\Crud as PostCommentsCrud;
use App\Http\Livewire\Admin\Posts\Crud as PostsCrud;
use App\Http\Livewire\Admin\Products\Crud as ProductsCrud;
use App\Http\Livewire\Admin\Transactions\Crud as TransactionsCrud;
use App\Http\Livewire\Admin\Users\Crud;
use App\Http\Livewire\Admin\Vouchers\Crud as VouchersCrud;
use App\Http\Livewire\Auth\ForgotPassword;
use App\Http\Livewire\Auth\Login;
use App\Http\Livewire\Auth\ResetPassword;
use App\Http\Livewire\Balance;
use App\Http\Livewire\Games\CrossyRoad;
use App\Http\Livewire\Games\DrinkSort;
use App\Http\Livewire\Games\FingerPicker;
use App\Http\Livewire\Games\FlappyBird;
use App\Http\Livewire\Games\Index as GamesIndex;
use App\Http\Livewire\Games\Kratrace;
use App\Http\Livewire\Games\Kroegpoker;
use App\Http\Livewire\Games\Minesweeper;
use App\Http\Livewire\Games\SpinTheWheel;
use App\Http\Livewire\Games\WheelOfNames;
use App\Http\Livewire\Home;
use App\Http\Livewire\Leaderboards;
use App\Http\Livewire\Notifications;
use App\Http\Livewire\Posts\Show;
use App\Http\Livewire\Transactions\Create;
use App\Http\Livewire\Transactions\History;
use Illuminate\Support\Facades\Route;

Route::get('/', Home::class)->name('home');

Route::view('/apps', 'apps')->name('apps');

Route::view('/release-notes', 'release-notes')->name('release-notes');

Route::view('/account-deletion', 'account-deletion')->name('account-deletion');

// The play links of the API login the user themselves
Route::get('/games/{slug}/play/{token}', [GamesController::class, 'play'])->name('games.play');

// Auth routes
Route::middleware('auth')->group(function () {
    Route::get('/games', GamesIndex::class)->name('games.index');
    Route::get('/games/flappy-bird', FlappyBird::class)->name('games.flappy-bird');
    Route::get('/games/crossy-road', CrossyRoad::class)->name('games.crossy-road');
    Route::get('/games/spin-the-wheel', SpinTheWheel::class)->name('games.spin-the-wheel');
    Route::get('/games/kratrace', Kratrace::class)->name('games.kratrace');
    Route::get('/games/kroegpoker', Kroegpoker::class)->name('games.kroegpoker');
    Route::get('/games/minesweeper', Minesweeper::class)->name('games.minesweeper');
    Route::get('/games/drink-sort', DrinkSort::class)->name('games.drink-sort');
    Route::get('/games/wheel-of-names', WheelOfNames::class)->name('games.wheel-of-names');
    Route::get('/games/finger-picker', FingerPicker::class)->name('games.finger-picker');

    Route::get('/posts/{post}', Show::class)->name('posts.show');

    Route::get('/stripe', Create::class)->name('transactions.create');

    Route::middleware('leaderboards')->group(function () {
        Route::get('/leaderboards', Leaderboards::class)->name('leaderboards');
    });

    Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

    // No kiosk routes
    Route::middleware('nokiosk')->group(function () {
        Route::get('/transactions', History::class)->name('transactions.history');

        Route::get('/notifications', Notifications::class)->name('notifications');

        Route::get('/balance', Balance::class)->name('balance');

        Route::view('/settings', 'settings')->name('settings');
    });

    // Manager routes
    Route::middleware('manager')->group(function () {
        Route::view('/admin', 'admin.home')->name('admin.home');

        Route::get('/admin/users', Crud::class)->name('admin.users.crud');

        Route::get('/admin/posts', PostsCrud::class)->name('admin.posts.crud');

        Route::get('/admin/post-comments', PostCommentsCrud::class)->name('admin.post_comments.crud');

        Route::get('/admin/products', ProductsCrud::class)->name('admin.products.crud');

        Route::get('/admin/inventories', InventoriesCrud::class)->name('admin.inventories.crud');

        Route::get('/admin/transactions', TransactionsCrud::class)->name('admin.transactions.crud');

        Route::get('/admin/vouchers', VouchersCrud::class)->name('admin.vouchers.crud');

        Route::view('/admin/games', 'admin.games')->name('admin.games.index');
        Route::get('/admin/games/spin-the-wheel/settings', WheelSettings::class)->name('admin.games.wheel');
        Route::get('/admin/games/kratrace/settings', RaceSettings::class)->name('admin.games.race');
        Route::get('/admin/games/kroegpoker/settings', PokerSettings::class)->name('admin.games.poker');
    });

    // Admin routes
    Route::middleware('admin')->group(function () {
        Route::view('/admin/settings', 'admin.settings')->name('admin.settings');

        Route::get('/admin/api_keys', ApiKeysCrud::class)->name('admin.api_keys.crud');
    });
});

// Can kiosk routes
Route::middleware('cankiosk')->group(function () {
    Route::post('/admin/kiosk', [AdminController::class, 'kiosk'])->name('admin.kiosk');
});

// Guest routes
Route::middleware('guest')->group(function () {
    Route::get('/auth/login', Login::class)->name('auth.login');

    Route::get('/auth/forgot-password', ForgotPassword::class)->name('auth.forgot_password');

    Route::get('/auth/reset-password/{token}', ResetPassword::class)->name('password.reset');
});
