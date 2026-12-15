<?php

namespace App\Livewire\Tables;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\OrderItem;
use App\Models\Tab;
use App\Services\TabBillingService;
use DomainException;
use Livewire\Component;

class TableDetail extends Component
{
    public DiningTable $diningTable;

    // Filtro de comanda ativa no mobile ('all' ou ID da comanda)
    public string $focusedTab = 'all';

    // Divisor do valor total da mesa inteira por X pessoas
    public int $tableSplitCount = 1;

    // Modal / Formulario Nova Comanda
    public bool $showNewTabModal = false;

    public string $newTabIdentifier = '';

    // Edicao de nome de comanda
    public ?int $editingTabId = null;

    public string $editingTabIdentifier = '';

    // Modal Lancamento de Pedido
    public bool $showOrderModal = false;

    public ?int $orderTabId = null;

    public string $selectedCategory = 'all';

    public string $menuSearch = '';

    public string $orderNotes = '';

    /**
     * @var array<string, array{key: string, menu_item_id: int|null, item_name: string, quantity: int, unit_price: float, notes: string}>
     */
    public array $cart = [];

    // Campos de Item Avulso no modal de pedido
    public bool $showCustomItemForm = false;

    public string $customItemName = '';

    public int $customItemQuantity = 1;

    public string $customItemPrice = '';

    public string $customItemNotes = '';

    // Modal Confirmacao de Fechamento de Comanda / Mesa
    public ?int $closingTabId = null;

    public bool $confirmingCloseAllTable = false;

    public function mount(DiningTable $diningTable): void
    {
        $this->diningTable = $diningTable;
    }

    public function adjustTableSplit(int $delta): void
    {
        $this->tableSplitCount = max(1, min(99, $this->tableSplitCount + $delta));
    }

    public function openNewTabModal(): void
    {
        $openCount = $this->diningTable->openTabs()->count();
        $this->newTabIdentifier = $openCount === 0
            ? 'Comanda Principal'
            : 'Grupo '.($openCount + 1);
        $this->resetValidation();
        $this->showNewTabModal = true;
    }

    public function createTab(TabBillingService $billingService): void
    {
        $this->validate([
            'newTabIdentifier' => ['nullable', 'string', 'max:100'],
        ]);

        $tab = $billingService->openTab($this->diningTable, $this->newTabIdentifier);

        $this->showNewTabModal = false;
        $this->newTabIdentifier = '';
        $this->focusedTab = 'all';

        $this->dispatch('notify', message: "Comanda \"{$tab->identifier}\" aberta na {$this->diningTable->label}!");
    }

    public function quickOpenFirstTab(TabBillingService $billingService): void
    {
        $tab = $billingService->openTab($this->diningTable, $this->newTabIdentifier ?: 'Comanda Principal');
        $this->newTabIdentifier = '';
        $this->dispatch('notify', message: "Comanda \"{$tab->identifier}\" aberta!");
    }

    public function startEditingTab(int $tabId): void
    {
        $tab = $this->diningTable->openTabs()->findOrFail($tabId);
        $this->editingTabId = $tab->id;
        $this->editingTabIdentifier = $tab->identifier;
    }

    public function saveTabIdentifier(): void
    {
        if ($this->editingTabId === null) {
            return;
        }

        $this->validate([
            'editingTabIdentifier' => ['required', 'string', 'max:100'],
        ]);

        $tab = $this->diningTable->openTabs()->findOrFail($this->editingTabId);
        $tab->update(['identifier' => trim($this->editingTabIdentifier)]);

        $this->editingTabId = null;
        $this->editingTabIdentifier = '';
        $this->dispatch('notify', message: 'Identificação da comanda atualizada!');
    }

    public function adjustTabSplit(int $tabId, int $delta, TabBillingService $billingService): void
    {
        $tab = $this->diningTable->openTabs()->findOrFail($tabId);
        $billingService->updateSplitCount($tab, ((int) $tab->split_count) + $delta);
    }

    public function openOrderModal(int $tabId): void
    {
        $tab = $this->diningTable->openTabs()->findOrFail($tabId);
        $this->orderTabId = $tab->id;
        $this->selectedCategory = 'all';
        $this->menuSearch = '';
        $this->orderNotes = '';
        $this->cart = [];
        $this->showCustomItemForm = false;
        $this->resetCustomItemFields();
        $this->resetValidation();
        $this->showOrderModal = true;
    }

    public function addMenuItemToCart(int $menuItemId): void
    {
        $menuItem = MenuItem::active()->findOrFail($menuItemId);
        $key = 'menu_'.$menuItem->id;

        if (isset($this->cart[$key])) {
            $this->cart[$key]['quantity']++;
        } else {
            $this->cart[$key] = [
                'key' => $key,
                'menu_item_id' => $menuItem->id,
                'item_name' => $menuItem->name,
                'quantity' => 1,
                'unit_price' => (float) $menuItem->price,
                'notes' => '',
            ];
        }
    }

    public function updateCartQuantity(string $key, int $delta): void
    {
        if (! isset($this->cart[$key])) {
            return;
        }

        $newQty = $this->cart[$key]['quantity'] + $delta;
        if ($newQty <= 0) {
            unset($this->cart[$key]);
        } else {
            $this->cart[$key]['quantity'] = min(99, $newQty);
        }
    }

    public function removeCartItem(string $key): void
    {
        unset($this->cart[$key]);
    }

