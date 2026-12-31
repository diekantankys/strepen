<?php

namespace Tests\Feature;

use App\Http\Livewire\Admin\Transactions\Crud as TransactionsCrud;
use App\Http\Livewire\Admin\Transactions\Item as TransactionItem;
use App\Http\Livewire\Admin\Vouchers\Crud;
use App\Http\Livewire\Admin\Vouchers\Item;
use App\Http\Livewire\Transactions\Create;
use App\Http\Livewire\Transactions\History;
use App\Models\ApiKey;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Support\Str;
use Livewire;
use Tests\TestCase;

class VouchersTest extends TestCase
{
    private User $user;

    private Product $beer;

    private Product $cola;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('max_stripe_amount', 24);
        $this->user = User::factory()->create(['balance' => 0]);
        $this->beer = Product::factory()->create(['name' => 'Test beer', 'price' => 1.5, 'amount' => 100]);
        $this->cola = Product::factory()->create(['name' => 'Test cola', 'price' => 1, 'amount' => 100]);
    }

    private function giveVoucher(int $amount, ?User $user = null, ?Product $product = null): Voucher
    {
        return Voucher::create([
            'user_id' => ($user ?? $this->user)->id,
            'product_id' => ($product ?? $this->beer)->id,
            'amount' => $amount,
        ]);
    }

    private function selected(int $beers, int $colas = 0): array
    {
        return collect([[$this->beer, $beers], [$this->cola, $colas]])
            ->filter(fn ($item) => $item[1] > 0)
            ->map(fn ($item) => ['product_id' => $item[0]->id, 'price' => $item[0]->price, 'amount' => $item[1]])
            ->values()->all();
    }

    private function stripe(int $beers, int $colas = 0): Transaction
    {
        $this->actingAs($this->user);
        Livewire::test(Create::class)
            ->dispatch('inputValue', 'products', $this->selected($beers, $colas))
            ->call('createTransaction')
            ->assertSet('isCreated', true);

        return Transaction::where('user_id', $this->user->id)->orderByDesc('id')->firstOrFail();
    }

    public function test_voucher_pays_for_its_own_product_only()
    {
        $voucher = $this->giveVoucher(2);

        $transaction = $this->stripe(3, 1);

        // One beer and one cola are left to pay
        $this->assertSame(2.5, $transaction->price);
        $this->assertSame(-2.5, $this->user->fresh()->balance);
        $this->assertSame(0, $voucher->fresh()->remaining);
        $this->assertSame(97, $this->beer->fresh()->amount);
        $this->assertSame([$this->beer->id => 2], $transaction->voucherAmounts()->all());
        $this->assertDatabaseHas('transaction_product', ['transaction_id' => $transaction->id, 'product_id' => $this->beer->id, 'price' => 1.5, 'amount' => 3]);

        // The next one costs the full price
        $this->assertSame(1.5, $this->stripe(1)->price);
    }

    public function test_vouchers_are_combined_oldest_first_and_keep_the_rest()
    {
        $first = $this->giveVoucher(1);
        $second = $this->giveVoucher(5);
        $other = $this->giveVoucher(5, User::factory()->create());

        $transaction = $this->stripe(3);

        $this->assertSame(0.0, $transaction->price);
        $this->assertSame(0.0, $this->user->fresh()->balance);
        $this->assertSame([0, 3, 5], [$first->fresh()->remaining, $second->fresh()->remaining, $other->fresh()->remaining]);
    }

    public function test_vouchers_are_shown_on_the_product_cards_and_in_the_history()
    {
        $this->giveVoucher(2);
        $this->giveVoucher(1);
        $this->actingAs($this->user);
        $label = Str::upper(__('components.products_chooser.vouchers', ['amount' => 3]));

        $this->get(route('transactions.create'))->assertOk()->assertSeeInOrder([$label, 'Test beer']);
        $this->assertSame(1, substr_count($this->get(route('transactions.create'))->getContent(), $label));

        $this->stripe(3);
        $this->get(route('transactions.create'))->assertOk()->assertDontSee($label);
        Livewire::test(History::class)->assertSee(__('components.products_amounts.vouchers', ['amount' => 3]));
    }

    public function test_kiosk_uses_the_vouchers_of_the_selected_user()
    {
        $voucher = $this->giveVoucher(2);
        $this->actingAs(User::findOrFail(1));

        $create = Livewire::test(Create::class);
        $create->assertViewHas('vouchers', []);
        $create->dispatch('inputValue', 'user', $this->user->id);
        $create->assertViewHas('vouchers', [$this->beer->id => 2]);
        $create->dispatch('inputValue', 'products', $this->selected(1))->call('createTransaction');
        $create->assertViewHas('vouchers', [$this->beer->id => 1]);

        $this->assertSame(1, $voucher->fresh()->remaining);
        $this->assertSame(0.0, $this->user->fresh()->balance);
    }

    public function test_deleting_a_transaction_gives_the_vouchers_back()
    {
        $voucher = $this->giveVoucher(2);
        $transaction = $this->stripe(3);
        $this->assertSame(-1.5, $this->user->fresh()->balance);

        $this->actingAs(User::factory()->manager()->create());
        Livewire::test(TransactionItem::class, ['transaction' => $transaction])->call('deleteTransaction');

        $this->assertSame(2, $voucher->fresh()->remaining);
        $this->assertSame(0.0, $this->user->fresh()->balance);
    }

    public function test_editing_a_transaction_keeps_used_vouchers_but_adds_no_new_ones()
    {
        $voucher = $this->giveVoucher(3);
        $transaction = $this->stripe(2);
        $this->actingAs(User::factory()->manager()->create());

        // More products are not paid with the rest of the voucher
        Livewire::test(TransactionItem::class, ['transaction' => $transaction])
            ->set('isEditing', true)
            ->dispatch('inputValue', 'item_products', $this->selected(4))
            ->call('editTransaction')->assertHasNoErrors();
        $this->assertSame(3.0, $transaction->fresh()->price);
        $this->assertSame(-3.0, $this->user->fresh()->balance);
        $this->assertSame(1, $voucher->fresh()->remaining);

        // Less products give a part of the voucher back
        Livewire::test(TransactionItem::class, ['transaction' => $transaction->fresh()])
            ->set('isEditing', true)
            ->dispatch('inputValue', 'item_products', $this->selected(1))
            ->call('editTransaction')->assertHasNoErrors();
        $this->assertSame(0.0, $transaction->fresh()->price);
        $this->assertSame(2, $voucher->fresh()->remaining);

        // Another user can't use the voucher
        $otherUser = User::factory()->create();
        Livewire::test(TransactionItem::class, ['transaction' => $transaction->fresh()])
            ->set('isEditing', true)
            ->dispatch('inputValue', 'item_user', $otherUser->id)
            ->call('editTransaction')->assertHasNoErrors();
        $this->assertSame(1.5, $transaction->fresh()->price);
        $this->assertSame(-1.5, $otherUser->fresh()->balance);
        $this->assertSame(0.0, $this->user->fresh()->balance);
        $this->assertSame(3, $voucher->fresh()->remaining);
    }

    public function test_manager_can_change_the_used_vouchers_of_a_transaction()
    {
        $first = $this->giveVoucher(1);
        $transaction = $this->stripe(4, 1);
        $second = $this->giveVoucher(5);
        $this->assertSame(5.5, $transaction->price);
        $this->actingAs(User::factory()->manager()->create());
        $key = 'voucherAmounts.'.$this->beer->id;

        // No more vouchers than products, and only for products with a voucher
        $item = Livewire::test(TransactionItem::class, ['transaction' => $transaction])
            ->set('isEditing', true)
            ->assertSet('voucherAmounts', [$this->beer->id => 1]);
        $item->assertViewHas('maxVoucherAmounts', [$this->beer->id => 4]);
        foreach ([5, -1, 1.5] as $amount) {
            $item->set($key, $amount)->call('editTransaction')->assertHasErrors($key);
        }
        $this->assertSame(5.5, $transaction->fresh()->price);

        // Use more vouchers
        $item->set($key, 3)->call('editTransaction')->assertHasNoErrors()->assertSet('isEditing', false);
        $this->assertSame(2.5, $transaction->fresh()->price);
        $this->assertSame(-2.5, $this->user->fresh()->balance);
        $this->assertSame([0, 3], [$first->fresh()->remaining, $second->fresh()->remaining]);

        // Use no vouchers at all
        $item->set('isEditing', true)->set($key, 0)->call('editTransaction')->assertHasNoErrors();
        $this->assertSame(7.0, $transaction->fresh()->price);
        $this->assertSame(-7.0, $this->user->fresh()->balance);
        $this->assertSame([1, 5], [$first->fresh()->remaining, $second->fresh()->remaining]);
    }

    public function test_used_vouchers_can_be_set_for_another_user()
    {
        $voucher = $this->giveVoucher(2);
        $otherUser = User::factory()->create(['balance' => 0]);
        $otherVoucher = $this->giveVoucher(1, $otherUser);
        $transaction = $this->stripe(2);
        $this->actingAs(User::factory()->manager()->create());

        Livewire::test(TransactionItem::class, ['transaction' => $transaction])
            ->set('isEditing', true)
            ->dispatch('inputValue', 'item_user', null)
            ->dispatch('inputValue', 'item_user', $this->user->id)
            ->assertSet('voucherAmounts', [$this->beer->id => 2])
            ->dispatch('inputValue', 'item_user', $otherUser->id)
            ->assertSet('voucherAmounts', [$this->beer->id => 0])
            ->set('voucherAmounts.'.$this->beer->id, 1)
            ->call('editTransaction')->assertHasNoErrors();

        $this->assertSame(1.5, $transaction->fresh()->price);
        $this->assertSame(-1.5, $otherUser->fresh()->balance);
        $this->assertSame([2, 0], [$voucher->fresh()->remaining, $otherVoucher->fresh()->remaining]);
    }

    public function test_revoked_voucher_can_be_lowered_but_not_used_again()
    {
        $voucher = $this->giveVoucher(3);
        $transaction = $this->stripe(2);
        $voucher->delete();
        $this->actingAs(User::factory()->manager()->create());

        $item = Livewire::test(TransactionItem::class, ['transaction' => $transaction])
            ->set('isEditing', true);
        $item->assertViewHas('maxVoucherAmounts', [$this->beer->id => 2]);
        $item->set('voucherAmounts.'.$this->beer->id, 1)->call('editTransaction')->assertHasNoErrors();
        $this->assertSame(1.5, $transaction->fresh()->price);
        $item->set('isEditing', true)->assertViewHas('maxVoucherAmounts', [$this->beer->id => 1]);
    }

    public function test_editing_one_transaction_does_not_change_the_others_on_the_page()
    {
        $transaction = $this->stripe(1);

        Livewire::test(TransactionItem::class, ['transaction' => $transaction])
            ->dispatch('inputValue', 'item_user', User::factory()->create()->id)
            ->dispatch('inputValue', 'item_products', $this->selected(0, 4))
            ->assertSet('transaction.user_id', $this->user->id)
            ->assertSet('selectedProducts.0.product_id', $this->beer->id);
    }

    public function test_used_up_voucher_can_not_be_revoked()
    {
        $voucher = $this->giveVoucher(2);
        $this->stripe(1);
        $this->actingAs(User::factory()->manager()->create());
        Livewire::test(Item::class, ['voucher' => $voucher])->assertSee(__('admin/vouchers.item.delete'));

        $this->stripe(1);
        $this->actingAs(User::factory()->manager()->create());
        Livewire::test(Item::class, ['voucher' => $voucher])
            ->assertDontSee(__('admin/vouchers.item.delete'))
            ->call('deleteVoucher');
        $this->assertNotSoftDeleted($voucher);
    }

    public function test_revoked_voucher_keeps_past_transactions_free()
    {
        $voucher = $this->giveVoucher(3);
        $transaction = $this->stripe(1);

        $this->actingAs(User::factory()->manager()->create());
        Livewire::test(Item::class, ['voucher' => $voucher])->call('deleteVoucher');
        $this->assertSoftDeleted($voucher);

        Livewire::test(TransactionItem::class, ['transaction' => $transaction])
            ->set('transaction.name', 'Renamed')
            ->call('editTransaction')->assertHasNoErrors();
        $this->assertSame(0.0, $transaction->fresh()->price);

        $this->assertSame(1.5, $this->stripe(1)->price);
    }

    public function test_manager_can_give_and_filter_vouchers()
    {
        $otherUser = User::factory()->create();
        $this->giveVoucher(7, $otherUser, $this->cola);
        $this->actingAs(User::factory()->manager()->create());

        Livewire::test(Crud::class)
            ->call('openCreateVoucher')
            ->assertSet('isCreating', true)
            ->call('createVoucher')
            ->assertHasNoErrors('name')
            ->assertSet('invalidInputs', ['user', 'product'])
            ->assertHasErrors(['voucherUserId', 'voucherProductId'])
            ->dispatch('inputValue', 'user', $this->user->id)
            ->dispatch('inputValue', 'product', $this->beer->id)
            ->set('amount', 0)
            ->call('createVoucher')
            ->assertHasErrors('amount')
            ->set('amount', 4)
            ->set('name', 'Thanks for helping')
            ->call('createVoucher')
            ->assertHasNoErrors()
            ->assertSet('isCreating', false)
            ->assertSee('Thanks for helping')
            ->dispatch('inputValue', 'user_filter', $otherUser->id)
            ->call('search')
            ->assertDontSee('Thanks for helping');

        $this->assertDatabaseHas('vouchers', ['user_id' => $this->user->id, 'product_id' => $this->beer->id, 'amount' => 4, 'name' => 'Thanks for helping']);
    }

    public function test_voucher_shows_when_and_for_which_transactions_it_is_used()
    {
        $voucher = $this->giveVoucher(3);
        $this->travelTo(now()->subDay(), fn () => $this->stripe(2));
        $transaction = Transaction::where('user_id', $this->user->id)->firstOrFail();
        $transaction->name = 'Friday drinks';
        $transaction->save();
        $this->actingAs(User::factory()->manager()->create());

        Livewire::test(Item::class, ['voucher' => $voucher])
            ->assertSee($this->user->name)
            ->assertSee($voucher->created_at->format('Y-m-d H:i'))
            ->assertSeeInOrder(['Friday drinks', $transaction->created_at->format('Y-m-d H:i')])
            ->assertSee(__('admin/vouchers.item.remaining', ['amount' => 1]));
        $this->get(route('admin.transactions.crud', ['query' => 'Friday drinks', 'user_id' => $this->user->id]))
            ->assertOk()->assertSee('Friday drinks');

        // A deleted transaction gives the voucher back
        $transaction->delete();
        Livewire::test(Item::class, ['voucher' => $voucher])
            ->assertDontSee('Friday drinks')
            ->assertSee(__('admin/vouchers.item.unused'));
    }

    public function test_transactions_made_by_a_manager_use_vouchers()
    {
        $voucher = $this->giveVoucher(1);
        $this->actingAs(User::factory()->manager()->create());

        Livewire::test(TransactionsCrud::class)
            ->call('openCreateTransaction')
            ->dispatch('inputValue', 'user', $this->user->id)
            ->dispatch('inputValue', 'products', $this->selected(2))
            ->call('createTransaction')
            ->assertHasNoErrors();

        $this->assertSame(-1.5, $this->user->fresh()->balance);
        $this->assertSame(0, $voucher->fresh()->remaining);
    }

    public function test_api_transactions_use_vouchers()
    {
        $voucher = $this->giveVoucher(2);
        $headers = [
            'X-Api-Key' => ApiKey::firstOrFail()->key,
            'Authorization' => 'Bearer '.$this->user->createToken('test')->plainTextToken,
        ];

        $response = $this->withHeaders($headers)->postJson(route('api.transactions.store'), [
            'name' => 'Api transaction',
            'products' => [['product_id' => $this->beer->id, 'amount' => 3]],
        ])->assertOk()
            ->assertJsonPath('transaction.price', 1.5)
            ->assertJsonPath('transaction.vouchers', [['id' => $voucher->id, 'product_id' => $this->beer->id, 'amount' => 2]]);

        $this->withHeaders($headers)->getJson(route('api.transactions.show', $response->json('transaction.id')))
            ->assertOk()->assertJsonPath('vouchers.0.amount', 2);
        $this->assertSame(-1.5, $this->user->fresh()->balance);
    }

    public function test_api_lists_the_available_vouchers_of_the_user()
    {
        $this->giveVoucher(2);
        $this->giveVoucher(3);
        $this->giveVoucher(1, product: $this->cola);
        $this->giveVoucher(5, User::factory()->create());
        $this->stripe(1);
        $headers = [
            'X-Api-Key' => ApiKey::firstOrFail()->key,
            'Authorization' => 'Bearer '.$this->user->createToken('test')->plainTextToken,
        ];

        $this->withHeaders($headers)->getJson(route('api.users.show_vouchers', $this->user))
            ->assertOk()
            ->assertExactJson(['data' => [
                ['product_id' => $this->beer->id, 'amount' => 4],
                ['product_id' => $this->cola->id, 'amount' => 1],
            ]]);
        $this->withHeaders($headers)->getJson(route('api.users.show_vouchers', User::factory()->create()))
            ->assertForbidden();
    }
}
