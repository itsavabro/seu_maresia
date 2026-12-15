<?php

namespace App\Services;

use App\Models\DailyClosing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Tab;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

class DailyClosingService
{
    /**
     * @return array{
     *     closed_tabs: \Illuminate\Database\Eloquent\Collection<int, Tab>,
     *     open_tabs: \Illuminate\Database\Eloquent\Collection<int, Tab>,
     *     closed_revenue: float,
     *     open_revenue: float,
     *     combined_revenue: float,
     *     tables_served_count: int,
     *     orders_count: int
     * }
     */
    public function getShiftOverview(): array
    {
        $allTabs = Tab::query()
            ->with(['diningTable', 'orders.items'])
            ->orderByDesc('opened_at')
            ->get();

        $closedTabs = $allTabs->where('status', Tab::STATUS_CLOSED)->values();
        $openTabs = $allTabs->where('status', Tab::STATUS_OPEN)->values();

        $closedRevenue = round((float) $closedTabs->sum('total_amount'), 2);
        $openRevenue = round((float) $openTabs->sum('total_amount'), 2);

        $tablesServedCount = $allTabs->pluck('dining_table_id')->unique()->count();
        $ordersCount = $allTabs->sum(fn (Tab $tab) => $tab->orders->where('status', '!=', Order::STATUS_CANCELLED)->count());

        return [
            'closed_tabs' => $closedTabs,
            'open_tabs' => $openTabs,
            'closed_revenue' => $closedRevenue,
            'open_revenue' => $openRevenue,
            'combined_revenue' => round($closedRevenue + $openRevenue, 2),
            'tables_served_count' => $tablesServedCount,
            'orders_count' => $ordersCount,
        ];
    }

