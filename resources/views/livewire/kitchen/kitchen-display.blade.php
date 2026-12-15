<div
    wire:poll.3s
    x-data="{
        soundEnabled: localStorage.getItem('maresia_kitchen_sound') === 'true',
        isFullscreen: false,
        audioCtx: null,
        toggleSound() {
            this.soundEnabled = !this.soundEnabled;
            localStorage.setItem('maresia_kitchen_sound', this.soundEnabled ? 'true' : 'false');
            if (this.soundEnabled) {
                this.playChime();
            }
        },
        playChime() {
            try {
                const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                if (!AudioContextClass) return;
                if (!this.audioCtx) {
                    this.audioCtx = new AudioContextClass();
                }
                if (this.audioCtx.state === 'suspended') {
                    this.audioCtx.resume();
                }
                const now = this.audioCtx.currentTime;
                const notes = [880, 1174.66];
                notes.forEach((freq, idx) => {
                    const osc = this.audioCtx.createOscillator();
                    const gain = this.audioCtx.createGain();
                    osc.type = 'triangle';
                    osc.frequency.setValueAtTime(freq, now + idx * 0.16);
                    gain.gain.setValueAtTime(0.001, now + idx * 0.16);
                    gain.gain.exponentialRampToValueAtTime(0.28, now + idx * 0.16 + 0.03);
                    gain.gain.exponentialRampToValueAtTime(0.001, now + idx * 0.16 + 0.42);
                    osc.connect(gain);
                    gain.connect(this.audioCtx.destination);
                    osc.start(now + idx * 0.16);
                    osc.stop(now + idx * 0.16 + 0.45);
                });
            } catch (e) {}
        },
        toggleFullscreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen?.();
                this.isFullscreen = true;
            } else {
                document.exitFullscreen?.();
                this.isFullscreen = false;
            }
        }
    }"
    x-on:new-order-arrived.window="if (soundEnabled) playChime()"
