<?php

use App\Models\Game;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    // A soft delete keeps the scores and the uploaded assets of the game
    public function up(): void
    {
        Game::where('slug', 'wanted')->delete();
    }

    public function down(): void
    {
        Game::onlyTrashed()->where('slug', 'wanted')->restore();
    }
};
