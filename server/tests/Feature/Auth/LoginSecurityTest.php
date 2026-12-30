<?php

namespace Tests\Feature\Auth;

use App\Http\Livewire\Auth\Login;
use App\Models\ApiKey;
use App\Models\User;
use Livewire;
use Tests\TestCase;

class LoginSecurityTest extends TestCase
{
    public function test_unknown_email_gives_same_error_as_wrong_password()
    {
        $user = User::factory()->create();

        Livewire::test(Login::class)
            ->set('email', $this->faker->unique()->safeEmail())
            ->set('password', 'wrong-password')
            ->call('login')
            ->assertHasErrors(['email' => __('auth.login.login_error')]);

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'wrong-password')
            ->call('login')
            ->assertHasErrors(['email' => __('auth.login.login_error')]);
    }

    public function test_login_is_throttled_after_too_many_attempts()
    {
        $password = 'secret123';
        $user = User::factory()->password($password)->create();

        for ($i = 0; $i < 5; $i++) {
            Livewire::test(Login::class)
                ->set('email', $user->email)
                ->set('password', 'wrong-password')
                ->call('login');
        }

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', $password)
            ->call('login')
            ->assertHasErrors('email')
            ->assertNoRedirect();
        $this->assertGuest();
    }

    public function test_login_is_throttled_per_ip_for_different_emails()
    {
        for ($i = 0; $i < 20; $i++) {
            Livewire::test(Login::class)
                ->set('email', 'spray'.$i.'@example.com')
                ->set('password', 'wrong-password')
                ->call('login');
        }

        $password = 'secret123';
        $user = User::factory()->password($password)->create();
        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', $password)
            ->call('login')
            ->assertHasErrors('email')
            ->assertNoRedirect();
        $this->assertGuest();
    }

    public function test_api_login_is_throttled_and_hides_unknown_emails()
    {
        $apiKey = ApiKey::first()->key;
        $user = User::factory()->create();

        $this->postJson(route('api.auth.login'), [
            'api_key' => $apiKey,
            'email' => $this->faker->unique()->safeEmail(),
            'password' => 'wrong-password',
        ])->assertStatus(403)->assertJsonPath('errors.email.0', __('auth.login.login_error'));

        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('api.auth.login'), [
                'api_key' => $apiKey,
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertStatus(403);
        }

        $this->postJson(route('api.auth.login'), [
            'api_key' => $apiKey,
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_deactivated_user_is_logged_out()
    {
        $user = User::factory()->create(['active' => false]);

        $this->actingAs($user)->get(route('balance'))->assertRedirect(route('auth.login'));
        $this->assertGuest();
    }

    public function test_deactivated_user_token_is_rejected()
    {
        $user = User::factory()->create(['active' => false]);
        $token = $user->createToken('test token')->plainTextToken;

        $this->getJson(route('api.users.show', ['user' => $user, 'api_key' => ApiKey::first()->key]), [
            'Authorization' => 'Bearer '.$token,
        ])->assertStatus(401);
    }

    public function test_api_without_token_returns_json_401_without_accept_header()
    {
        $this->get(route('api.users.index', ['api_key' => ApiKey::first()->key]))
            ->assertStatus(401)
            ->assertJsonPath('message', 'Unauthenticated.');
    }
}
