<div wire:poll.10s>
    <!-- Cabeçalho -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="font-display text-2xl sm:text-3xl font-extrabold text-cafe">Salão de Mesas</h1>
            <p class="text-sm text-cafe-muted">Toque em uma mesa para abrir comandas, lançar pedidos ou dividir a conta.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a
                href="{{ route('kitchen.index') }}"
                target="_blank"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-cafe text-creme text-xs sm:text-sm font-bold shadow-sm hover:bg-cafe-light transition"
            >
                <span>Abrir Tela de Pedidos</span>
                @if($activeKitchenCount > 0)
                    <span class="px-2 py-0.5 rounded-full bg-ocre text-cafe text-xs font-extrabold">
                        {{ $activeKitchenCount }}
                    </span>
                @endif
            </a>

            <button
                type="button"
                wire:click="openNewTableModal"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-2xl bg-ocre hover:bg-ocre-dark text-cafe text-xs sm:text-sm font-extrabold shadow-sm transition cursor-pointer"
            >
                <span>+ Nova Mesa</span>
            </button>
        </div>
    </div>

    <!-- Indicadores Rápidos -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
        <div class="rounded-2xl bg-white border-2 border-creme-dark p-4 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-cafe-muted">Mesas Ocupadas</p>
            <p class="mt-1 text-2xl font-extrabold text-cafe tabular-nums">
                {{ $occupiedCount }} <span class="text-sm font-semibold text-cafe-muted">/ {{ $totalTablesCount }}</span>
            </p>
        </div>

        <div class="rounded-2xl bg-white border-2 border-creme-dark p-4 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-cafe-muted">Mesas Livres</p>
            <p class="mt-1 text-2xl font-extrabold text-emerald-700 tabular-nums">{{ $freeCount }}</p>
        </div>

        <div class="rounded-2xl bg-white border-2 border-creme-dark p-4 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-cafe-muted">Comandas Abertas</p>
            <p class="mt-1 text-2xl font-extrabold text-cafe tabular-nums">{{ $openTabsCount }}</p>
        </div>

        <div class="rounded-2xl bg-cafe text-creme border-2 border-cafe p-4 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-pessego">Consumo em Aberto</p>
            <p class="mt-1 text-2xl font-extrabold text-ocre tabular-nums">
                R$ {{ number_format($openRevenue, 2, ',', '.') }}
            </p>
        </div>
    </div>

    <!-- Filtros -->
    <div class="flex items-center gap-2 mb-5 overflow-x-auto pb-1">
        <button
            type="button"
            wire:click="$set('filter', 'all')"
            class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer shrink-0 {{ $filter === 'all' ? 'bg-cafe text-creme shadow-xs' : 'bg-white text-cafe border border-creme-dark hover:border-ocre' }}"
        >
            Todas ({{ $totalTablesCount }})
        </button>
        <button
            type="button"
            wire:click="$set('filter', 'occupied')"
            class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer shrink-0 {{ $filter === 'occupied' ? 'bg-ocre text-cafe shadow-xs' : 'bg-white text-cafe border border-creme-dark hover:border-ocre' }}"
        >
            Ocupadas ({{ $occupiedCount }})
        </button>
        <button
            type="button"
            wire:click="$set('filter', 'free')"
            class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer shrink-0 {{ $filter === 'free' ? 'bg-emerald-700 text-white shadow-xs' : 'bg-white text-cafe border border-creme-dark hover:border-ocre' }}"
        >
            Livres ({{ $freeCount }})
        </button>
    </div>

    <!-- Grid de Mesas -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3.5 sm:gap-4">
        @forelse($tables as $table)
            @php
                $openTabs = $table->openTabs;
                $isOccupied = $openTabs->isNotEmpty();
                $tabsCount = $openTabs->count();
                $tableTotal = $table->openTotal();
                $pendingInKitchen = $openTabs->sum(fn ($tab) => $tab->orders->count());
            @endphp

            <a
                href="{{ route('tables.show', $table) }}"
                class="group relative flex flex-col justify-between rounded-2xl p-4 transition duration-150 shadow-xs hover:shadow-md active:scale-[0.99] {{ $isOccupied ? 'bg-white border-2 border-ocre ring-1 ring-ocre/30' : 'bg-white/80 border-2 border-creme-dark hover:border-ocre/70' }}"
            >
                <div>
                    <div class="flex items-start justify-between gap-2 mb-2.5">
                        <span class="font-display text-lg sm:text-xl font-extrabold text-cafe group-hover:text-cafe-light">
                            {{ $table->label }}
                        </span>

                        @if($isOccupied)
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-ocre text-cafe shrink-0">
                                OCUPADA
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 shrink-0">
                                LIVRE
                            </span>
                        @endif
                    </div>

                    @if($isOccupied)
                        <div class="flex flex-wrap items-center gap-1.5 mb-3">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-bold {{ $tabsCount > 1 ? 'bg-pessego text-cafe' : 'bg-creme text-cafe-light' }}">
                                {{ $tabsCount }} {{ $tabsCount === 1 ? 'comanda' : 'comandas' }}
                            </span>

                            @if($pendingInKitchen > 0)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[11px] font-bold bg-cafe text-ocre">
                                    {{ $pendingInKitchen }} em preparo
                                </span>
                            @endif
                        </div>

                        <div class="space-y-1 mb-3">
                            @foreach($openTabs->take(3) as $tab)
                                <div class="flex items-center justify-between text-xs text-cafe-light bg-creme/70 rounded-lg px-2 py-1">
                                    <span class="font-semibold truncate pr-2">{{ $tab->identifier }}</span>
                                    <span class="font-bold tabular-nums shrink-0">R$ {{ number_format((float) $tab->total_amount, 2, ',', '.') }}</span>
                                </div>
                            @endforeach
                            @if($tabsCount > 3)
                                <p class="text-[11px] font-semibold text-cafe-muted pl-1">+ {{ $tabsCount - 3 }} outra(s) comanda(s)</p>
                            @endif
                        </div>
                    @else
                        <p class="text-xs text-cafe-muted my-4">
                            Disponível — toque para abrir comanda.
                        </p>
                    @endif
                </div>

                <div class="pt-2.5 border-t border-creme-dark flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-cafe-muted">Total Mesa</span>
                    <span class="text-base sm:text-lg font-extrabold tabular-nums {{ $isOccupied ? 'text-cafe' : 'text-cafe-muted/60' }}">
                        R$ {{ number_format($tableTotal, 2, ',', '.') }}
                    </span>
                </div>
            </a>
        @empty
            <div class="col-span-full rounded-3xl bg-white border-2 border-dashed border-creme-dark p-10 text-center">
                <p class="text-base font-bold text-cafe">Nenhuma mesa encontrada para este filtro.</p>
            </div>
        @endforelse
    </div>

    <!-- Modal Nova Mesa -->
    @if($showNewTableModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-cafe/60 backdrop-blur-xs">
            <div class="w-full max-w-md rounded-3xl bg-white border-2 border-ocre shadow-2xl p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-display text-xl font-extrabold text-cafe">Adicionar Nova Mesa</h2>
                    <button type="button" wire:click="$set('showNewTableModal', false)" class="text-cafe-muted hover:text-cafe font-bold text-lg cursor-pointer">✕</button>
                </div>

                <form wire:submit="createTable" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-cafe mb-1">Número da Mesa</label>
                        <input
                            type="number"
                            min="1"
                            max="999"
                            wire:model.live="newTableNumber"
                            class="w-full rounded-xl border-2 border-creme-dark bg-creme/50 px-3.5 py-2.5 text-sm font-bold text-cafe focus:border-ocre focus:bg-white focus:outline-none"
                        >
                        @error('newTableNumber')
                            <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-cafe mb-1">Identificação / Local</label>
                        <input
                            type="text"
                            wire:model="newTableLabel"
                            placeholder="Ex: Mesa 13 ou Varanda 02"
                            class="w-full rounded-xl border-2 border-creme-dark bg-creme/50 px-3.5 py-2.5 text-sm font-semibold text-cafe focus:border-ocre focus:bg-white focus:outline-none"
                        >
                        @error('newTableLabel')
                            <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button
                            type="button"
                            wire:click="$set('showNewTableModal', false)"
                            class="px-4 py-2.5 rounded-xl bg-creme text-cafe text-sm font-bold hover:bg-creme-dark cursor-pointer"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            class="px-5 py-2.5 rounded-xl bg-ocre hover:bg-ocre-dark text-cafe text-sm font-extrabold shadow-sm cursor-pointer"
                        >
                            Salvar Mesa
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
