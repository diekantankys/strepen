<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // The games show the photo of the product now
    public function up(): void
    {
        Schema::table('game_prizes', function (Blueprint $table) {
            $table->dropColumn('icon');
        });
    }

    public function down(): void
    {
        Schema::table('game_prizes', function (Blueprint $table) {
            $table->string('icon', 32)->default('ticket');
        });
    }
};
