<div>
    <!-- Barra Superior -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div class="flex items-center gap-3">
            <a
                href="{{ route('tables.index') }}"
                class="inline-flex items-center justify-center h-10 w-10 rounded-xl bg-white border-2 border-creme-dark text-cafe hover:border-ocre transition shrink-0"
                title="Voltar ao Salão"
            >
                ←
            </a>
            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="font-display text-2xl sm:text-3xl font-extrabold text-cafe">
                        {{ $diningTable->label }}
                    </h1>
                    @if($openTabs->isNotEmpty())
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-ocre text-cafe">
                            {{ $openTabs->count() }} {{ $openTabs->count() === 1 ? 'comanda aberta' : 'comandas abertas' }}
                        </span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                            MESA LIVRE
                        </span>
                    @endif
                </div>
                <p class="text-xs sm:text-sm text-cafe-muted">
                    Abra múltiplas comandas para grupos/famílias na mesma mesa e divida a conta facilmente.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($openTabs->count() > 1)
                <button
                    type="button"
                    wire:click="$set('confirmingCloseAllTable', true)"
                    class="px-3.5 py-2.5 rounded-2xl bg-white border-2 border-cafe/20 hover:border-cafe text-cafe text-xs sm:text-sm font-bold transition cursor-pointer"
                >
                    Fechar Mesa Inteira
                </button>
            @endif

            <button
                type="button"
                wire:click="openNewTabModal"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-2xl bg-ocre hover:bg-ocre-dark text-cafe text-xs sm:text-sm font-extrabold shadow-sm transition cursor-pointer"
            >
                <span>+ Nova Comanda nesta Mesa</span>
            </button>
        </div>
    </div>

    @if($openTabs->isEmpty())
        <!-- Estado Mesa Livre -->
        <div class="rounded-3xl bg-white border-2 border-creme-dark p-7 sm:p-10 text-center max-w-xl mx-auto shadow-xs my-6">
            <img src="{{ asset('images/logo-icon.jpg') }}" alt="Seu Maresia" class="h-20 w-20 rounded-full mx-auto mb-4 border-2 border-ocre object-cover">
            <h2 class="font-display text-xl font-extrabold text-cafe mb-1">{{ $diningTable->label }} está livre</h2>
            <p class="text-sm text-cafe-muted mb-6">
                Abra a primeira comanda informando o nome do cliente/família ou use a identificação padrão.
            </p>

            <form wire:submit="quickOpenFirstTab" class="flex flex-col sm:flex-row gap-2.5 max-w-md mx-auto">
                <input
                    type="text"
                    wire:model="newTabIdentifier"
                    placeholder="Ex: Família Silva (ou deixe em branco)"
                    class="flex-1 rounded-2xl border-2 border-creme-dark bg-creme/60 px-4 py-3 text-sm font-semibold text-cafe placeholder:text-cafe-muted/60 focus:border-ocre focus:bg-white focus:outline-none"
                >
                <button
                    type="submit"
                    class="px-6 py-3 rounded-2xl bg-ocre hover:bg-ocre-dark text-cafe text-sm font-extrabold shadow-sm transition cursor-pointer shrink-0"
                >
                    Abrir Comanda
                </button>
            </form>
        </div>
    @else
        <!-- Card Superior: Resumo Geral da Mesa & Divisão da Mesa por X Pessoas -->
        <div class="rounded-3xl bg-cafe text-creme p-5 sm:p-6 shadow-lg mb-6">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-center">
                <div class="lg:col-span-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-pessego">Valor Total da {{ $diningTable->label }} (Comandas Abertas)</p>
                    <p class="font-display text-3xl sm:text-4xl font-extrabold text-ocre tabular-nums mt-1">
                        R$ {{ number_format($tableTotal, 2, ',', '.') }}
                    </p>
                    <p class="text-xs text-creme/80 mt-1">
                        Soma de {{ $openTabs->count() }} {{ $openTabs->count() === 1 ? 'comanda ativa' : 'comandas ativas compartilhando esta mesa' }}
                    </p>
                </div>

                <div class="lg:col-span-7 rounded-2xl bg-cafe-light/80 border border-creme/15 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-creme/80 mb-1.5">
                            Dividir Total da Mesa por Pessoas
                        </p>
                        <div class="inline-flex items-center gap-2 bg-cafe rounded-xl p-1 border border-creme/15">
                            <button
                                type="button"
                                wire:click="adjustTableSplit(-1)"
                                class="h-9 w-9 rounded-lg bg-cafe-light hover:bg-ocre hover:text-cafe text-creme font-extrabold text-lg flex items-center justify-center transition cursor-pointer"
                            >
                                −
                            </button>
                            <span class="min-w-16 text-center text-sm font-extrabold text-creme tabular-nums">
                                {{ $tableSplit['people'] }} {{ $tableSplit['people'] === 1 ? 'pessoa' : 'pessoas' }}
                            </span>
                            <button
                                type="button"
                                wire:click="adjustTableSplit(1)"
                                class="h-9 w-9 rounded-lg bg-cafe-light hover:bg-ocre hover:text-cafe text-creme font-extrabold text-lg flex items-center justify-center transition cursor-pointer"
                            >
                                +
                            </button>
                        </div>
                    </div>

                    <div class="sm:text-right">
                        <p class="text-xs text-pessego font-semibold">Valor por pessoa (mesa toda)</p>
                        <p class="text-2xl font-extrabold text-creme tabular-nums">
                            R$ {{ number_format($tableSplit['per_person'], 2, ',', '.') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Seletor rápido de comanda quando a mesa é compartilhada -->
        @if($openTabs->count() > 1)
            <div class="flex items-center gap-2 overflow-x-auto pb-2 mb-4">
                <button
                    type="button"
                    wire:click="$set('focusedTab', 'all')"
                    class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer shrink-0 {{ $focusedTab === 'all' ? 'bg-cafe text-creme' : 'bg-white text-cafe border border-creme-dark' }}"
                >
                    Todas as Comandas ({{ $openTabs->count() }})
                </button>
                @foreach($openTabs as $switchTab)
                    <button
                        type="button"
                        wire:click="$set('focusedTab', '{{ $switchTab->id }}')"
                        class="px-3.5 py-2 rounded-xl text-xs font-bold transition cursor-pointer shrink-0 {{ $focusedTab === (string) $switchTab->id ? 'bg-ocre text-cafe shadow-xs' : 'bg-white text-cafe border border-creme-dark' }}"
                    >
                        {{ $switchTab->identifier }} • R$ {{ number_format((float) $switchTab->total_amount, 2, ',', '.') }}
                    </button>
                @endforeach
            </div>
        @endif

        <!-- Grid de Comandas Abertas -->
        <div class="grid grid-cols-1 {{ $openTabs->count() > 1 && $focusedTab === 'all' ? 'xl:grid-cols-2' : '' }} gap-5">
            @foreach($openTabs as $tab)
                @continue($focusedTab !== 'all' && $focusedTab !== (string) $tab->id)

                <div wire:key="tab-card-{{ $tab->id }}" class="rounded-3xl bg-white border-2 border-ocre/80 shadow-sm overflow-hidden flex flex-col justify-between">
                    <div>
                        <!-- Cabeçalho da Comanda -->
                        <div class="bg-creme/80 border-b border-creme-dark px-5 py-4 flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                @if($editingTabId === $tab->id)
                                    <form wire:submit="saveTabIdentifier" class="flex items-center gap-2">
                                        <input
                                            type="text"
                                            wire:model="editingTabIdentifier"
                                            class="w-full max-w-[220px] rounded-xl border-2 border-ocre bg-white px-3 py-1.5 text-sm font-bold text-cafe focus:outline-none"
                                        >
                                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-cafe text-creme text-xs font-bold cursor-pointer">Salvar</button>
                                        <button type="button" wire:click="$set('editingTabId', null)" class="text-xs font-bold text-cafe-muted cursor-pointer">Cancelar</button>
                                    </form>
                                @else
                                    <div class="flex items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-lg bg-pessego/70 text-cafe text-[11px] font-extrabold uppercase">
                                            Comanda
                                        </span>
                                        <h2 class="font-display text-lg sm:text-xl font-extrabold text-cafe truncate">
                                            {{ $tab->identifier }}
                                        </h2>
                                        <button
                                            type="button"
                                            wire:click="startEditingTab({{ $tab->id }})"
                                            class="text-xs font-semibold text-cafe-muted hover:text-cafe underline cursor-pointer"
                                        >
                                            renomear
                                        </button>
                                    </div>
                                    <p class="text-xs text-cafe-muted mt-0.5">
                                        Aberta às {{ $tab->opened_at?->format('H:i') }}
                                    </p>
                                @endif
                            </div>

                            <button
                                type="button"
                                wire:click="openOrderModal({{ $tab->id }})"
                                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-2xl bg-ocre hover:bg-ocre-dark text-cafe text-xs sm:text-sm font-extrabold shadow-xs transition cursor-pointer shrink-0"
                            >
                                <span>+ Lançar Pedido</span>
                            </button>
                        </div>

                        <!-- Lista de Itens Consumidos na Comanda -->
                        <div class="p-5">
                            @php
                                $allOrders = $tab->orders->where('status', '!=', \App\Models\Order::STATUS_CANCELLED);
                                $hasItems = $allOrders->sum(fn ($o) => $o->items->count()) > 0;
                            @endphp

                            @if(! $hasItems)
                                <div class="rounded-2xl bg-creme/50 border border-dashed border-creme-dark py-8 px-4 text-center">
                                    <p class="text-sm font-semibold text-cafe-muted">Nenhum pedido lançado nesta comanda ainda.</p>
                                    <button
                                        type="button"
                                        wire:click="openOrderModal({{ $tab->id }})"
                                        class="mt-3 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-cafe text-creme text-xs font-bold hover:bg-cafe-light transition cursor-pointer"
                                    >
                                        Lançar Primeiro Pedido
                                    </button>
                                </div>
                            @else
                                <div class="divide-y divide-creme-dark">
                                    @foreach($allOrders as $order)
                                        @foreach($order->items as $item)
                                            <div wire:key="order-item-{{ $item->id }}" class="py-2.5 flex items-start justify-between gap-3">
                                                <div class="min-w-0">
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-md bg-creme-dark text-cafe text-xs font-extrabold tabular-nums">
                                                            {{ $item->quantity }}x
                                                        </span>
                                                        <span class="text-sm font-bold text-cafe">
                                                            {{ $item->item_name }}
                                                        </span>
                                                        @if($order->status === \App\Models\Order::STATUS_PENDING)
                                                            <span class="px-2 py-0.5 rounded-full bg-pessego/60 text-cafe text-[10px] font-extrabold">
                                                                Na Tela de Pedidos
                                                            </span>
                                                        @elseif($order->status === \App\Models\Order::STATUS_PREPARING)
                                                            <span class="px-2 py-0.5 rounded-full bg-ocre/50 text-cafe text-[10px] font-extrabold">
                                                                Preparando
                                                            </span>
                                                        @else
                                                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">
                                                                Finalizado
                                                            </span>
                                                        @endif
                                                    </div>

                                                    <p class="text-xs text-cafe-muted mt-0.5 tabular-nums">
                                                        Unit.: R$ {{ number_format((float) $item->unit_price, 2, ',', '.') }}
                                                        • Lançado às {{ $order->launched_at?->format('H:i') }}
                                                        @if($item->notes)
                                                            <span class="text-cafe font-semibold"> • Obs: {{ $item->notes }}</span>
                                                        @endif
                                                    </p>
                                                </div>

                                                <div class="flex items-center gap-2.5 shrink-0">
                                                    <span class="text-sm font-extrabold text-cafe tabular-nums">
                                                        R$ {{ number_format((float) $item->subtotal, 2, ',', '.') }}
                                                    </span>
                                                    <button
                                                        type="button"
                                                        wire:click="removeLaunchedItem({{ $item->id }})"
                                                        wire:confirm="Remover este item da comanda?"
                                                        title="Remover item lançado por engano"
                                                        class="h-7 w-7 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 text-xs font-bold flex items-center justify-center transition cursor-pointer"
                                                    >
                                                        ✕
                                                    </button>
                                                </div>
                                            </div>
                                        @endforeach
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Rodapé da Comanda: Total + Divisão por X Pessoas + Fechar Comanda -->
                    <div class="bg-creme border-t-2 border-creme-dark p-5 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-cafe-muted">Total da Comanda</p>
                                <p class="font-display text-2xl font-extrabold text-cafe tabular-nums">
                                    R$ {{ number_format((float) $tab->total_amount, 2, ',', '.') }}
                                </p>
                            </div>

                            <div class="flex items-center gap-3 bg-white rounded-2xl border border-creme-dark px-3.5 py-2">
                                <div>
                                    <span class="block text-[10px] font-bold uppercase tracking-wider text-cafe-muted">Dividir por</span>
                                    <div class="flex items-center gap-1.5 mt-0.5">
                                        <button
                                            type="button"
                                            wire:click="adjustTabSplit({{ $tab->id }}, -1)"
                                            class="h-7 w-7 rounded-lg bg-creme hover:bg-ocre text-cafe font-extrabold flex items-center justify-center cursor-pointer"
                                        >
                                            −
                                        </button>
                                        <span class="min-w-14 text-center text-xs font-extrabold text-cafe tabular-nums">
                                            {{ $tab->split_count }} {{ $tab->split_count === 1 ? 'pessoa' : 'pessoas' }}
                                        </span>
                                        <button
                                            type="button"
                                            wire:click="adjustTabSplit({{ $tab->id }}, 1)"
                                            class="h-7 w-7 rounded-lg bg-creme hover:bg-ocre text-cafe font-extrabold flex items-center justify-center cursor-pointer"
                                        >
                                            +
                                        </button>
                                    </div>
                                </div>

                                <div class="border-l border-creme-dark pl-3 text-right">
                                    <span class="block text-[10px] font-bold uppercase tracking-wider text-cafe-muted">Cada um paga</span>
                                    <span class="text-base font-extrabold text-cafe tabular-nums">
                                        R$ {{ number_format($tab->amountPerPerson(), 2, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <button
                            type="button"
                            wire:click="confirmCloseTab({{ $tab->id }})"
                            class="w-full py-3 px-4 rounded-2xl bg-cafe hover:bg-cafe-light text-creme text-sm font-extrabold shadow-xs transition flex items-center justify-center gap-2 cursor-pointer"
                        >
                            <span>Fechar Comanda "{{ $tab->identifier }}"</span>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Histórico de Comandas Já Fechadas Hoje Nesta Mesa -->
    @if($closedTodayTabs->isNotEmpty())
        <div class="mt-8 rounded-3xl bg-white/80 border border-creme-dark p-5">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-cafe-muted mb-3">
                Comandas já fechadas hoje na {{ $diningTable->label }} ({{ $closedTodayTabs->count() }})
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($closedTodayTabs as $closedTab)
                    <div class="rounded-2xl bg-creme/60 border border-creme-dark px-4 py-3 flex items-center justify-between">
                        <div>
                            <p class="text-sm font-bold text-cafe">{{ $closedTab->identifier }}</p>
                            <p class="text-xs text-cafe-muted">
                                Fechada às {{ $closedTab->closed_at?->format('H:i') }}
                                @if($closedTab->split_count > 1)
                                    • {{ $closedTab->split_count }}x R$ {{ number_format($closedTab->amountPerPerson(), 2, ',', '.') }}
                                @endif
                            </p>
                        </div>
                        <span class="text-sm font-extrabold text-cafe tabular-nums">
                            R$ {{ number_format((float) $closedTab->total_amount, 2, ',', '.') }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Modal: Abrir Nova Comanda Compartilhada -->
    @if($showNewTabModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-cafe/60 backdrop-blur-xs">
            <div class="w-full max-w-md rounded-3xl bg-white border-2 border-ocre shadow-2xl p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-display text-xl font-extrabold text-cafe">Nova Comanda — {{ $diningTable->label }}</h2>
                    <button type="button" wire:click="$set('showNewTabModal', false)" class="text-cafe-muted hover:text-cafe font-bold text-lg cursor-pointer">✕</button>
                </div>

                <p class="text-xs text-cafe-muted mb-4">
                    Ideal para mesas compartilhadas entre famílias ou grupos diferentes. Cada comanda terá seu próprio cálculo e divisão.
                </p>

                <form wire:submit="createTab" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-cafe mb-1.5">
                            Nome da Família / Cliente / Grupo
                        </label>
                        <input
                            type="text"
                            wire:model="newTabIdentifier"
                            placeholder="Ex: Família Oliveira, João, Grupo Varanda"
                            class="w-full rounded-xl border-2 border-creme-dark bg-creme/50 px-3.5 py-3 text-sm font-bold text-cafe focus:border-ocre focus:bg-white focus:outline-none"
                        >
                        <div class="flex flex-wrap gap-1.5 mt-2">
                            @foreach(['Comanda Principal', 'Família 1', 'Família 2', 'Grupo Amigos'] as $suggestion)
                                <button
                                    type="button"
                                    wire:click="$set('newTabIdentifier', '{{ $suggestion }}')"
                                    class="px-2.5 py-1 rounded-lg bg-creme hover:bg-pessego/60 text-cafe text-xs font-semibold cursor-pointer"
                                >
                                    {{ $suggestion }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button
                            type="button"
                            wire:click="$set('showNewTabModal', false)"
                            class="px-4 py-2.5 rounded-xl bg-creme text-cafe text-sm font-bold cursor-pointer"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            class="px-5 py-2.5 rounded-xl bg-ocre hover:bg-ocre-dark text-cafe text-sm font-extrabold shadow-sm cursor-pointer"
                        >
                            Abrir Comanda
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal: Lançar Pedido (Mobile Bottom-Sheet / Desktop Modal Amplo) -->
    @if($showOrderModal)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-cafe/65 backdrop-blur-xs">
            <div class="w-full max-w-4xl max-h-[92vh] rounded-t-3xl sm:rounded-3xl bg-creme border-2 border-ocre shadow-2xl flex flex-col overflow-hidden">
                <!-- Topo Modal -->
                <div class="bg-cafe text-creme px-5 py-4 flex items-center justify-between gap-3 shrink-0">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-ocre">Lançamento de Pedido • {{ $diningTable->label }}</p>
                        @if($openTabs->count() > 1)
                            <div class="flex items-center gap-2 mt-1">
                                <span class="text-xs text-creme/80">Comanda:</span>
                                <select
                                    wire:model.live="orderTabId"
                                    class="rounded-lg bg-cafe-light border border-ocre/60 text-creme text-xs font-bold px-2.5 py-1 focus:outline-none"
                                >
                                    @foreach($openTabs as $optTab)
                                        <option value="{{ $optTab->id }}">{{ $optTab->identifier }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <h2 class="font-display text-lg font-extrabold text-creme">
                                Comanda: {{ $openTabs->firstWhere('id', $orderTabId)?->identifier }}
                            </h2>
                        @endif
                    </div>

                    <button
                        type="button"
                        wire:click="$set('showOrderModal', false)"
                        class="h-9 w-9 rounded-xl bg-cafe-light text-creme hover:bg-ocre hover:text-cafe font-bold flex items-center justify-center cursor-pointer"
                    >
                        ✕
                    </button>
                </div>

                <!-- Corpo Rolável -->
                <div class="flex-1 overflow-y-auto p-4 sm:p-5 grid grid-cols-1 lg:grid-cols-12 gap-5">
                    <!-- Coluna Esquerda: Cardápio & Item Avulso -->
                    <div class="lg:col-span-7 space-y-3.5">
                        <div class="flex gap-2">
                            <input
                                type="search"
                                wire:model.live.debounce.200ms="menuSearch"
                                placeholder="Buscar bebida, porção ou petisco..."
                                class="flex-1 rounded-xl border-2 border-creme-dark bg-white px-3.5 py-2.5 text-sm font-medium text-cafe focus:border-ocre focus:outline-none"
                            >
                            <button
                                type="button"
                                wire:click="$toggle('showCustomItemForm')"
                                class="px-3.5 py-2.5 rounded-xl bg-pessego hover:bg-pessego-dark text-cafe text-xs font-extrabold shrink-0 cursor-pointer"
                            >
                                + Item Avulso
                            </button>
                        </div>

                        @if($showCustomItemForm)
                            <div class="rounded-2xl bg-white border-2 border-pessego p-4 space-y-3">
                                <p class="text-xs font-extrabold uppercase tracking-wider text-cafe">Adicionar Item Avulso / Personalizado</p>
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                                    <div class="sm:col-span-6">
                                        <input
                                            type="text"
                                            wire:model="customItemName"
                                            placeholder="Descrição do item"
                                            class="w-full rounded-xl border border-creme-dark bg-creme/50 px-3 py-2 text-xs font-semibold text-cafe focus:border-ocre focus:outline-none"
                                        >
                                        @error('customItemName') <p class="text-[11px] text-red-700 font-semibold mt-0.5">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="sm:col-span-2">
                                        <input
                                            type="number"
                                            min="1"
                                            wire:model="customItemQuantity"
                                            placeholder="Qtd"
                                            class="w-full rounded-xl border border-creme-dark bg-creme/50 px-2.5 py-2 text-xs font-bold text-cafe focus:border-ocre focus:outline-none"
                                        >
                                    </div>
                                    <div class="sm:col-span-4">
                                        <input
                                            type="text"
                                            wire:model="customItemPrice"
                                            placeholder="Valor R$ (ex: 18,50)"
                                            class="w-full rounded-xl border border-creme-dark bg-creme/50 px-3 py-2 text-xs font-bold text-cafe focus:border-ocre focus:outline-none"
                                        >
                                        @error('customItemPrice') <p class="text-[11px] text-red-700 font-semibold mt-0.5">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                                <div class="flex gap-2">
                                    <input
                                        type="text"
                                        wire:model="customItemNotes"
                                        placeholder="Observação opcional (ex: sem gelo)"
                                        class="flex-1 rounded-xl border border-creme-dark bg-creme/50 px-3 py-2 text-xs text-cafe focus:border-ocre focus:outline-none"
                                    >
                                    <button
                                        type="button"
                                        wire:click="addCustomItemToCart"
                                        class="px-4 py-2 rounded-xl bg-cafe text-creme text-xs font-extrabold cursor-pointer"
                                    >
                                        Incluir
                                    </button>
                                </div>
                            </div>
                        @endif

                        <!-- Categorias -->
                        <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
                            <button
                                type="button"
                                wire:click="$set('selectedCategory', 'all')"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold shrink-0 cursor-pointer {{ $selectedCategory === 'all' ? 'bg-cafe text-creme' : 'bg-white text-cafe border border-creme-dark' }}"
                            >
                                Todos
                            </button>
                            @foreach($categories as $cat)
                                <button
                                    type="button"
                                    wire:click="$set('selectedCategory', '{{ $cat->id }}')"
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold shrink-0 cursor-pointer {{ $selectedCategory === (string) $cat->id ? 'bg-ocre text-cafe' : 'bg-white text-cafe border border-creme-dark' }}"
                                >
                                    {{ $cat->name }}
                                </button>
                            @endforeach
                        </div>

                        <!-- Itens do Cardápio -->
                        <div class="space-y-2 max-h-72 lg:max-h-96 overflow-y-auto pr-1">
                            @forelse($menuItems as $menuItem)
                                <div
                                    wire:key="menu-pick-{{ $menuItem->id }}"
                                    class="rounded-2xl bg-white border border-creme-dark hover:border-ocre px-3.5 py-2.5 flex items-center justify-between gap-3 transition"
                                >
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-cafe truncate">{{ $menuItem->name }}</p>
                                        @if($menuItem->description)
                                            <p class="text-xs text-cafe-muted truncate">{{ $menuItem->description }}</p>
                                        @endif
                                        <p class="text-xs font-extrabold text-cafe-light tabular-nums mt-0.5">
                                            {{ $menuItem->formattedPrice() }}
                                        </p>
                                    </div>

                                    <button
                                        type="button"
                                        wire:click="addMenuItemToCart({{ $menuItem->id }})"
                                        class="px-3.5 py-2 rounded-xl bg-ocre hover:bg-ocre-dark active:scale-95 text-cafe text-xs font-extrabold shrink-0 cursor-pointer"
                                    >
                                        + Adicionar
                                    </button>
                                </div>
                            @empty
                                <p class="text-xs text-cafe-muted text-center py-6">Nenhum produto encontrado.</p>
                            @endforelse
                        </div>
                    </div>

                    <!-- Coluna Direita: Resumo do Pedido Atual -->
                    <div class="lg:col-span-5 rounded-2xl bg-white border-2 border-creme-dark p-4 flex flex-col justify-between">
                        <div>
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-cafe mb-3">
                                Itens deste Pedido ({{ $cartItemsCount }})
                            </h3>

                            @error('cart')
                                <p class="text-xs font-bold text-red-700 mb-2">{{ $message }}</p>
                            @enderror

                            @if(empty($cart))
                                <div class="py-10 text-center text-xs text-cafe-muted">
                                    Toque nos itens ao lado para montar o pedido que irá para a Tela de Pedidos.
                                </div>
                            @else
                                <div class="space-y-3 max-h-64 overflow-y-auto pr-1">
                                    @foreach($cart as $key => $cartItem)
                                        <div wire:key="cart-row-{{ $key }}" class="rounded-xl bg-creme/60 border border-creme-dark p-2.5 space-y-2">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="min-w-0">
                                                    <p class="text-xs font-extrabold text-cafe">{{ $cartItem['item_name'] }}</p>
                                                    <p class="text-[11px] text-cafe-muted tabular-nums">
                                                        R$ {{ number_format($cartItem['unit_price'], 2, ',', '.') }} un.
                                                    </p>
                                                </div>

                                                <div class="flex items-center gap-1.5 shrink-0">
                                                    <button
                                                        type="button"
                                                        wire:click="updateCartQuantity('{{ $key }}', -1)"
                                                        class="h-6 w-6 rounded-md bg-white border border-creme-dark text-cafe font-bold text-xs cursor-pointer"
                                                    >
                                                        −
                                                    </button>
                                                    <span class="w-5 text-center text-xs font-extrabold tabular-nums">{{ $cartItem['quantity'] }}</span>
                                                    <button
                                                        type="button"
                                                        wire:click="updateCartQuantity('{{ $key }}', 1)"
                                                        class="h-6 w-6 rounded-md bg-ocre text-cafe font-bold text-xs cursor-pointer"
                                                    >
                                                        +
                                                    </button>
                                                </div>
                                            </div>

                                            <input
                                                type="text"
                                                wire:model.blur="cart.{{ $key }}.notes"
                                                placeholder="Obs deste item (ex: sem cebola, copo extra)..."
                                                class="w-full rounded-lg border border-creme-dark bg-white px-2.5 py-1 text-[11px] text-cafe focus:border-ocre focus:outline-none"
                                            >
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="pt-3 mt-3 border-t border-creme-dark space-y-3">
                            <input
                                type="text"
                                wire:model="orderNotes"
                                placeholder="Observação geral do pedido (opcional)..."
                                class="w-full rounded-xl border border-creme-dark bg-creme/50 px-3 py-2 text-xs text-cafe focus:border-ocre focus:outline-none"
                            >

                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold uppercase text-cafe-muted">Total do Pedido</span>
                                <span class="text-lg font-extrabold text-cafe tabular-nums">
                                    R$ {{ number_format($cartTotal, 2, ',', '.') }}
                                </span>
                            </div>

                            <button
                                type="button"
                                wire:click="submitOrder"
                                wire:loading.attr="disabled"
                                class="w-full py-3.5 px-4 rounded-2xl bg-ocre hover:bg-ocre-dark text-cafe text-sm font-extrabold shadow-md transition cursor-pointer disabled:opacity-50"
                            >
                                <span wire:loading.remove wire:target="submitOrder">Enviar para Tela de Pedidos</span>
                                <span wire:loading wire:target="submitOrder">Enviando...</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal: Confirmar Fechamento de Comanda Individual -->
    @if($closingTab)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-cafe/65 backdrop-blur-xs">
            <div class="w-full max-w-md rounded-3xl bg-white border-2 border-ocre shadow-2xl p-6 space-y-4">
                <h2 class="font-display text-xl font-extrabold text-cafe">
                    Fechar Comanda "{{ $closingTab->identifier }}"?
                </h2>

                <div class="rounded-2xl bg-creme p-4 space-y-2 border border-creme-dark">
                    <div class="flex justify-between text-sm">
                        <span class="text-cafe-muted font-semibold">Mesa:</span>
                        <span class="font-extrabold text-cafe">{{ $diningTable->label }}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-cafe-muted font-semibold">Valor Total da Comanda:</span>
                        <span class="font-extrabold text-cafe tabular-nums">
                            R$ {{ number_format((float) $closingTab->total_amount, 2, ',', '.') }}
                        </span>
                    </div>
                    <div class="flex justify-between text-sm pt-2 border-t border-creme-dark">
                        <span class="text-cafe-muted font-semibold">Divisão ({{ $closingTab->split_count }} {{ $closingTab->split_count === 1 ? 'pessoa' : 'pessoas' }}):</span>
                        <span class="font-extrabold text-cafe tabular-nums">
                            R$ {{ number_format($closingTab->amountPerPerson(), 2, ',', '.') }} / pessoa
                        </span>
                    </div>
                </div>

                <p class="text-xs text-cafe-muted">
                    Ao confirmar, esta comanda será encerrada e permanecerá disponível no <strong>Histórico Diário</strong> para conferência e geração do PDF de fechamento.
                </p>

                <div class="flex items-center justify-end gap-2 pt-1">
                    <button
                        type="button"
                        wire:click="$set('closingTabId', null)"
                        class="px-4 py-2.5 rounded-xl bg-creme text-cafe text-sm font-bold cursor-pointer"
                    >
                        Voltar
                    </button>
                    <button
                        type="button"
                        wire:click="closeConfirmedTab"
                        class="px-5 py-2.5 rounded-xl bg-cafe hover:bg-cafe-light text-creme text-sm font-extrabold shadow-sm cursor-pointer"
                    >
                        Confirmar Fechamento
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal: Confirmar Fechamento de Todas as Comandas da Mesa -->
    @if($confirmingCloseAllTable)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-cafe/65 backdrop-blur-xs">
            <div class="w-full max-w-md rounded-3xl bg-white border-2 border-ocre shadow-2xl p-6 space-y-4">
                <h2 class="font-display text-xl font-extrabold text-cafe">
                    Fechar todas as comandas da {{ $diningTable->label }}?
                </h2>
                <p class="text-sm text-cafe-light">
                    Todas as <strong>{{ $openTabs->count() }} comandas abertas</strong> desta mesa (totalizando <strong>R$ {{ number_format($tableTotal, 2, ',', '.') }}</strong>) serão encerradas e enviadas ao Histórico Diário.
                </p>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button
                        type="button"
                        wire:click="$set('confirmingCloseAllTable', false)"
                        class="px-4 py-2.5 rounded-xl bg-creme text-cafe text-sm font-bold cursor-pointer"
                    >
                        Cancelar
                    </button>
                    <button
                        type="button"
                        wire:click="closeAllTableTabs"
                        class="px-5 py-2.5 rounded-xl bg-cafe hover:bg-cafe-light text-creme text-sm font-extrabold cursor-pointer"
                    >
                        Fechar Todas
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
