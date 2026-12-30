<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Determine if the user is logged in and still active, the kiosk user is always inactive.
     *
     * @param  Request  $request
     */
    protected function authenticate($request, array $guards)
    {
        parent::authenticate($request, $guards);

        $user = $request->user();
        if ($user->id != 1 && ! $user->active) {
            $guard = $this->auth->guard();
            if ($guard instanceof StatefulGuard) {
                $guard->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
            $this->unauthenticated($request, $guards);
        }
    }

    /**
     * Api requests always get a JSON 401 response.
     *
     * @param  Request  $request
     */
    protected function unauthenticated($request, array $guards)
    {
        if ($request->is('api/*')) {
            throw new HttpResponseException(response()->json(['message' => 'Unauthenticated.'], 401));
        }

        parent::unauthenticated($request, $guards);
    }

    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * @param  Request  $request
     */
    protected function redirectTo($request): ?string
    {
        if (! $request->expectsJson()) {
            return route('auth.login');
        }

        return null;
    }
}
