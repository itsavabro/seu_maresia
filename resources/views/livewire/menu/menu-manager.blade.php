<div>
    <!-- Cabeçalho -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="font-display text-2xl sm:text-3xl font-extrabold text-cafe">Cardápio do Seu Maresia</h1>
            <p class="text-sm text-cafe-muted">Gerencie categorias, preços e disponibilidade rápida dos produtos para lançamento.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <button
                type="button"
                wire:click="openCategoryModal"
                class="px-4 py-2.5 rounded-2xl bg-white border-2 border-creme-dark hover:border-ocre text-cafe text-xs sm:text-sm font-bold transition cursor-pointer"
            >
                + Nova Categoria
            </button>
            <button
                type="button"
                wire:click="openItemModal"
                class="px-4 py-2.5 rounded-2xl bg-ocre hover:bg-ocre-dark text-cafe text-xs sm:text-sm font-extrabold shadow-sm transition cursor-pointer"
            >
                + Novo Produto
            </button>
        </div>
    </div>

    <!-- Filtro de Categorias -->
    <div class="flex items-center gap-2 overflow-x-auto pb-2 mb-6">
        <button
            type="button"
            wire:click="$set('categoryFilter', 'all')"
            class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold shrink-0 cursor-pointer {{ $categoryFilter === 'all' ? 'bg-cafe text-creme' : 'bg-white text-cafe border border-creme-dark' }}"
        >
            Todas as Categorias
        </button>
        @foreach($allCategories as $cat)
            <button
                type="button"
                wire:click="$set('categoryFilter', '{{ $cat->id }}')"
                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold shrink-0 cursor-pointer {{ $categoryFilter === (string) $cat->id ? 'bg-ocre text-cafe' : 'bg-white text-cafe border border-creme-dark' }}"
            >
                {{ $cat->name }} ({{ $cat->menuItems->count() }})
            </button>
        @endforeach
    </div>

    <!-- Lista por Categoria -->
    <div class="space-y-6">
        @forelse($visibleCategories as $category)
            <div wire:key="cat-section-{{ $category->id }}" class="rounded-3xl bg-white border-2 border-creme-dark shadow-xs overflow-hidden">
                <div class="bg-creme/80 border-b border-creme-dark px-5 py-3.5 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <h2 class="font-display text-lg font-extrabold text-cafe">{{ $category->name }}</h2>
                        @if(! $category->is_active)
                            <span class="px-2 py-0.5 rounded-full bg-red-100 text-red-800 text-[10px] font-bold">PAUSADA</span>
                        @endif
                    </div>

                    <div class="flex items-center gap-3 text-xs font-bold">
                        <button
                            type="button"
                            wire:click="openCategoryModal({{ $category->id }})"
                            class="text-cafe hover:underline cursor-pointer"
                        >
                            Editar Categoria
                        </button>
                        <button
                            type="button"
                            wire:click="toggleCategory({{ $category->id }})"
                            class="text-cafe-muted hover:text-cafe cursor-pointer"
                        >
                            {{ $category->is_active ? 'Pausar' : 'Ativar' }}
                        </button>
                    </div>
                </div>

                <div class="divide-y divide-creme-dark">
                    @forelse($category->menuItems as $item)
                        <div wire:key="item-row-{{ $item->id }}" class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ ! $item->is_active ? 'opacity-55 bg-creme/30' : '' }}">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <p class="text-sm font-extrabold text-cafe">{{ $item->name }}</p>
                                    @if(! $item->is_active)
                                        <span class="px-2 py-0.5 rounded-full bg-red-100 text-red-800 text-[10px] font-bold">ESGOTADO</span>
                                    @endif
                                </div>
                                @if($item->description)
                                    <p class="text-xs text-cafe-muted mt-0.5">{{ $item->description }}</p>
                                @endif
                            </div>

                            <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                                <span class="text-sm font-extrabold text-cafe tabular-nums">
                                    {{ $item->formattedPrice() }}
                                </span>
                                <button
                                    type="button"
                                    wire:click="openItemModal({{ $item->id }})"
                                    class="px-3 py-1.5 rounded-xl bg-creme hover:bg-ocre/40 text-cafe text-xs font-bold cursor-pointer"
                                >
                                    Editar
                                </button>
                                <button
                                    type="button"
                                    wire:click="toggleItem({{ $item->id }})"
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold cursor-pointer {{ $item->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-cafe text-creme' }}"
                                >
                                    {{ $item->is_active ? 'Ativo' : 'Reativar' }}
                                </button>
                            </div>
                        </div>
                    @empty
                        <p class="px-5 py-6 text-xs text-cafe-muted">Nenhum produto cadastrado nesta categoria.</p>
                    @endforelse
                </div>
            </div>
        @empty
            <div class="rounded-3xl bg-white border-2 border-dashed border-creme-dark p-10 text-center">
                <p class="text-sm font-bold text-cafe">Nenhuma categoria cadastrada.</p>
            </div>
        @endforelse
    </div>

    <!-- Modal Categoria -->
    @if($showCategoryModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-cafe/60 backdrop-blur-xs">
            <div class="w-full max-w-md rounded-3xl bg-white border-2 border-ocre shadow-2xl p-6">
                <h2 class="font-display text-xl font-extrabold text-cafe mb-4">
                    {{ $editingCategoryId ? 'Editar Categoria' : 'Nova Categoria' }}
                </h2>
                <form wire:submit="saveCategory" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-cafe mb-1">Nome da Categoria</label>
                        <input
                            type="text"
                            wire:model="categoryName"
                            placeholder="Ex: Espetinhos"
                            class="w-full rounded-xl border-2 border-creme-dark bg-creme/50 px-3.5 py-2.5 text-sm font-bold text-cafe focus:border-ocre focus:bg-white focus:outline-none"
                        >
                        @error('categoryName') <p class="text-xs text-red-700 font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-cafe mb-1">Ordem de Exibição</label>
                        <input
                            type="number"
                            wire:model="categorySortOrder"
                            class="w-full rounded-xl border-2 border-creme-dark bg-creme/50 px-3.5 py-2.5 text-sm font-bold text-cafe focus:border-ocre focus:bg-white focus:outline-none"
                        >
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showCategoryModal', false)" class="px-4 py-2.5 rounded-xl bg-creme text-cafe text-sm font-bold cursor-pointer">Cancelar</button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-ocre text-cafe text-sm font-extrabold cursor-pointer">Salvar</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal Produto -->
    @if($showItemModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-cafe/60 backdrop-blur-xs">
            <div class="w-full max-w-md rounded-3xl bg-white border-2 border-ocre shadow-2xl p-6">
                <h2 class="font-display text-xl font-extrabold text-cafe mb-4">
                    {{ $editingItemId ? 'Editar Produto' : 'Novo Produto no Cardápio' }}
                </h2>
                <form wire:submit="saveItem" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-cafe mb-1">Categoria</label>
                        <select
                            wire:model="itemCategoryId"
                            class="w-full rounded-xl border-2 border-creme-dark bg-creme/50 px-3.5 py-2.5 text-sm font-bold text-cafe focus:border-ocre focus:bg-white focus:outline-none"
                        >
                            <option value="">Selecione...</option>
                            @foreach($allCategories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        @error('itemCategoryId') <p class="text-xs text-red-700 font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-cafe mb-1">Nome do Produto</label>
                        <input
                            type="text"
                            wire:model="itemName"
                            placeholder="Ex: Cerveja Original 600ml"
                            class="w-full rounded-xl border-2 border-creme-dark bg-creme/50 px-3.5 py-2.5 text-sm font-bold text-cafe focus:border-ocre focus:bg-white focus:outline-none"
                        >
                        @error('itemName') <p class="text-xs text-red-700 font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-cafe mb-1">Descrição Curta (Opcional)</label>
                        <input
                            type="text"
                            wire:model="itemDescription"
                            placeholder="Ex: Garrafa 600ml bem gelada"
                            class="w-full rounded-xl border-2 border-creme-dark bg-creme/50 px-3.5 py-2.5 text-sm text-cafe focus:border-ocre focus:bg-white focus:outline-none"
                        >
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-cafe mb-1">Preço (R$)</label>
                        <input
                            type="text"
                            wire:model="itemPrice"
                            placeholder="Ex: 18,90"
                            class="w-full rounded-xl border-2 border-creme-dark bg-creme/50 px-3.5 py-2.5 text-sm font-extrabold text-cafe focus:border-ocre focus:bg-white focus:outline-none"
                        >
                        @error('itemPrice') <p class="text-xs text-red-700 font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showItemModal', false)" class="px-4 py-2.5 rounded-xl bg-creme text-cafe text-sm font-bold cursor-pointer">Cancelar</button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-ocre text-cafe text-sm font-extrabold cursor-pointer">Salvar Produto</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
