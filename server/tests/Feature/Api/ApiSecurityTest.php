<?php

namespace Tests\Feature\Api;

use App\Models\ApiKey;
use App\Models\Post;
use App\Models\User;
use Tests\TestCase;

class ApiSecurityTest extends TestCase
{
    private function headers(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('test token')->plainTextToken];
    }

    private function route(string $name, array $params = []): string
    {
        return route($name, array_merge(['api_key' => ApiKey::first()->key], $params));
    }

    public function test_manager_can_not_edit_admin()
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@example.com']);
        $manager = User::factory()->manager()->create();

        $this->postJson($this->route('api.users.edit', ['user' => $admin]), ['email' => 'changed@example.com'], $this->headers($manager))
            ->assertStatus(403);
        $this->assertSame('admin@example.com', $admin->fresh()->email);
    }

    public function test_email_can_not_be_blanked()
    {
        $user = User::factory()->create();

        $this->postJson($this->route('api.users.edit', ['user' => $user]), ['email' => ''], $this->headers($user))
            ->assertStatus(400)
            ->assertJsonValidationErrors('email');
        $this->assertSame($user->email, $user->fresh()->email);
    }

    public function test_users_index_for_normal_user_is_paginated_and_only_active()
    {
        $user = User::factory()->create();
        $inactive = User::factory()->create(['active' => false]);

        $response = $this->getJson($this->route('api.users.index', ['limit' => 50]), $this->headers($user))
            ->assertOk()
            ->assertJsonStructure(['data', 'links', 'meta']);
        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($user->id));
        $this->assertFalse($ids->contains($inactive->id));
    }

    public function test_kiosk_user_can_not_comment()
    {
        $post = Post::factory()->for(User::factory()->manager()->create())->create();

        $this->postJson($this->route('api.post_comments.store', ['post' => $post]), ['body' => 'Hello'], $this->headers(User::find(1)))
            ->assertStatus(403);
        $this->assertDatabaseCount('post_comments', 0);
    }
}
