<?php

namespace App\Livewire\Kitchen;

use App\Models\Order;
use App\Services\TabBillingService;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Tela de Pedidos — Preparo')]
class KitchenDisplay extends Component
{
    /**
     * @var array<int>
     */
    public array $knownOrderIds = [];

    /**
     * @var array<int>
     */
    public array $highlightedOrderIds = [];

    public bool $initialized = false;

    public function mount(): void
    {
        $this->knownOrderIds = Order::activeForKitchen()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->initialized = true;
    }

    public function startPreparing(int $orderId, TabBillingService $billingService): void
    {
        $order = Order::find($orderId);
        if ($order !== null) {
            $billingService->markOrderPreparing($order);
            $this->highlightedOrderIds = array_values(array_diff($this->highlightedOrderIds, [$orderId]));
        }
    }

    public function finishOrder(int $orderId, TabBillingService $billingService): void
    {
        $order = Order::with('tab.diningTable')->find($orderId);
        if ($order !== null) {
            $tableLabel = $order->tab?->diningTable?->label ?? 'Mesa';
            $billingService->completeOrder($order);

            $this->knownOrderIds = array_values(array_diff($this->knownOrderIds, [$orderId]));
            $this->highlightedOrderIds = array_values(array_diff($this->highlightedOrderIds, [$orderId]));

            $this->dispatch('notify', message: "Pedido #{$orderId} ({$tableLabel}) finalizado e removido da tela!");
        }
    }

    public function render()
    {
        $orders = Order::query()
            ->activeForKitchen()
            ->with(['items', 'tab.diningTable', 'creator'])
            ->get();

        $currentIds = $orders->pluck('id')->map(fn ($id) => (int) $id)->all();

        if ($this->initialized) {
            $newIds = array_values(array_diff($currentIds, $this->knownOrderIds));
            if (! empty($newIds)) {
                $this->highlightedOrderIds = array_values(array_unique(array_merge($this->highlightedOrderIds, $newIds)));
                $this->dispatch('new-order-arrived', count: count($newIds));
            }
        }

        $this->knownOrderIds = $currentIds;

        return view('livewire.kitchen.kitchen-display', [
            'orders' => $orders,
            'pendingCount' => $orders->where('status', Order::STATUS_PENDING)->count(),
            'preparingCount' => $orders->where('status', Order::STATUS_PREPARING)->count(),
        ]);
    }
}
