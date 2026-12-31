<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_prizes', function (Blueprint $table) {
            $table->string('icon', 32)->default('ticket');
        });
        Schema::table('games', function (Blueprint $table) {
            $table->boolean('free_only')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('game_prizes', function (Blueprint $table) {
            $table->dropColumn('icon');
        });
        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn('free_only');
        });
    }
};
