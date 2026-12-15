<div
    x-data
    x-on:trigger-pdf-download.window="
        const detail = Array.isArray($event.detail) ? $event.detail[0] : $event.detail;
        if (detail?.url) {
            window.location.assign(detail.url);
        }
    "
>
    <!-- Cabeçalho -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h1 class="font-display text-2xl sm:text-3xl font-extrabold text-cafe">
                Histórico Temporário do Dia & Caixa
            </h1>
            <p class="text-sm text-cafe-muted">
                Confira todos os valores das mesas e comandas do expediente. Ao encerrar o dia, o sistema gera o PDF de conferência e limpa este histórico.
            </p>
        </div>

        <button
            type="button"
            wire:click="openCloseShiftModal"
            @disabled($overview['closed_tabs']->isEmpty() && $overview['open_tabs']->isEmpty())
            class="inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-2xl bg-ocre hover:bg-ocre-dark disabled:opacity-45 disabled:cursor-not-allowed text-cafe text-sm font-extrabold shadow-md transition cursor-pointer shrink-0"
        >
            <span>📄 Gerar PDF e Encerrar Expediente</span>
        </button>
    </div>

    <!-- Cards de Conferência Financeira -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4 mb-6">
        <div class="rounded-2xl bg-cafe text-creme p-4 sm:p-5 shadow-md">
            <p class="text-xs font-bold uppercase tracking-wider text-pessego">Recebido (Comandas Fechadas)</p>
            <p class="mt-1 font-display text-2xl sm:text-3xl font-extrabold text-ocre tabular-nums">
                R$ {{ number_format($overview['closed_revenue'], 2, ',', '.') }}
            </p>
            <p class="text-xs text-creme/80 mt-1">{{ $overview['closed_tabs']->count() }} comanda(s) fechada(s)</p>
        </div>

        <div class="rounded-2xl bg-white border-2 border-creme-dark p-4 sm:p-5 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-cafe-muted">Em Aberto no Salão</p>
            <p class="mt-1 font-display text-2xl sm:text-3xl font-extrabold text-cafe tabular-nums">
                R$ {{ number_format($overview['open_revenue'], 2, ',', '.') }}
            </p>
            <p class="text-xs text-cafe-muted mt-1">{{ $overview['open_tabs']->count() }} comanda(s) em consumo</p>
        </div>

        <div class="rounded-2xl bg-white border-2 border-ocre/60 p-4 sm:p-5 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-cafe-muted">Total Acumulado no Dia</p>
            <p class="mt-1 font-display text-2xl sm:text-3xl font-extrabold text-cafe tabular-nums">
                R$ {{ number_format($overview['combined_revenue'], 2, ',', '.') }}
            </p>
            <p class="text-xs text-cafe-muted mt-1">Fechadas + Abertas</p>
        </div>

        <div class="rounded-2xl bg-white border-2 border-creme-dark p-4 sm:p-5 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-cafe-muted">Movimento Operacional</p>
            <p class="mt-1 font-display text-2xl sm:text-3xl font-extrabold text-cafe tabular-nums">
                {{ $overview['tables_served_count'] }} <span class="text-base font-bold text-cafe-muted">mesas</span>
            </p>
            <p class="text-xs text-cafe-muted mt-1">{{ $overview['orders_count'] }} pedido(s) lançado(s) hoje</p>
        </div>
    </div>

    <!-- Filtros do Histórico Diário -->
    <div class="flex items-center justify-between flex-wrap gap-3 mb-4">
        <div class="flex items-center gap-2 overflow-x-auto pb-1">
            <button
                type="button"
                wire:click="$set('statusFilter', 'all')"
                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold cursor-pointer {{ $statusFilter === 'all' ? 'bg-cafe text-creme' : 'bg-white text-cafe border border-creme-dark' }}"
            >
                Todas do Dia ({{ $overview['closed_tabs']->count() + $overview['open_tabs']->count() }})
            </button>
            <button
                type="button"
                wire:click="$set('statusFilter', 'closed')"
                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold cursor-pointer {{ $statusFilter === 'closed' ? 'bg-emerald-700 text-white' : 'bg-white text-cafe border border-creme-dark' }}"
            >
                Fechadas ({{ $overview['closed_tabs']->count() }})
            </button>
            <button
                type="button"
                wire:click="$set('statusFilter', 'open')"
                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold cursor-pointer {{ $statusFilter === 'open' ? 'bg-ocre text-cafe' : 'bg-white text-cafe border border-creme-dark' }}"
            >
                Ainda Abertas ({{ $overview['open_tabs']->count() }})
            </button>
        </div>

        <span class="text-xs text-cafe-muted font-medium">
            Rotina automática de segurança programada diariamente às <strong>06:00</strong>.
        </span>
    </div>

    <!-- Lista Detalhada das Comandas do Dia -->
    <div class="space-y-3 mb-10">
        @forelse($tabs as $tab)
            <div
                wire:key="history-tab-{{ $tab->id }}"
                x-data="{ expanded: false }"
                class="rounded-2xl bg-white border-2 {{ $tab->isOpen() ? 'border-ocre' : 'border-creme-dark' }} shadow-xs overflow-hidden"
            >
                <button
                    type="button"
                    x-on:click="expanded = !expanded"
                    class="w-full px-4 sm:px-5 py-4 flex flex-wrap items-center justify-between gap-3 text-left hover:bg-creme/40 transition cursor-pointer"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="px-3 py-1 rounded-xl bg-cafe text-creme font-display text-sm font-extrabold shrink-0">
                            {{ $tab->diningTable?->label ?? 'Mesa' }}
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm sm:text-base font-extrabold text-cafe truncate">
                                    {{ $tab->identifier }}
                                </span>
                                @if($tab->isOpen())
                                    <span class="px-2 py-0.5 rounded-full bg-ocre text-cafe text-[10px] font-extrabold">
                                        EM ABERTO
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">
                                        FECHADA
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-cafe-muted mt-0.5">
                                Aberta às {{ $tab->opened_at?->format('H:i') }}
                                @if($tab->closed_at)
                                    • Fechada às {{ $tab->closed_at->format('H:i') }}
                                @endif
                                @if($tab->split_count > 1)
                                    • Dividido p/ {{ $tab->split_count }} ({{ 'R$ '.number_format($tab->amountPerPerson(), 2, ',', '.') }}/pessoa)
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <span class="text-base sm:text-lg font-extrabold text-cafe tabular-nums">
                            R$ {{ number_format((float) $tab->total_amount, 2, ',', '.') }}
                        </span>
                        <span class="text-xs font-bold text-cafe-muted" x-text="expanded ? '▲' : '▼'"></span>
                    </div>
                </button>

                <div x-show="expanded" x-cloak class="border-t border-creme-dark bg-creme/50 px-4 sm:px-5 py-3.5">
                    @php
                        $validOrders = $tab->orders->where('status', '!=', \App\Models\Order::STATUS_CANCELLED);
                        $flatItems = $validOrders->flatMap->items;
                    @endphp

                    @if($flatItems->isEmpty())
                        <p class="text-xs text-cafe-muted italic">Nenhum item registrado nesta comanda.</p>
                    @else
                        <div class="divide-y divide-creme-dark text-xs">
                            @foreach($flatItems as $item)
                                <div class="py-1.5 flex items-center justify-between gap-2">
                                    <div>
                                        <span class="font-extrabold text-cafe">{{ $item->quantity }}x</span>
                                        <span class="font-semibold text-cafe ml-1">{{ $item->item_name }}</span>
                                        @if($item->notes)
                                            <span class="text-cafe-muted italic"> ({{ $item->notes }})</span>
                                        @endif
                                    </div>
                                    <span class="font-bold text-cafe tabular-nums shrink-0">
                                        R$ {{ number_format((float) $item->subtotal, 2, ',', '.') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if($tab->isOpen())
                        <div class="mt-3 pt-2 border-t border-creme-dark flex justify-end">
                            <a
                                href="{{ route('tables.show', $tab->dining_table_id) }}"
                                class="text-xs font-extrabold text-cafe underline hover:text-cafe-light"
                            >
                                Ir para {{ $tab->diningTable?->label }} →
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="rounded-3xl bg-white border-2 border-dashed border-creme-dark p-10 text-center">
                <p class="text-base font-extrabold text-cafe">O histórico temporário de hoje está limpo.</p>
                <p class="text-xs text-cafe-muted mt-1">
                    À medida que comandas forem abertas e fechadas no salão, elas aparecerão aqui para conferência.
                </p>
            </div>
        @endforelse
    </div>

    <!-- Relatórios PDF Gerados Recentemente (Backup para Re-download) -->
    <div class="rounded-3xl bg-white border-2 border-creme-dark p-5 sm:p-6 shadow-xs">
        <div class="flex items-center justify-between gap-2 mb-4">
            <div>
                <h2 class="font-display text-lg font-extrabold text-cafe">Relatórios PDF de Conferência Salvos</h2>
                <p class="text-xs text-cafe-muted">
                    Histórico de PDFs gerados antes da limpeza diária (inclui fechamentos manuais e automáticos das 06:00).
                </p>
            </div>
        </div>

        @if($recentClosings->isEmpty())
            <p class="text-xs text-cafe-muted py-4">Nenhum fechamento de expediente gerado ainda.</p>
        @else
            <div class="divide-y divide-creme-dark">
                @foreach($recentClosings as $closing)
                    <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-extrabold text-cafe">
                                    Expediente {{ $closing->reference_date?->format('d/m/Y') }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $closing->trigger_type === \App\Models\DailyClosing::TRIGGER_AUTO ? 'bg-pessego text-cafe' : 'bg-creme-dark text-cafe' }}">
                                    {{ $closing->trigger_type === \App\Models\DailyClosing::TRIGGER_AUTO ? 'Automático 06:00' : 'Manual' }}
                                </span>
                            </div>
                            <p class="text-xs text-cafe-muted mt-0.5">
                                Gerado em {{ $closing->closed_at?->format('d/m/Y \à\s H:i') }}
                                • {{ $closing->tables_served_count }} mesa(s) • {{ $closing->tabs_closed_count }} comanda(s)
                            </p>
                        </div>

                        <div class="flex items-center gap-3">
                            <span class="text-sm font-extrabold text-cafe tabular-nums">
                                R$ {{ number_format((float) $closing->total_revenue, 2, ',', '.') }}
                            </span>
                            <a
                                href="{{ route('closings.pdf', $closing) }}"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-cafe hover:bg-cafe-light text-creme text-xs font-bold transition"
                            >
                                ⬇ Baixar PDF
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Modal de Confirmação: Gerar PDF e Limpar Histórico do Dia -->
    @if($showCloseShiftModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-cafe/65 backdrop-blur-xs">
            <div class="w-full max-w-lg rounded-3xl bg-white border-2 border-ocre shadow-2xl p-6 space-y-4">
                <h2 class="font-display text-xl font-extrabold text-cafe">
                    Encerrar Expediente e Gerar PDF de Conferência
                </h2>

                @if($overview['open_tabs']->isNotEmpty())
                    <div class="rounded-2xl bg-pessego/35 border-2 border-ocre p-4 text-xs sm:text-sm text-cafe space-y-1.5">
                        <p class="font-extrabold">
                            Atenção: existem {{ $overview['open_tabs']->count() }} comanda(s) ainda aberta(s) no salão (R$ {{ number_format($overview['open_revenue'], 2, ',', '.') }}).
                        </p>
                        <p>
                            Você pode encerrar apenas as <strong>{{ $overview['closed_tabs']->count() }} comanda(s) já fechadas</strong> (mantendo as mesas abertas funcionando) ou fechar tudo de uma vez.
                        </p>
                    </div>

                    <div class="flex flex-col gap-2.5 pt-1">
                        @if($overview['closed_tabs']->isNotEmpty())
                            <button
                                type="button"
                                wire:click="executeShiftClosing(false)"
                                wire:loading.attr="disabled"
                                class="w-full py-3 px-4 rounded-2xl bg-ocre hover:bg-ocre-dark text-cafe text-sm font-extrabold shadow-xs cursor-pointer"
                            >
                                Gerar PDF e Limpar Apenas Comandas Já Fechadas (R$ {{ number_format($overview['closed_revenue'], 2, ',', '.') }})
                            </button>
                        @endif

                        <button
                            type="button"
                            wire:click="executeShiftClosing(true)"
                            wire:loading.attr="disabled"
                            class="w-full py-3 px-4 rounded-2xl bg-cafe hover:bg-cafe-light text-creme text-sm font-extrabold cursor-pointer"
                        >
                            Fechar Todas as Comandas e Encerrar Dia Completo (R$ {{ number_format($overview['combined_revenue'], 2, ',', '.') }})
                        </button>

                        <button
                            type="button"
                            wire:click="$set('showCloseShiftModal', false)"
                            class="w-full py-2.5 px-4 rounded-xl bg-creme text-cafe text-xs font-bold cursor-pointer"
                        >
                            Cancelar
                        </button>
                    </div>
                @else
                    <div class="rounded-2xl bg-creme p-4 border border-creme-dark space-y-1.5 text-sm">
                        <div class="flex justify-between">
                            <span class="text-cafe-muted font-semibold">Comandas Fechadas no Dia:</span>
                            <span class="font-extrabold text-cafe">{{ $overview['closed_tabs']->count() }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-cafe-muted font-semibold">Valor Total para Conferência:</span>
                            <span class="font-extrabold text-cafe tabular-nums">
                                R$ {{ number_format($overview['closed_revenue'], 2, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <p class="text-xs text-cafe-muted">
                        O PDF completo será baixado imediatamente no seu dispositivo, ficará salvo na lista de segurança e o histórico temporário de hoje será limpo para o próximo dia.
                    </p>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button
                            type="button"
                            wire:click="$set('showCloseShiftModal', false)"
                            class="px-4 py-2.5 rounded-xl bg-creme text-cafe text-sm font-bold cursor-pointer"
                        >
                            Cancelar
                        </button>
                        <button
                            type="button"
                            wire:click="executeShiftClosing(false)"
                            wire:loading.attr="disabled"
                            class="px-5 py-2.5 rounded-xl bg-ocre hover:bg-ocre-dark text-cafe text-sm font-extrabold shadow-sm cursor-pointer"
                        >
                            Gerar PDF e Limpar Histórico
                        </button>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
