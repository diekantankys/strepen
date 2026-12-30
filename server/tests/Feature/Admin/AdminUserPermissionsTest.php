<?php

namespace Tests\Feature\Admin;

use App\Http\Livewire\Admin\Products\Item as ProductItem;
use App\Http\Livewire\Admin\Users\Crud;
use App\Http\Livewire\Admin\Users\Item as UserItem;
use App\Http\Livewire\Settings\ChangeDetails;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Tests\TestCase;

class AdminUserPermissionsTest extends TestCase
{
    public function test_manager_can_not_promote_user_to_admin()
    {
        $user = User::factory()->create();
        $this->actingAs(User::factory()->manager()->create());

        Livewire::test(UserItem::class, ['user' => $user])
            ->set('user.role', User::ROLE_ADMIN)
            ->call('editUser')
            ->assertHasErrors('user.role');

        $this->assertSame(User::ROLE_NORMAL, $user->fresh()->role);
    }

    public function test_manager_can_not_create_admin()
    {
        $this->actingAs(User::factory()->manager()->create());

        Livewire::test(Crud::class)
            ->set('user.role', User::ROLE_ADMIN)
            ->call('createUser')
            ->assertHasErrors('user.role');
    }

    public function test_out_of_range_enum_values_are_rejected()
    {
        $user = User::factory()->create();
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(UserItem::class, ['user' => $user])
            ->set('user.gender', 5)
            ->set('user.language', 7)
            ->set('user.theme', 9)
            ->call('editUser')
            ->assertHasErrors(['user.gender', 'user.language', 'user.theme']);

        $this->actingAs($user);
        Livewire::test(ChangeDetails::class)
            ->set('user.theme', 9)
            ->call('changeDetails')
            ->assertHasErrors('user.theme');
    }

    public function test_manager_can_not_edit_hijack_or_delete_admin()
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@example.com']);
        $this->actingAs(User::factory()->manager()->create());

        Livewire::test(UserItem::class, ['user' => $admin])
            ->assertDontSee(__('admin/users.item.hijack'))
            ->set('user.email', 'changed@example.com')
            ->call('editUser')
            ->assertForbidden();
        Livewire::test(UserItem::class, ['user' => $admin])->call('hijackUser')->assertForbidden();
        Livewire::test(UserItem::class, ['user' => $admin])->call('deleteUser')->assertForbidden();

        $this->assertSame('admin@example.com', $admin->fresh()->email);
        $this->assertNotSoftDeleted('users', ['id' => $admin->id]);
    }

    public function test_old_role_can_not_be_tampered()
    {
        $this->actingAs(User::factory()->manager()->create());

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(UserItem::class, ['user' => User::factory()->admin()->create()])
            ->set('oldRole', User::ROLE_NORMAL);
    }

    public function test_manager_can_hijack_normal_user_but_not_self()
    {
        $manager = User::factory()->manager()->create();
        $this->actingAs($manager);

        Livewire::test(UserItem::class, ['user' => $manager])->call('hijackUser')->assertForbidden();

        $user = User::factory()->create();
        Livewire::test(UserItem::class, ['user' => $user])->call('hijackUser')->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_inactive_user_can_not_be_hijacked()
    {
        $this->actingAs(User::factory()->manager()->create());

        $user = User::factory()->create(['active' => false]);
        Livewire::test(UserItem::class, ['user' => $user])
            ->assertDontSee(__('admin/users.item.hijack'))
            ->call('hijackUser')
            ->assertForbidden();
    }

    public function test_email_can_not_be_changed_to_existing_email()
    {
        $other = User::factory()->create();
        $user = User::factory()->create();
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(UserItem::class, ['user' => $user])
            ->set('user.email', $other->email)
            ->call('editUser')
            ->assertHasErrors('user.email');
    }

    public function test_thanks_upload_uses_thanks_name()
    {
        Storage::fake();
        $user = User::factory()->create();
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(UserItem::class, ['user' => $user])
            ->set('thanks', UploadedFile::fake()->image('thanks.gif'))
            ->call('editUser')
            ->assertHasNoErrors();

        $thanks = $user->fresh()->thanks;
        $this->assertNotNull($thanks);
        $this->assertStringEndsWith('.gif', $thanks);
        Storage::assertExists('public/thanks/'.$thanks);
    }

    public function test_product_item_chart_starts_at_oldest_inventory_or_transaction()
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create();
        $inventory = new Inventory;
        $inventory->user_id = $manager->id;
        $inventory->name = 'Old inventory';
        $inventory->price = 1;
        $inventory->created_at = now()->subDays(20);
        $inventory->save();
        $inventory->products()->attach($product, ['price' => 1, 'amount' => 1]);
        $transaction = Transaction::factory()->for($manager)->create(['created_at' => now()->subDays(5)]);
        $transaction->products()->attach($product, ['price' => 1, 'amount' => 1]);
        $this->actingAs($manager);

        Livewire::test(ProductItem::class, ['product' => $product])
            ->assertSet('startDate', now()->subDays(20)->format('Y-m-d'));
    }
}
