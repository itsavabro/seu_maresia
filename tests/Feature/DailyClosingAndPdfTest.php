<?php

namespace Tests\Feature;

use App\Livewire\Cashier\DailyHistory;
use App\Models\DailyClosing;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Tab;
use App\Models\User;
use App\Services\TabBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DailyClosingAndPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_closing_generates_valid_pdf_saves_backup_and_cleans_temporary_history(): void
    {
        $user = User::factory()->create(['name' => 'Caixa Seu Maresia']);

        $table1 = DiningTable::create(['number' => 1, 'label' => 'Mesa 01', 'is_active' => true]);
        $table2 = DiningTable::create(['number' => 2, 'label' => 'Mesa 02', 'is_active' => true]);

        $billingService = app(TabBillingService::class);

        $tab1 = $billingService->openTab($table1, 'Família Lima');
        $billingService->launchOrder($tab1, [
            ['item_name' => 'Cerveja Spaten 600ml', 'quantity' => 3, 'unit_price' => 19.50],
        ], null, $user->id);
        $billingService->closeTab($tab1, 2);

        $tab2 = $billingService->openTab($table2, 'Casal Ana');
        $billingService->launchOrder($tab2, [
            ['item_name' => 'Bolinho de Bacalhau', 'quantity' => 1, 'unit_price' => 42.00],
        ], null, $user->id);
        $billingService->closeTab($tab2, 2);

        $this->assertEquals(2, Tab::count());
        $this->assertEquals(2, Order::count());
        $this->assertEquals(2, OrderItem::count());

        $this->actingAs($user);

        // Executa o fechamento do expediente pela tela de Histórico Diário
        Livewire::test(DailyHistory::class)
            ->assertSee('Família Lima')
            ->assertSee('Casal Ana')
            ->assertSee('100,50') // 58,50 + 42,00
            ->call('executeShiftClosing', false);

        // Histórico temporário operacional deve estar 100% limpo
        $this->assertEquals(0, Tab::count());
        $this->assertEquals(0, Order::count());
        $this->assertEquals(0, OrderItem::count());

        // PDF deve estar salvo em daily_closings com o resumo correto
        $closing = DailyClosing::firstOrFail();
        $this->assertEquals(100.50, (float) $closing->total_revenue);
        $this->assertEquals(2, $closing->tables_served_count);
        $this->assertEquals(2, $closing->tabs_closed_count);

        $pdfBinary = $closing->decodedPdf();
        $this->assertStringStartsWith('%PDF-1.', $pdfBinary);

        // Rota de download entrega o PDF válido
        $this->get(route('closings.pdf', $closing))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_internal_vercel_schedule_endpoint_closes_day_idempotently(): void
    {
        config(['maresia.schedule_secret' => 'segredo-teste-maresia']);

        $table = DiningTable::create(['number' => 7, 'label' => 'Mesa 07', 'is_active' => true]);
        $billingService = app(TabBillingService::class);

        $tab = $billingService->openTab($table, 'Mesa Noturna');
        $billingService->launchOrder($tab, [
            ['item_name' => 'Caipirinha Clássica', 'quantity' => 2, 'unit_price' => 22.00],
        ]);

        // Sem header de segredo deve negar acesso
        $this->postJson('/internal/schedules/daily-close')
            ->assertStatus(401);

        // Com header correto e executionId fecha, gera PDF e limpa o dia
        $this->postJson('/internal/schedules/daily-close', [
            'name' => 'daily-close',
            'executionId' => 'exec-12345',
        ], [
            'X-Maresia-Schedule-Secret' => 'segredo-teste-maresia',
            'X-Vercel-Schedule-Execution-Id' => 'exec-12345',
        ])
            ->assertOk()
            ->assertJson(['ok' => true, 'closed' => true]);

        $this->assertEquals(0, Tab::count());
        $this->assertEquals(1, DailyClosing::count());

        // Reenvio com mesmo executionId é idempotente
        $this->postJson('/internal/schedules/daily-close', [
            'name' => 'daily-close',
            'executionId' => 'exec-12345',
        ], [
            'X-Maresia-Schedule-Secret' => 'segredo-teste-maresia',
            'X-Vercel-Schedule-Execution-Id' => 'exec-12345',
        ])
            ->assertOk()
            ->assertJson(['ok' => true, 'closed' => true]);

        $this->assertEquals(1, DailyClosing::count());
    }
}
