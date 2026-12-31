<?php

namespace App\Http\Livewire\Games;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Renderless;
use Livewire\Component;

class WheelOfNames extends Component
{
    // Every active user except the kiosk
    /** @return Builder<User> */
    private function users(): Builder
    {
        return User::where('id', '!=', 1)->where('active', true);
    }

    // Complete a name, this only looks at names because everybody can use it
    #[Renderless]
    public function search(string $name): array
    {
        $words = preg_split('/\s+/', addcslashes(mb_substr(trim($name), 0, 60), '%_\\'), -1, PREG_SPLIT_NO_EMPTY);
        if (! $words) {
            return [];
        }

        $users = $this->users();
        foreach ($words as $word) {
            $users->where(fn ($query) => $query->where('firstname', 'LIKE', '%'.$word.'%')
                ->orWhere('insertion', 'LIKE', '%'.$word.'%')
                ->orWhere('lastname', 'LIKE', '%'.$word.'%'));
        }

        return $users->orderByRaw('CASE WHEN firstname LIKE ? THEN 0 ELSE 1 END', [$words[0].'%'])
            ->orderBy('firstname')->orderBy('lastname')->limit(20)->get()
            ->map(fn ($user) => [
                'name' => $user->name,
                'avatar' => '/storage/avatars/'.($user->avatar ?? Setting::get('default_user_avatar')),
            ])->all();
    }

    // The wheel itself runs in the browser
    public function render()
    {
        return view('livewire.games.wheel-of-names', [
            'recent' => $this->users()
                ->whereHas('transactions', fn ($query) => $query->where('created_at', '>=', now()->subDay()))
                ->orderBy('firstname')->limit(100)->get()->pluck('name'),
        ])->layout('layouts.app', ['title' => __('names.title')]);
    }
}
