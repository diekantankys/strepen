<?php

namespace App\Http\Middleware;

use Illuminate\Support\Facades\Context;

class LogContext
{
    public function handle($request, $next)
    {
        // Add the request to every log entry, without the query string and the password reset token
        Context::add([
            'ip' => $request->ip(),
            'method' => $request->method(),
            'path' => preg_replace('#^(auth/reset-password)/.*#', '$1/[redacted]', $request->path()),
        ]);

        return $next($request);
    }
}
