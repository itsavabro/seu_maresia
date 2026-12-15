<?php

namespace App\Services;

use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Tab;
use DomainException;
use Illuminate\Support\Facades\DB;

class TabBillingService
{
    public function openTab(DiningTable $table, ?string $identifier = null): Tab
    {
        $cleanIdentifier = trim((string) $identifier);

        if ($cleanIdentifier === '') {
            $existingOpenCount = $table->openTabs()->count();
            $cleanIdentifier = $existingOpenCount === 0
                ? 'Comanda Principal'
                : 'Comanda #'.($existingOpenCount + 1);
        }

        return Tab::create([
            'dining_table_id' => $table->id,
            'identifier' => $cleanIdentifier,
            'status' => Tab::STATUS_OPEN,
            'split_count' => 1,
            'total_amount' => 0,
            'opened_at' => now(),
        ]);
    }

    /**
     * @param  array<int, array{menu_item_id?: int|null, item_name?: string, quantity: int, unit_price?: float|string, notes?: string|null}>  $items
     */
    public function launchOrder(Tab $tab, array $items, ?string $notes = null, ?int $userId = null): Order
    {
        if (! $tab->isOpen()) {
            throw new DomainException('Não é possível lançar pedidos em uma comanda já fechada.');
        }

        if (count($items) === 0) {
            throw new DomainException('Adicione ao menos um item para lançar o pedido.');
        }

        return DB::transaction(function () use ($tab, $items, $notes, $userId): Order {
            $order = Order::create([
                'tab_id' => $tab->id,
                'created_by' => $userId,
                'status' => Order::STATUS_PENDING,
                'notes' => trim((string) $notes) !== '' ? trim((string) $notes) : null,
                'launched_at' => now(),
            ]);

            foreach ($items as $rawItem) {
                $quantity = max(1, (int) ($rawItem['quantity'] ?? 1));
                $menuItemId = ! empty($rawItem['menu_item_id']) ? (int) $rawItem['menu_item_id'] : null;

                $itemName = trim((string) ($rawItem['item_name'] ?? ''));
                $unitPrice = isset($rawItem['unit_price']) ? (float) $rawItem['unit_price'] : 0.0;

                if ($menuItemId !== null) {
                    $menuItem = MenuItem::findOrFail($menuItemId);
                    if ($itemName === '') {
                        $itemName = $menuItem->name;
                    }
                    if (! isset($rawItem['unit_price'])) {
                        $unitPrice = (float) $menuItem->price;
                    }
                }

                if ($itemName === '') {
                    throw new DomainException('Todo item do pedido precisa ter uma descrição.');
                }

                if ($unitPrice < 0) {
                    throw new DomainException('O valor unitário do item não pode ser negativo.');
                }

                $subtotal = round($unitPrice * $quantity, 2);
                $itemNotes = trim((string) ($rawItem['notes'] ?? ''));

                OrderItem::create([
                    'order_id' => $order->id,
                    'menu_item_id' => $menuItemId,
                    'item_name' => $itemName,
                    'quantity' => $quantity,
                    'unit_price' => round($unitPrice, 2),
                    'subtotal' => $subtotal,
                    'notes' => $itemNotes !== '' ? $itemNotes : null,
                ]);
            }

            $tab->recalculateTotal();

            return $order->load(['items', 'tab.diningTable']);
        });
    }

    public function removeOrderItem(OrderItem $item): void
    {
        $order = $item->order()->with('tab')->firstOrFail();
        $tab = $order->tab;

        if (! $tab->isOpen()) {
            throw new DomainException('Não é possível remover itens de uma comanda já fechada.');
        }

        DB::transaction(function () use ($item, $order, $tab): void {
            $item->delete();

            if ($order->items()->count() === 0) {
                $order->delete();
            }

            $tab->recalculateTotal();
        });
    }

    public function markOrderPreparing(Order $order): Order
    {
        if ($order->status === Order::STATUS_PENDING) {
            $order->update(['status' => Order::STATUS_PREPARING]);
        }

        return $order->fresh();
    }

    public function completeOrder(Order $order): Order
    {
        $order->update([
            'status' => Order::STATUS_COMPLETED,
            'completed_at' => now(),
        ]);

        return $order->fresh();
    }

    /**
     * @return array{total: float, people: int, per_person: float}
     */
    public function calculateSplit(float $totalAmount, int $people): array
    {
        $safePeople = max(1, min(99, $people));
        $roundedTotal = round($totalAmount, 2);

        return [
            'total' => $roundedTotal,
            'people' => $safePeople,
            'per_person' => round($roundedTotal / $safePeople, 2),
        ];
    }

    public function updateSplitCount(Tab $tab, int $people): Tab
    {
        $safePeople = max(1, min(99, $people));
        $tab->update(['split_count' => $safePeople]);

        return $tab->fresh();
    }

    public function closeTab(Tab $tab, ?int $splitCount = null): Tab
    {
        if (! $tab->isOpen()) {
            return $tab;
        }

        return DB::transaction(function () use ($tab, $splitCount): Tab {
            $tab->recalculateTotal();

            $tab->orders()
                ->whereIn('status', [Order::STATUS_PENDING, Order::STATUS_PREPARING])
                ->update([
                    'status' => Order::STATUS_COMPLETED,
                    'completed_at' => now(),
                ]);

            $tab->update([
                'status' => Tab::STATUS_CLOSED,
                'split_count' => max(1, min(99, $splitCount ?? (int) $tab->split_count)),
                'closed_at' => now(),
            ]);

            return $tab->fresh();
        });
    }

    public function closeAllOpenTabsForTable(DiningTable $table): int
    {
        return DB::transaction(function () use ($table): int {
            $openTabs = $table->openTabs()->get();

            foreach ($openTabs as $tab) {
                $this->closeTab($tab);
            }

            return $openTabs->count();
        });
    }
}
