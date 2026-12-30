<?php

namespace App\Http\Livewire\Auth;

use App\Helpers\LoginAttempt;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Login extends Component
{
    public $email;

    public $password;

    public $rules = [
        'email' => 'required|email',
        'password' => 'required',
    ];

    public function login()
    {
        $this->validate();

        [$user, $error] = LoginAttempt::attempt($this->email, $this->password, request()->ip());
        if ($error != null) {
            $this->addError('email', $error);
            $this->addError('password', 'null');

            return;
        }

        // Login user and remember in cookie
        Auth::login($user, true);
        session()->regenerate();

        return $this->redirectIntended(route('home'), navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.login')
            ->layout('layouts.app', ['title' => __('auth.login.title')]);
    }
}