    public function closeShift(
        string $triggerType = DailyClosing::TRIGGER_MANUAL,
        bool $includeOpenTabs = false,
        ?int $userId = null,
        ?string $executionId = null,
        ?CarbonInterface $beforeCutoff = null
    ): ?DailyClosing {
        if ($executionId !== null && $executionId !== '') {
            $existing = DailyClosing::query()->where('execution_id', $executionId)->first();
            if ($existing !== null) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($triggerType, $includeOpenTabs, $userId, $executionId, $beforeCutoff): ?DailyClosing {
            $query = Tab::query()->with(['diningTable', 'orders.items']);

            if ($beforeCutoff !== null) {
                $query->where('opened_at', '<', $beforeCutoff);
            }

            if (! $includeOpenTabs) {
                $query->where('status', Tab::STATUS_CLOSED);
            }

            $tabs = $query->orderBy('opened_at')->get();

            if ($tabs->isEmpty()) {
                if ($triggerType === DailyClosing::TRIGGER_AUTO) {
                    return null;
                }

                throw new DomainException('Não há comandas fechadas no histórico diário para gerar o PDF e encerrar.');
            }

            $now = now();

            foreach ($tabs as $tab) {
                $tab->recalculateTotal();

                if ($tab->isOpen()) {
                    $tab->orders()
                        ->whereIn('status', [Order::STATUS_PENDING, Order::STATUS_PREPARING])
                        ->update([
                            'status' => Order::STATUS_COMPLETED,
                            'completed_at' => $now,
                        ]);

                    $tab->update([
                        'status' => Tab::STATUS_CLOSED,
                        'closed_at' => $now,
                    ]);
                }
            }

            $tabs->load(['diningTable', 'orders.items']);

            $firstOpenedAt = $tabs->min('opened_at') ?? $now;
            $referenceDate = $firstOpenedAt->copy()->toDateString();

            $totalRevenue = round((float) $tabs->sum('total_amount'), 2);
            $tablesServedCount = $tabs->pluck('dining_table_id')->unique()->count();
            $tabsClosedCount = $tabs->count();

            $ordersCount = 0;
            $itemsQuantitySum = 0;

            $groupedTables = [];

            foreach ($tabs->sortBy(fn (Tab $t) => [$t->diningTable->number ?? 0, $t->opened_at?->timestamp ?? 0]) as $tab) {
                $tableKey = $tab->dining_table_id;
                $tableLabel = $tab->diningTable?->label ?? ('Mesa #'.$tableKey);
                $tableNumber = $tab->diningTable?->number ?? 0;

                if (! isset($groupedTables[$tableKey])) {
                    $groupedTables[$tableKey] = [
                        'table_number' => $tableNumber,
                        'table_label' => $tableLabel,
                        'table_total' => 0.0,
                        'tabs' => [],
                    ];
                }

                $tabItems = [];
                $validOrders = $tab->orders->where('status', '!=', Order::STATUS_CANCELLED);
                $ordersCount += $validOrders->count();

                foreach ($validOrders as $order) {
                    foreach ($order->items as $item) {
                        $itemsQuantitySum += (int) $item->quantity;
                        $tabItems[] = [
                            'item_name' => $item->item_name,
                            'quantity' => (int) $item->quantity,
                            'unit_price' => round((float) $item->unit_price, 2),
                            'subtotal' => round((float) $item->subtotal, 2),
                            'notes' => $item->notes,
                            'launched_at' => $order->launched_at?->format('H:i'),
                        ];
                    }
                }

                $tabTotal = round((float) $tab->total_amount, 2);
                $groupedTables[$tableKey]['table_total'] = round($groupedTables[$tableKey]['table_total'] + $tabTotal, 2);

                $groupedTables[$tableKey]['tabs'][] = [
                    'identifier' => $tab->identifier,
                    'opened_at' => $tab->opened_at?->format('d/m/Y H:i'),
                    'closed_at' => ($tab->closed_at ?? $now)->format('d/m/Y H:i'),
                    'split_count' => (int) $tab->split_count,
                    'per_person' => $tab->amountPerPerson(),
                    'total_amount' => $tabTotal,
                    'items' => $tabItems,
                ];
            }

            $closedByUser = $userId ? User::find($userId) : null;
            $operatorName = $closedByUser?->name
                ?? ($triggerType === DailyClosing::TRIGGER_AUTO ? 'Rotina Automática (06:00)' : 'Equipe Seu Maresia');

            $summaryPayload = [
                'reference_date' => $referenceDate,
                'reference_date_formatted' => $firstOpenedAt->format('d/m/Y'),
                'first_opened_at' => $firstOpenedAt->format('d/m/Y H:i'),
                'closed_at' => $now->format('d/m/Y H:i'),
                'operator_name' => $operatorName,
                'trigger_type' => $triggerType,
                'trigger_label' => $triggerType === DailyClosing::TRIGGER_AUTO
                    ? 'Fechamento Automático de Segurança'
                    : 'Fechamento Manual de Expediente',
                'totals' => [
                    'total_revenue' => $totalRevenue,
                    'tables_served_count' => $tablesServedCount,
                    'tabs_closed_count' => $tabsClosedCount,
                    'orders_count' => $ordersCount,
                    'items_quantity_sum' => $itemsQuantitySum,
                    'average_ticket' => $tabsClosedCount > 0 ? round($totalRevenue / $tabsClosedCount, 2) : 0.0,
                ],
                'tables' => array_values($groupedTables),
            ];

            $logoBase64 = $this->resolveLogoBase64();

            $pdf = Pdf::loadView('pdf.daily-closing', [
                'summary' => $summaryPayload,
                'logoBase64' => $logoBase64,
            ])->setPaper('a4', 'portrait');

            $pdfBinary = $pdf->output();
            $filename = sprintf('fechamento-seu-maresia-%s-%s.pdf', $referenceDate, $now->format('His'));

            $closing = DailyClosing::create([
                'reference_date' => $referenceDate,
                'trigger_type' => $triggerType,
                'execution_id' => $executionId,
                'closed_by' => $closedByUser?->id,
                'tables_served_count' => $tablesServedCount,
                'tabs_closed_count' => $tabsClosedCount,
                'orders_count' => $ordersCount,
                'total_revenue' => $totalRevenue,
                'summary_payload' => $summaryPayload,
                'pdf_base64' => base64_encode($pdfBinary),
                'pdf_filename' => $filename,
                'closed_at' => $now,
            ]);

            // Limpeza do historico temporario diario apos salvar o PDF com seguranca
            $tabIds = $tabs->pluck('id')->all();
            $orderIds = Order::query()->whereIn('tab_id', $tabIds)->pluck('id')->all();

            if (! empty($orderIds)) {
                OrderItem::query()->whereIn('order_id', $orderIds)->delete();
                Order::query()->whereIn('id', $orderIds)->delete();
            }

            Tab::query()->whereIn('id', $tabIds)->delete();

            $this->pruneOldClosings();

            return $closing;
        });
    }

    private function resolveLogoBase64(): ?string
    {
        $logoPath = public_path('images/logo-horizontal.jpg');

        if (! is_file($logoPath)) {
            return null;
        }

        $contents = file_get_contents($logoPath);
        if ($contents === false) {
            return null;
        }

        return 'data:image/jpeg;base64,'.base64_encode($contents);
    }

    private function pruneOldClosings(): void
    {
        $limit = max(5, (int) config('maresia.pdf_retention_limit', 30));

        $idsToKeep = DailyClosing::query()
            ->orderByDesc('closed_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->pluck('id');

        if ($idsToKeep->count() >= $limit) {
            DailyClosing::query()->whereNotIn('id', $idsToKeep)->delete();
        }
    }
}
