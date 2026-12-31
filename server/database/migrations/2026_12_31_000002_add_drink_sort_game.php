<?php

use App\Models\Game;
use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Game::create(['name' => 'Biertje vs Wijntje', 'slug' => 'drink-sort']);

        // The game has to know which products are wine, the beer products already have a setting
        $setting = new Setting;
        $setting->key = 'product_wine_ids';
        $setting->value = '';
        $setting->save();
    }

    public function down(): void
    {
        Setting::where('key', 'product_wine_ids')->delete();
        // A soft deleted row would keep the unique slug occupied.
        Game::withTrashed()->where('slug', 'drink-sort')->forceDelete();
    }
};
