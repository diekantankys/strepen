<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_prizes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->unsignedSmallInteger('amount')->default(1);
            $table->unsignedTinyInteger('segments');
            $table->timestamps();
        });

        // Keep the prize that is already set up
        foreach (DB::table('games')->whereNotNull('prize_product_id')->get() as $game) {
            DB::table('game_prizes')->insert([
                'game_id' => $game->id,
                'product_id' => $game->prize_product_id,
                'amount' => $game->prize_amount,
                'segments' => $game->winning_segments ?? 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('games', function (Blueprint $table) {
            $table->dropConstrainedForeignId('prize_product_id');
            $table->dropColumn(['prize_amount', 'winning_segments']);
        });
    }

    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->unsignedSmallInteger('prize_amount')->default(1);
            $table->foreignId('prize_product_id')->nullable()->constrained('products');
            $table->unsignedTinyInteger('winning_segments')->nullable();
        });

        // Only one prize fits in the old columns
        foreach (DB::table('game_prizes')->orderByDesc('id')->get() as $prize) {
            DB::table('games')->where('id', $prize->game_id)->update([
                'prize_product_id' => $prize->product_id,
                'prize_amount' => $prize->amount,
                'winning_segments' => $prize->segments,
            ]);
        }

        Schema::dropIfExists('game_prizes');
    }
};