>
    <!-- Cabeçalho da Tela de Pedidos -->
    <div class="rounded-3xl bg-cafe text-creme p-4 sm:p-5 shadow-lg mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <img src="{{ asset('images/logo-icon.jpg') }}" alt="Seu Maresia" class="h-12 w-12 rounded-full border-2 border-ocre object-cover shrink-0">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="font-display text-xl sm:text-2xl font-extrabold text-creme">
                        Tela de Pedidos em Tempo Real
                    </h1>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 text-[11px] font-bold">
                        <span class="h-2 w-2 rounded-full bg-emerald-400 animate-ping"></span>
                        Ao vivo (3s)
                    </span>
                </div>
                <p class="text-xs text-pessego mt-0.5">
                    Novos pedidos entram automaticamente aqui. Ao clicar em <strong>Pedido Finalizado</strong>, ele sai imediatamente da tela.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <div class="flex items-center gap-2 bg-cafe-light px-3.5 py-2 rounded-2xl text-xs font-bold">
                <span class="text-pessego">Fila:</span>
                <span class="px-2 py-0.5 rounded-full bg-ocre text-cafe font-extrabold">{{ $pendingCount }} novos</span>
                <span class="px-2 py-0.5 rounded-full bg-creme/15 text-creme font-extrabold">{{ $preparingCount }} preparando</span>
            </div>

            <button
                type="button"
                x-on:click="toggleSound()"
                class="px-3.5 py-2.5 rounded-2xl text-xs font-extrabold transition flex items-center gap-1.5 cursor-pointer"
                :class="soundEnabled ? 'bg-ocre text-cafe shadow-sm' : 'bg-cafe-light text-creme/85 hover:text-creme'"
            >
                <span x-text="soundEnabled ? '🔊 Som Ativo' : '🔇 Ativar Som'"></span>
            </button>

            <button
                type="button"
                x-on:click="toggleFullscreen()"
                class="hidden sm:inline-flex px-3.5 py-2.5 rounded-2xl bg-cafe-light hover:bg-creme/20 text-creme text-xs font-bold transition cursor-pointer"
            >
                ⛶ Tela Cheia
            </button>
        </div>
    </div>

    <!-- Grid de Pedidos Ativos -->
    @if($orders->isEmpty())
        <div class="rounded-3xl bg-white border-2 border-dashed border-creme-dark py-16 px-6 text-center shadow-xs">
            <img src="{{ asset('images/logo-icon.jpg') }}" alt="Seu Maresia" class="h-20 w-20 rounded-full mx-auto mb-4 opacity-85 border-2 border-ocre object-cover">
            <h2 class="font-display text-xl font-extrabold text-cafe">Nenhum pedido pendente no momento!</h2>
            <p class="text-sm text-cafe-muted mt-1 max-w-md mx-auto">
                Esta tela atualiza sozinha a cada 3 segundos. Assim que um garçom lançar um pedido em qualquer mesa, ele aparecerá aqui com destaque.
            </p>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
            @foreach($orders as $order)
                @php
                    $isRecent = $order->launched_at && $order->launched_at->diffInSeconds(now()) <= 75;
                    $isHighlighted = in_array($order->id, $highlightedOrderIds, true) || ($order->status === \App\Models\Order::STATUS_PENDING && $isRecent);
                    $waitMinutes = $order->launched_at ? (int) $order->launched_at->diffInMinutes(now()) : 0;
                    $tableLabel = $order->tab?->diningTable?->label ?? 'Mesa';
                    $tabIdentifier = $order->tab?->identifier ?? 'Comanda';
                @endphp

                <div
                    wire:key="kitchen-order-{{ $order->id }}"
                    class="rounded-3xl overflow-hidden flex flex-col justify-between shadow-md transition {{ $isHighlighted ? 'bg-pessego-light/45 border-3 border-ocre animate-new-order' : 'bg-white border-2 border-creme-dark' }}"
                >
                    <div>
                        <!-- Topo: Para Qual Mesa Vai -->
                        <div class="px-5 py-4 flex items-start justify-between gap-2 {{ $order->status === \App\Models\Order::STATUS_PREPARING ? 'bg-ocre text-cafe' : 'bg-cafe text-creme' }}">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-display text-2xl font-extrabold tracking-tight">
                                        {{ $tableLabel }}
                                    </span>
                                    @if($isHighlighted)
                                        <span class="px-2 py-0.5 rounded-full bg-pessego text-cafe text-[11px] font-extrabold uppercase">
                                            NOVO!
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs font-bold mt-0.5 {{ $order->status === \App\Models\Order::STATUS_PREPARING ? 'text-cafe/85' : 'text-pessego' }}">
                                    Comanda: {{ $tabIdentifier }}
                                </p>
                            </div>

                            <div class="text-right shrink-0">
                                <span class="inline-block px-2.5 py-0.5 rounded-lg text-xs font-extrabold {{ $order->status === \App\Models\Order::STATUS_PREPARING ? 'bg-cafe text-creme' : 'bg-cafe-light text-ocre' }}">
                                    #{{ $order->id }}
                                </span>
                                <p class="text-xs font-bold mt-1 tabular-nums {{ $waitMinutes >= 15 ? 'underline font-extrabold' : '' }}">
                                    {{ $order->launched_at?->format('H:i') }}
                                    ({{ $waitMinutes === 0 ? 'agora' : "há {$waitMinutes} min" }})
                                </p>
                            </div>
                        </div>

                        <!-- Corpo: O Que É o Pedido -->
                        <div class="p-5 space-y-3">
                            <ul class="divide-y divide-creme-dark">
                                @foreach($order->items as $item)
                                    <li class="py-2.5 first:pt-0 last:pb-0">
                                        <div class="flex items-start gap-2.5">
                                            <span class="inline-flex items-center justify-center min-w-9 px-2 py-1 rounded-xl bg-ocre text-cafe text-sm font-extrabold tabular-nums shrink-0">
                                                {{ $item->quantity }}x
                                            </span>
                                            <div class="min-w-0 flex-1">
                                                <p class="text-base font-extrabold text-cafe leading-snug">
                                                    {{ $item->item_name }}
                                                </p>
                                                @if($item->notes)
                                                    <p class="mt-1 inline-block rounded-lg bg-pessego/60 px-2.5 py-1 text-xs font-extrabold text-cafe">
                                                        Obs: {{ $item->notes }}
                                                    </p>
                                                @endif
                                            </div>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>

                            @if($order->notes)
                                <div class="rounded-2xl bg-creme border-2 border-pessego px-3.5 py-2.5">
                                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-cafe-muted">Observação do Pedido</p>
                                    <p class="text-sm font-bold text-cafe mt-0.5">{{ $order->notes }}</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Ações: Em Preparo / Finalizar Pedido (Sai da Tela) -->
                    <div class="p-4 bg-creme/75 border-t border-creme-dark flex items-center gap-2.5">
                        @if($order->status === \App\Models\Order::STATUS_PENDING)
                            <button
                                type="button"
                                wire:click="startPreparing({{ $order->id }})"
                                class="px-3.5 py-3 rounded-2xl bg-white border-2 border-ocre text-cafe text-xs font-extrabold hover:bg-ocre/20 transition cursor-pointer shrink-0"
                            >
                                Em Preparo
                            </button>
                        @endif

                        <button
                            type="button"
                            wire:click="finishOrder({{ $order->id }})"
                            class="flex-1 py-3 px-4 rounded-2xl bg-emerald-700 hover:bg-emerald-800 active:scale-[0.99] text-white text-sm font-extrabold shadow-sm transition flex items-center justify-center gap-1.5 cursor-pointer"
                        >
                            <span>✔ Pedido Finalizado</span>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