    public function addCustomItemToCart(): void
    {
        $price = $this->parseBrlPrice($this->customItemPrice);

        if (trim($this->customItemName) === '') {
            $this->addError('customItemName', 'Informe o nome do item avulso.');

            return;
        }

        if ($price === null || $price <= 0) {
            $this->addError('customItemPrice', 'Informe um valor válido maior que zero.');

            return;
        }

        $key = 'custom_'.uniqid();
        $this->cart[$key] = [
            'key' => $key,
            'menu_item_id' => null,
            'item_name' => trim($this->customItemName),
            'quantity' => max(1, min(99, (int) $this->customItemQuantity)),
            'unit_price' => $price,
            'notes' => trim($this->customItemNotes),
        ];

        $this->resetCustomItemFields();
        $this->showCustomItemForm = false;
        $this->resetValidation();
    }

    public function submitOrder(TabBillingService $billingService): void
    {
        if ($this->orderTabId === null) {
            return;
        }

        if (empty($this->cart)) {
            $this->addError('cart', 'Selecione ao menos um item para lançar o pedido.');

            return;
        }

        $tab = $this->diningTable->openTabs()->findOrFail($this->orderTabId);

        try {
            $billingService->launchOrder(
                tab: $tab,
                items: array_values($this->cart),
                notes: $this->orderNotes,
                userId: auth()->id(),
            );

            $this->showOrderModal = false;
            $this->cart = [];
            $this->orderNotes = '';

            $this->dispatch('notify', message: "Pedido enviado para a Tela de Pedidos ({$this->diningTable->label} • {$tab->identifier})!");
        } catch (DomainException $e) {
            $this->dispatch('notify', message: $e->getMessage(), type: 'error');
        }
    }

    public function removeLaunchedItem(int $orderItemId, TabBillingService $billingService): void
    {
        $item = OrderItem::query()
            ->whereHas('order.tab', fn ($q) => $q->where('dining_table_id', $this->diningTable->id))
            ->findOrFail($orderItemId);

        try {
            $billingService->removeOrderItem($item);
            $this->dispatch('notify', message: 'Item removido e valor da comanda atualizado.');
        } catch (DomainException $e) {
            $this->dispatch('notify', message: $e->getMessage(), type: 'error');
        }
    }

    public function confirmCloseTab(int $tabId): void
    {
        $tab = $this->diningTable->openTabs()->findOrFail($tabId);
        $this->closingTabId = $tab->id;
    }

    public function closeConfirmedTab(TabBillingService $billingService): void
    {
        if ($this->closingTabId === null) {
            return;
        }

        $tab = $this->diningTable->openTabs()->findOrFail($this->closingTabId);
        $closed = $billingService->closeTab($tab, (int) $tab->split_count);

        $this->closingTabId = null;
        if ($this->focusedTab === (string) $closed->id) {
            $this->focusedTab = 'all';
        }

        $this->dispatch('notify', message: "Comanda \"{$closed->identifier}\" fechada (R$ ".number_format((float) $closed->total_amount, 2, ',', '.').') e registrada no histórico diário!');
    }

    public function closeAllTableTabs(TabBillingService $billingService): void
    {
        $count = $billingService->closeAllOpenTabsForTable($this->diningTable);
        $this->confirmingCloseAllTable = false;
        $this->focusedTab = 'all';

        $this->dispatch('notify', message: "{$count} comanda(s) da {$this->diningTable->label} encerrada(s) com sucesso!");
    }

    private function resetCustomItemFields(): void
    {
        $this->customItemName = '';
        $this->customItemQuantity = 1;
        $this->customItemPrice = '';
        $this->customItemNotes = '';
    }

    private function parseBrlPrice(string $raw): ?float
    {
        $cleaned = trim(str_replace(['R$', ' '], '', $raw));
        if ($cleaned === '') {
            return null;
        }

        if (str_contains($cleaned, ',')) {
            $cleaned = str_replace('.', '', $cleaned);
            $cleaned = str_replace(',', '.', $cleaned);
        }

        if (! is_numeric($cleaned)) {
            return null;
        }

        return round((float) $cleaned, 2);
    }

    public function render(TabBillingService $billingService)
    {
        $openTabs = $this->diningTable->openTabs()
            ->with(['orders.items'])
            ->get();

        $closedTodayTabs = $this->diningTable->closedTabs()
            ->with(['orders.items'])
            ->get();

        $tableTotal = round((float) $openTabs->sum('total_amount'), 2);
        $tableSplit = $billingService->calculateSplit($tableTotal, $this->tableSplitCount);

        $categories = Category::active()->get();

        $menuItemsQuery = MenuItem::query()
            ->active()
            ->with('category')
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->orderBy('name');

        if ($this->selectedCategory !== 'all') {
            $menuItemsQuery->where('category_id', (int) $this->selectedCategory);
        }

        if (trim($this->menuSearch) !== '') {
            $term = mb_strtolower(trim($this->menuSearch));
            $menuItemsQuery->whereRaw('LOWER(name) LIKE ?', ["%{$term}%"]);
        }

        $menuItems = $menuItemsQuery->get();

        $cartTotal = collect($this->cart)->sum(fn (array $item) => round($item['unit_price'] * $item['quantity'], 2));
        $cartItemsCount = collect($this->cart)->sum('quantity');

        $closingTab = $this->closingTabId
            ? $openTabs->firstWhere('id', $this->closingTabId)
            : null;

        return view('livewire.tables.table-detail', [
            'openTabs' => $openTabs,
            'closedTodayTabs' => $closedTodayTabs,
            'tableTotal' => $tableTotal,
            'tableSplit' => $tableSplit,
            'categories' => $categories,
            'menuItems' => $menuItems,
            'cartTotal' => round((float) $cartTotal, 2),
            'cartItemsCount' => (int) $cartItemsCount,
            'closingTab' => $closingTab,
        ])->title($this->diningTable->label);
    }
}
