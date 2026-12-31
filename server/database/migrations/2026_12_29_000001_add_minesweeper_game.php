<?php

use App\Models\Game;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Game::create(['name' => 'Kateralarm', 'slug' => 'minesweeper']);
    }

    public function down(): void
    {
        // A soft deleted row would keep the unique slug occupied.
        Game::withTrashed()->where('slug', 'minesweeper')->forceDelete();
    }
};
