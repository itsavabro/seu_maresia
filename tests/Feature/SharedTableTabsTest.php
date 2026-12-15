<?php

namespace Tests\Feature;

use App\Livewire\Tables\TableDetail;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Tab;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SharedTableTabsTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_table_supports_multiple_tabs_totals_split_and_individual_closing(): void
    {
        $user = User::factory()->create();
        $table = DiningTable::create([
            'number' => 5,
            'label' => 'Mesa 05',
            'is_active' => true,
        ]);

        $category = Category::create([
            'name' => 'Bebidas',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $cerveja = MenuItem::create([
            'category_id' => $category->id,
            'name' => 'Cerveja Original 600ml',
            'price' => 20.00,
            'is_active' => true,
        ]);

        $porcao = MenuItem::create([
            'category_id' => $category->id,
            'name' => 'Camarão ao Alho e Óleo',
            'price' => 70.00,
            'is_active' => true,
        ]);

        $this->actingAs($user);

        // Abre duas comandas independentes na mesma Mesa 05
        Livewire::test(TableDetail::class, ['diningTable' => $table])
            ->set('newTabIdentifier', 'Família Silva')
            ->call('createTab')
            ->set('newTabIdentifier', 'Família Costa')
            ->call('createTab');

        $tabs = Tab::where('dining_table_id', $table->id)->orderBy('id')->get();
        $this->assertCount(2, $tabs);

        $tabSilva = $tabs[0];
        $tabCosta = $tabs[1];

        // Lança pedido para Família Silva: 2x Cerveja (R$ 40,00) + Item Avulso "Caldo Especial" (R$ 20,00) = R$ 60,00
        Livewire::test(TableDetail::class, ['diningTable' => $table])
            ->call('openOrderModal', $tabSilva->id)
            ->call('addMenuItemToCart', $cerveja->id)
            ->call('addMenuItemToCart', $cerveja->id)
            ->set('customItemName', 'Caldo Especial')
            ->set('customItemQuantity', 1)
            ->set('customItemPrice', '20,00')
            ->call('addCustomItemToCart')
            ->call('submitOrder');

        // Lança pedido para Família Costa: 1x Camarão (R$ 70,00) + 1x Cerveja (R$ 20,00) = R$ 90,00
        Livewire::test(TableDetail::class, ['diningTable' => $table])
            ->call('openOrderModal', $tabCosta->id)
            ->call('addMenuItemToCart', $porcao->id)
            ->call('addMenuItemToCart', $cerveja->id)
            ->call('submitOrder');

        $tabSilva->refresh();
        $tabCosta->refresh();

        $this->assertEquals(60.00, (float) $tabSilva->total_amount);
        $this->assertEquals(90.00, (float) $tabCosta->total_amount);
        $this->assertEquals(150.00, $table->fresh()->openTotal());

        // Divide comanda Família Silva por 3 pessoas -> R$ 20,00 / pessoa
        // Divide comanda Família Costa por 2 pessoas -> R$ 45,00 / pessoa
        // Divide Mesa 05 inteira por 5 pessoas -> R$ 30,00 / pessoa
        Livewire::test(TableDetail::class, ['diningTable' => $table])
            ->call('adjustTabSplit', $tabSilva->id, 2) // 1 + 2 = 3
            ->call('adjustTabSplit', $tabCosta->id, 1) // 1 + 1 = 2
            ->call('adjustTableSplit', 4) // 1 + 4 = 5
            ->assertSee('30,00');

        $this->assertEquals(20.00, $tabSilva->fresh()->amountPerPerson());
        $this->assertEquals(45.00, $tabCosta->fresh()->amountPerPerson());

        // Fecha apenas a comanda da Família Silva; Família Costa permanece aberta na Mesa 05
        Livewire::test(TableDetail::class, ['diningTable' => $table])
            ->call('confirmCloseTab', $tabSilva->id)
            ->call('closeConfirmedTab');

        $this->assertEquals(Tab::STATUS_CLOSED, $tabSilva->fresh()->status);
        $this->assertEquals(Tab::STATUS_OPEN, $tabCosta->fresh()->status);
        $this->assertEquals(90.00, $table->fresh()->openTotal());
    }
}
