<?php

namespace App\Livewire\Menu;

use App\Models\Category;
use App\Models\MenuItem;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Cardápio do Bar')]
class MenuManager extends Component
{
    public string $categoryFilter = 'all';

    // Modal Categoria
    public bool $showCategoryModal = false;

    public ?int $editingCategoryId = null;

    public string $categoryName = '';

    public int $categorySortOrder = 1;

    // Modal Produto
    public bool $showItemModal = false;

    public ?int $editingItemId = null;

    public ?int $itemCategoryId = null;

    public string $itemName = '';

    public string $itemDescription = '';

    public string $itemPrice = '';

    public function openCategoryModal(?int $categoryId = null): void
    {
        $this->resetValidation();
        if ($categoryId !== null) {
            $category = Category::findOrFail($categoryId);
            $this->editingCategoryId = $category->id;
            $this->categoryName = $category->name;
            $this->categorySortOrder = (int) $category->sort_order;
        } else {
            $this->editingCategoryId = null;
            $this->categoryName = '';
            $this->categorySortOrder = ((int) Category::max('sort_order')) + 1;
        }

        $this->showCategoryModal = true;
    }

    public function saveCategory(): void
    {
        $validated = $this->validate([
            'categoryName' => ['required', 'string', 'max:80'],
            'categorySortOrder' => ['required', 'integer', 'min:0', 'max:999'],
        ], [
            'categoryName.required' => 'Informe o nome da categoria.',
        ]);

        if ($this->editingCategoryId !== null) {
            Category::findOrFail($this->editingCategoryId)->update([
                'name' => trim($validated['categoryName']),
                'sort_order' => (int) $validated['categorySortOrder'],
            ]);
            $this->dispatch('notify', message: 'Categoria atualizada!');
        } else {
            Category::create([
                'name' => trim($validated['categoryName']),
                'sort_order' => (int) $validated['categorySortOrder'],
                'is_active' => true,
            ]);
            $this->dispatch('notify', message: 'Nova categoria criada!');
        }

        $this->showCategoryModal = false;
    }

    public function toggleCategory(int $categoryId): void
    {
        $category = Category::findOrFail($categoryId);
        $category->update(['is_active' => ! $category->is_active]);
    }

    public function openItemModal(?int $itemId = null): void
    {
        $this->resetValidation();
        if ($itemId !== null) {
            $item = MenuItem::findOrFail($itemId);
            $this->editingItemId = $item->id;
            $this->itemCategoryId = $item->category_id;
            $this->itemName = $item->name;
            $this->itemDescription = (string) $item->description;
            $this->itemPrice = number_format((float) $item->price, 2, ',', '');
        } else {
            $this->editingItemId = null;
            $this->itemCategoryId = $this->categoryFilter !== 'all'
                ? (int) $this->categoryFilter
                : Category::orderBy('sort_order')->value('id');
            $this->itemName = '';
            $this->itemDescription = '';
            $this->itemPrice = '';
        }

        $this->showItemModal = true;
    }

    public function saveItem(): void
    {
        $this->validate([
            'itemCategoryId' => ['required', 'exists:categories,id'],
            'itemName' => ['required', 'string', 'max:120'],
            'itemDescription' => ['nullable', 'string', 'max:255'],
            'itemPrice' => ['required', 'string'],
        ], [
            'itemCategoryId.required' => 'Escolha uma categoria.',
            'itemName.required' => 'Informe o nome do produto.',
            'itemPrice.required' => 'Informe o preço do produto.',
        ]);

        $cleaned = trim(str_replace(['R$', ' '], '', $this->itemPrice));
        if (str_contains($cleaned, ',')) {
            $cleaned = str_replace('.', '', $cleaned);
            $cleaned = str_replace(',', '.', $cleaned);
        }

        if (! is_numeric($cleaned) || (float) $cleaned < 0) {
            $this->addError('itemPrice', 'Informe um preço válido (ex: 18,90).');

            return;
        }

        $payload = [
            'category_id' => (int) $this->itemCategoryId,
            'name' => trim($this->itemName),
            'description' => trim($this->itemDescription) !== '' ? trim($this->itemDescription) : null,
            'price' => round((float) $cleaned, 2),
        ];

        if ($this->editingItemId !== null) {
            MenuItem::findOrFail($this->editingItemId)->update($payload);
            $this->dispatch('notify', message: 'Produto atualizado no cardápio!');
        } else {
            MenuItem::create($payload + ['is_active' => true]);
            $this->dispatch('notify', message: 'Novo produto adicionado ao cardápio!');
        }

        $this->showItemModal = false;
    }

    public function toggleItem(int $itemId): void
    {
        $item = MenuItem::findOrFail($itemId);
        $item->update(['is_active' => ! $item->is_active]);
    }

    public function render()
    {
        $categories = Category::query()
            ->with(['menuItems'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $visibleCategories = $this->categoryFilter === 'all'
            ? $categories
            : $categories->where('id', (int) $this->categoryFilter)->values();

        return view('livewire.menu.menu-manager', [
            'allCategories' => $categories,
            'visibleCategories' => $visibleCategories,
        ]);
    }
}
