<?php

namespace Tests\Feature\Components;

use App\Helpers\SearchHighlight;
use App\Http\Livewire\Components\ProductChooser;
use App\Http\Livewire\Components\ProductsChooser;
use App\Http\Livewire\Components\UserChooser;
use App\Models\Product;
use App\Models\User;
use Livewire;
use Tests\TestCase;

class ChooserSecurityTest extends TestCase
{
    public function test_user_chooser_escapes_highlighted_names()
    {
        User::factory()->create(['firstname' => '<img src=x onerror=alert(1)>', 'lastname' => 'Evil#']);

        Livewire::test(UserChooser::class, ['name' => 'user'])
            ->set('userName', 'Evil#')
            ->assertDontSeeHtml('<img src=x')
            ->assertSeeHtml('&lt;img');
    }

    public function test_search_highlight_does_not_match_inside_html_entities()
    {
        $this->assertSame('<b>M</b>&amp;<b>M</b>&#039;s', SearchHighlight::html("M&M's", 'm'));
        $this->assertSame('Cola&nbsp;<b>Zero</b>', SearchHighlight::html('Cola Zero', 'zero'));
        $this->assertSame('a &lt;b&gt;', SearchHighlight::html('a <b>', ''));
    }

    public function test_product_choosers_escape_highlighted_names()
    {
        Product::factory()->create(['name' => '<script>alert(1)</script> Cola', 'active' => true]);

        Livewire::test(ProductChooser::class, ['name' => 'product'])
            ->set('productName', 'Cola')
            ->assertDontSeeHtml('<script>alert(1)')
            ->assertSeeHtml('&lt;script&gt;');

        Livewire::test(ProductsChooser::class, ['name' => 'products'])
            ->set('productName', 'Cola')
            ->assertDontSeeHtml('<script>alert(1)')
            ->assertSeeHtml('&lt;script&gt;');
    }

    public function test_products_chooser_ignores_unknown_products()
    {
        Livewire::test(ProductsChooser::class, ['name' => 'products'])
            ->call('addProduct', 999999)
            ->call('incrementProductAmount', 999999)
            ->assertHasNoErrors()
            ->assertSet('selectedProducts', fn ($selected) => $selected->isEmpty());
    }
}
