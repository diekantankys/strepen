<?php

namespace Tests\Feature\Middleware;

use Illuminate\Support\Facades\Context;
use Tests\TestCase;

class LogContextTest extends TestCase
{
    public function test_log_entries_get_the_request()
    {
        $this->get('/apps?api_key=secret');

        $this->assertSame(['ip' => '127.0.0.1', 'method' => 'GET', 'path' => 'apps'], Context::only(['ip', 'method', 'path']));
    }

    public function test_the_password_reset_token_is_redacted()
    {
        $this->get('/auth/reset-password/secret-token');

        $this->assertSame('auth/reset-password/[redacted]', Context::get('path'));
    }
}
