<?php

use App\Models\Game;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->boolean('enabled')->default(true);
            $table->unsignedInteger('max_deficit_cents')->default(0);
            $table->unsignedSmallInteger('prize_amount')->default(1);
            $table->unsignedInteger('price_cents')->nullable();
            $table->foreignId('prize_product_id')->nullable()->constrained('products');
            $table->unsignedTinyInteger('winning_segments')->nullable();
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('game_id')->nullable()->constrained();
            $table->uuid('purchase_id')->nullable();
            $table->unsignedBigInteger('prize_cost_cents')->nullable();
            $table->unsignedSmallInteger('game_result')->nullable();
            $table->foreignId('awarded_voucher_id')->nullable()->unique()->constrained('vouchers');
            // A confirmed purchase has one payment and at most one voucher award.
            $table->unique(['purchase_id', 'type']);
        });

        $game = new Game(['name' => 'Spin the Wheel', 'slug' => 'spin-the-wheel']);
        $game->enabled = false;
        $game->price_cents = 25;
        $game->save();
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique(['purchase_id', 'type']);
            if (Schema::getConnection()->getDriverName() === 'sqlite') {
                $table->dropUnique(['awarded_voucher_id']);
            }
            $table->dropConstrainedForeignId('awarded_voucher_id');
            $table->dropConstrainedForeignId('game_id');
            $table->dropColumn(['purchase_id', 'game_result', 'prize_cost_cents']);
        });
        Schema::table('games', function (Blueprint $table) {
            $table->dropConstrainedForeignId('prize_product_id');
            $table->dropColumn(['enabled', 'price_cents', 'winning_segments', 'max_deficit_cents', 'prize_amount']);
        });
        Game::withTrashed()->where('slug', 'spin-the-wheel')->forceDelete();
    }
};
