<?php

namespace App\Livewire\Tables;

use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Tab;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Mesas & Comandas')]
class TablesBoard extends Component
{
    public string $filter = 'all'; // all | occupied | free

    public bool $showNewTableModal = false;

    public int $newTableNumber = 13;

    public string $newTableLabel = '';

    public function openNewTableModal(): void
    {
        $nextNumber = ((int) DiningTable::max('number')) + 1;
        $this->newTableNumber = max(1, $nextNumber);
        $this->newTableLabel = sprintf('Mesa %02d', $this->newTableNumber);
        $this->resetValidation();
        $this->showNewTableModal = true;
    }

    public function updatedNewTableNumber($value): void
    {
        $num = (int) $value;
        if ($num > 0) {
            $this->newTableLabel = sprintf('Mesa %02d', $num);
        }
    }

    public function createTable(): void
    {
        $validated = $this->validate([
            'newTableNumber' => ['required', 'integer', 'min:1', 'max:999', 'unique:dining_tables,number'],
            'newTableLabel' => ['required', 'string', 'max:80'],
        ], [
            'newTableNumber.unique' => 'Já existe uma mesa cadastrada com esse número.',
            'newTableNumber.required' => 'Informe o número da mesa.',
            'newTableLabel.required' => 'Informe o nome/identificação da mesa.',
        ]);

        DiningTable::create([
            'number' => (int) $validated['newTableNumber'],
            'label' => trim($validated['newTableLabel']),
            'is_active' => true,
        ]);

        $this->showNewTableModal = false;
        $this->dispatch('notify', message: 'Nova mesa adicionada ao salão!');
    }

    public function render()
    {
        $allTables = DiningTable::query()
            ->active()
            ->with(['openTabs.orders' => function ($query) {
                $query->whereIn('status', [Order::STATUS_PENDING, Order::STATUS_PREPARING]);
            }])
            ->orderBy('number')
            ->get();

        $occupiedCount = $allTables->filter(fn (DiningTable $t) => $t->openTabs->isNotEmpty())->count();
        $freeCount = $allTables->count() - $occupiedCount;
        $openTabsCount = $allTables->sum(fn (DiningTable $t) => $t->openTabs->count());
        $openRevenue = round((float) Tab::open()->sum('total_amount'), 2);
        $activeKitchenCount = Order::activeForKitchen()->count();

        $filteredTables = match ($this->filter) {
            'occupied' => $allTables->filter(fn (DiningTable $t) => $t->openTabs->isNotEmpty())->values(),
            'free' => $allTables->filter(fn (DiningTable $t) => $t->openTabs->isEmpty())->values(),
            default => $allTables,
        };

        return view('livewire.tables.tables-board', [
            'tables' => $filteredTables,
            'totalTablesCount' => $allTables->count(),
            'occupiedCount' => $occupiedCount,
            'freeCount' => $freeCount,
            'openTabsCount' => $openTabsCount,
            'openRevenue' => $openRevenue,
            'activeKitchenCount' => $activeKitchenCount,
        ]);
    }
}
