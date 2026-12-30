<?php

namespace App\Http\Livewire\Admin\Users;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Item extends Component
{
    use WithFileUploads;

    public $user;

    #[Locked]
    public $oldRole;

    public $newPassword;

    public $newPasswordConfirmation;

    public $avatar;

    public $thanks;

    public $isShowing = false;

    public $startDate;

    public $isEditing = false;

    public $isDeleting = false;

    public function rules()
    {
        return [
            'user.firstname' => 'required|min:2|max:48',
            'user.insertion' => 'nullable|max:16',
            'user.lastname' => 'required|min:2|max:48',
            'user.gender' => 'nullable|integer|between:'.User::GENDER_MALE.','.User::GENDER_OTHER,
            'user.birthday' => 'nullable|date',
            'user.email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->user->id),
            ],
            'user.phone' => 'nullable|max:255',
            'user.address' => 'nullable|min:2|max:255',
            'user.postcode' => 'nullable|min:2|max:32',
            'user.city' => 'nullable|min:2|max:255',
            'newPassword' => 'nullable|min:6',
            'newPasswordConfirmation' => $this->newPassword != null ? ['required', 'same:newPassword'] : [],
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png|max:1024',
            'thanks' => 'nullable|image|mimes:gif|max:2048',
            'user.language' => 'required|integer|between:'.User::LANGUAGE_ENGLISH.','.User::LANGUAGE_DUTCH,
            'user.theme' => 'required|integer|between:'.User::THEME_LIGHT.','.User::THEME_SYSTEM,
            'user.active' => 'nullable|boolean',
            'user.role' => 'required|integer|between:'.User::ROLE_NORMAL.','.(Auth::user()->admin ? User::ROLE_ADMIN : User::ROLE_MANAGER),
        ];
    }

    public function mount()
    {
        $this->oldRole = $this->user->role;

        $firstTransaction = $this->user->transactions()->orderBy('created_at')->first();
        if ($firstTransaction != null) {
            $maxDiff = 365 * 24 * 60 * 60;
            if (time() - $firstTransaction->created_at->getTimestamp() < $maxDiff) {
                $this->startDate = $firstTransaction->created_at->format('Y-m-d');
            } else {
                $this->startDate = date('Y-m-d', time() - $maxDiff);
            }
        } else {
            $this->startDate = date('Y-m-d');
        }
    }

    // Only admins can manage admins
    public function canManage(): bool
    {
        return Auth::user()->admin || $this->oldRole != User::ROLE_ADMIN;
    }

    // Inactive users are logged out on their next request, so they can't be hijacked
    public function canHijack(): bool
    {
        return $this->canManage() && $this->user->id != Auth::id() && $this->user->active;
    }

    public function editUser()
    {
        if (! $this->canManage()) {
            abort(403);
        }

        $this->validate();

        if ($this->user->gender == '') {
            $this->user->gender = null;
        }
        if ($this->user->birthday.'' == date('Y-m-d H:i:s')) {
            $this->user->birthday = null;
        }

        if ($this->newPassword != null) {
            $this->user->password = Hash::make($this->newPassword);
        }

        if ($this->avatar != null) {
            $avatarName = User::generateAvatarName($this->avatar->extension());
            $this->avatar->storeAs('public/avatars', $avatarName);

            if ($this->user->avatar != null) {
                Storage::delete('public/avatars/'.$this->user->avatar);
            }
            $this->user->avatar = $avatarName;
            $this->avatar = null;
        }

        if ($this->thanks != null) {
            $thanksName = User::generateThanksName($this->thanks->extension());
            $this->thanks->storeAs('public/thanks', $thanksName);

            if ($this->user->thanks != null) {
                Storage::delete('public/thanks/'.$this->user->thanks);
            }
            $this->user->thanks = $thanksName;
            $this->thanks = null;
        }

        if ($this->user->isDirty('role')) {
            Log::notice('User role changed', ['user_id' => Auth::id(), 'target_user_id' => $this->user->id, 'old_role' => $this->user->getOriginal('role'), 'new_role' => $this->user->role]);
        }

        $this->isEditing = false;
        $this->user->save();
        $this->oldRole = $this->user->role;
        $this->dispatch('refresh')->to(Crud::class);

        $this->newPassword = null;
        $this->newPasswordConfirmation = null;
    }

    public function hijackUser()
    {
        if (! $this->canHijack()) {
            abort(403);
        }

        Log::notice('User hijacked', ['user_id' => Auth::id(), 'target_user_id' => $this->user->id]);
        Auth::login($this->user, true);

        return $this->redirectRoute('home', navigate: true);
    }

    public function deleteAvatar()
    {
        if (! $this->canManage()) {
            abort(403);
        }

        if ($this->user->avatar != null) {
            Storage::delete('public/avatars/'.$this->user->avatar);
        }
        $this->user->avatar = null;
        User::find($this->user->id)->update(['avatar' => null]);
        $this->dispatch('refresh')->to(Crud::class);
    }

    public function deleteThanks()
    {
        if (! $this->canManage()) {
            abort(403);
        }

        if ($this->user->thanks != null) {
            Storage::delete('public/thanks/'.$this->user->thanks);
        }
        $this->user->thanks = null;
        User::find($this->user->id)->update(['thanks' => null]);
        $this->dispatch('refresh')->to(Crud::class);
    }

    public function deleteUser()
    {
        $this->isDeleting = false;
        if (! $this->canManage()) {
            abort(403);
        }

        $this->user->delete();
        $this->dispatch('refresh')->to(Crud::class);
    }

    public function render()
    {
        return view('livewire.admin.users.item');
    }
}
