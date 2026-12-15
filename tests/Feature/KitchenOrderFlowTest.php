<?php

namespace Tests\Feature;

use App\Livewire\Kitchen\KitchenDisplay;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\User;
use App\Services\TabBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KitchenOrderFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_launched_order_appears_on_kitchen_screen_and_disappears_when_finished(): void
    {
        $user = User::factory()->create();
        $table = DiningTable::create([
            'number' => 3,
            'label' => 'Mesa 03',
            'is_active' => true,
        ]);

        $billingService = app(TabBillingService::class);
        $tab = $billingService->openTab($table, 'Grupo Praia');

        $order = $billingService->launchOrder(
            tab: $tab,
            items: [
                [
                    'item_name' => 'Isca de Tilápia Crocante',
                    'quantity' => 1,
                    'unit_price' => 54.90,
                    'notes' => 'Sem cebola',
                ],
                [
                    'item_name' => 'Chopp Pilsen 400ml',
                    'quantity' => 2,
                    'unit_price' => 12.90,
                    'notes' => null,
                ],
            ],
            notes: 'Caprichar no limão',
            userId: $user->id
        );

        $this->actingAs($user);

        // Pedido aparece na Tela de Pedidos com Mesa, Comanda, Itens e Observacoes
        $kitchenComponent = Livewire::test(KitchenDisplay::class)
            ->assertSee('Mesa 03')
            ->assertSee('Grupo Praia')
            ->assertSee('Isca de Tilápia Crocante')
            ->assertSee('Sem cebola')
            ->assertSee('Caprichar no limão');

        // Marca como em preparo -> continua na tela
        $kitchenComponent->call('startPreparing', $order->id);
        $this->assertEquals(Order::STATUS_PREPARING, $order->fresh()->status);

        // Finaliza o pedido -> sai imediatamente da Tela de Pedidos
        $kitchenComponent
            ->call('finishOrder', $order->id)
            ->assertDontSee('Isca de Tilápia Crocante');

        $this->assertEquals(Order::STATUS_COMPLETED, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->completed_at);
        $this->assertCount(0, Order::activeForKitchen()->get());

        // Mas o valor continua integralmente na comanda do cliente
        $this->assertEquals(80.70, (float) $tab->fresh()->total_amount);
    }
}
