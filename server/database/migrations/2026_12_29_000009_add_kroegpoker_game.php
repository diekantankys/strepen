<?php

use App\Models\Game;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The secret cards of a round that is paid but not finished yet
        Schema::table('transactions', function (Blueprint $table) {
            $table->text('game_state')->nullable();
            $table->unsignedBigInteger('game_reserve_cents')->nullable();
        });

        $game = new Game(['name' => 'Kroegpoker', 'slug' => 'kroegpoker']);
        $game->enabled = false;
        $game->price_cents = 25;
        $game->save();
    }

    public function down(): void
    {
        Game::withTrashed()->where('slug', 'kroegpoker')->forceDelete();
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['game_state', 'game_reserve_cents']);
        });
    }
};
