<?php

use App\Models\Game;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $game = new Game(['name' => 'Kratrace', 'slug' => 'kratrace']);
        $game->enabled = false;
        $game->price_cents = 25;
        $game->save();
    }

    public function down(): void
    {
        Game::withTrashed()->where('slug', 'kratrace')->forceDelete();
    }
};
