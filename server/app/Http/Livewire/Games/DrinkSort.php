<?php

namespace App\Http\Livewire\Games;

use App\Helpers\ParseProductIds;
use App\Http\Livewire\Games\Concerns\HandlesGameOverScores;
use App\Models\Product;
use App\Models\Setting;
use Livewire\Component;

class DrinkSort extends Component
{
    use HandlesGameOverScores;

    protected $listeners = ['gameOver' => 'handleGameOver', 'inputValue', 'game-over-play-again' => 'playAgain'];

    public function mount(): void
    {
        $this->mountGameOverScores();
    }

    protected function gameSlug(): string
    {
        return 'drink-sort';
    }

    // Get the product photos of a kind of drink. The default product image is the same for
    // every product, so products without a photo are left out and the game draws a glass instead
    /** @return array<int, string> */
    private function photos(string $setting): array
    {
        return Product::whereIn('id', ParseProductIds::parse(Setting::get($setting)))
            ->where('active', true)
            ->whereNotNull('image')
            ->orderBy('id')
            ->pluck('image')
            ->map(fn ($image) => '/storage/products/'.$image)
            ->all();
    }

    public function render()
    {
        return view('livewire.games.drink-sort', [
            'leaderboard' => $this->monthlyLeaderboard(),
            'drinks' => [
                'beer' => $this->photos('product_beer_ids'),
                'wine' => $this->photos('product_wine_ids'),
            ],
        ])->layout('layouts.app', ['title' => __('games.drink_sort'), 'hideFooter' => true]);
    }
}
