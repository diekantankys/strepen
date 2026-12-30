<?php

namespace App\Helpers;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginAttempt
{
    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 60;

    // An ip can try more emails than one email can be tried, but is still limited to stop password spraying
    public const MAX_IP_ATTEMPTS = 20;

    // Check credentials with rate limiting per email and ip and per ip, returns [user, error, status]
    public static function attempt(string $email, string $password, ?string $ip): array
    {
        $limits = ['login|'.Str::lower($email).'|'.$ip => self::MAX_ATTEMPTS, 'login|'.$ip => self::MAX_IP_ATTEMPTS];
        foreach ($limits as $key => $maxAttempts) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                Log::warning('Login blocked after too many failed attempts', ['email' => $email, 'ip' => $ip]);

                return [null, __('auth.login.throttle_error', ['seconds' => RateLimiter::availableIn($key)]), 429];
            }
        }

        // Unknown email and wrong password give the same error and take the same time to not leak which accounts exist
        $user = User::withTrashed()->where('email', $email)->first();
        if (! Hash::check($password, $user->password ?? self::dummyHash()) || $user == null) {
            foreach (array_keys($limits) as $key) {
                RateLimiter::hit($key, self::DECAY_SECONDS);
            }

            return [null, __('auth.login.login_error'), 403];
        }
        RateLimiter::clear(array_key_first($limits));

        if ($user->deleted_at != null) {
            return [null, __('auth.login.deleted_error'), 400];
        }
        if (! $user->active) {
            return [null, __('auth.login.active_error'), 400];
        }

        return [$user, null, 200];
    }

    private static function dummyHash(): string
    {
        static $hash;

        return $hash ??= Hash::make(Str::random());
    }
}
