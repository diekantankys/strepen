<?php

namespace Tests\Feature;

use App\Helpers\LoginAttempt;
use App\Http\Livewire\Admin\Users\Item as UserItem;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Livewire;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    public function test_hijacking_a_user_is_logged()
    {
        $log = Log::spy();
        $manager = User::factory()->manager()->create();
        $this->actingAs($manager);
        $user = User::factory()->create();

        Livewire::test(UserItem::class, ['user' => $user])->call('hijackUser');

        $log->shouldHaveReceived('notice')->with('User hijacked', ['user_id' => $manager->id, 'target_user_id' => $user->id])->once();
    }

    public function test_changing_a_role_is_logged()
    {
        $log = Log::spy();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $user = User::factory()->create();

        Livewire::test(UserItem::class, ['user' => $user])
            ->set('user.role', User::ROLE_MANAGER)
            ->call('editUser')
            ->assertHasNoErrors();

        $log->shouldHaveReceived('notice')->with('User role changed', [
            'user_id' => $admin->id,
            'target_user_id' => $user->id,
            'old_role' => User::ROLE_NORMAL,
            'new_role' => User::ROLE_MANAGER,
        ])->once();
    }

    public function test_kiosk_login_is_logged()
    {
        $log = Log::spy();
        Setting::set('kiosk_ip_whitelist', '127.0.0.1');

        $this->post(route('admin.kiosk'))->assertRedirect(route('transactions.create'));

        $log->shouldHaveReceived('info')->with('Kiosk login', ['user_id' => null, 'ip' => '127.0.0.1'])->once();
    }

    public function test_blocked_login_is_logged_without_password()
    {
        $log = Log::spy();
        $email = 'audit-blocked@example.com';
        for ($i = 0; $i <= LoginAttempt::MAX_ATTEMPTS; $i++) {
            LoginAttempt::attempt($email, 'wrong-password', '10.0.0.1');
        }

        $log->shouldHaveReceived('warning')->with('Login blocked after too many failed attempts', ['email' => $email, 'ip' => '10.0.0.1'])->once();
    }
}
