<!DOCTYPE html>
<html lang="pt-BR" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#4A2C18">
    <title>{{ isset($title) ? $title . ' — Seu Maresia' : 'Seu Maresia — Gestão de Mesas e Pedidos' }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-icon.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-icon.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-full bg-creme text-cafe antialiased selection:bg-ocre selection:text-cafe">
    @php
        $pendingOrdersCount = \App\Models\Order::activeForKitchen()->count();
        $occupiedTablesCount = \App\Models\DiningTable::whereHas('openTabs')->count();
    @endphp

    <!-- Toast Global -->
    <div
        x-data="{
            toasts: [],
            add(detail) {
                const payload = Array.isArray(detail) ? detail[0] : detail;
                const id = Date.now() + Math.random();
                this.toasts.push({
                    id,
                    message: payload?.message || 'Operação realizada!',
                    type: payload?.type || 'success'
                });
                setTimeout(() => {
                    this.toasts = this.toasts.filter(t => t.id !== id);
                }, 3800);
            }
        }"
        x-on:notify.window="add($event.detail)"
        class="fixed top-4 right-4 left-4 sm:left-auto sm:w-96 z-50 flex flex-col gap-2 pointer-events-none"
    >
        <template x-for="toast in toasts" :key="toast.id">
            <div
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 -translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="pointer-events-auto rounded-2xl border-2 px-4 py-3 shadow-lg flex items-center gap-3"
                :class="toast.type === 'error'
                    ? 'bg-red-50 border-red-400 text-red-950'
                    : 'bg-cafe border-ocre text-creme'"
            >
                <span class="h-2.5 w-2.5 rounded-full shrink-0" :class="toast.type === 'error' ? 'bg-red-500' : 'bg-ocre'"></span>
                <p class="text-sm font-semibold leading-snug" x-text="toast.message"></p>
            </div>
        </template>
    </div>

    <div class="min-h-screen flex flex-col lg:flex-row">
        <!-- Sidebar Desktop -->
        <aside class="hidden lg:flex lg:flex-col lg:w-68 lg:fixed lg:inset-y-0 bg-cafe text-creme border-r border-cafe-light shadow-xl z-30">
            <div class="p-4">
                <a href="{{ route('tables.index') }}" class="block rounded-2xl bg-white p-2.5 shadow-inner transition hover:scale-[1.01]">
                    <img src="{{ asset('images/logo-horizontal.jpg') }}" alt="Seu Maresia" class="w-full h-16 object-contain">
                </a>
            </div>

            <nav class="flex-1 px-3 py-2 space-y-1.5">
                <a
                    href="{{ route('tables.index') }}"
                    class="flex items-center justify-between px-3.5 py-3 rounded-xl text-sm font-semibold transition {{ request()->routeIs('tables.*') ? 'bg-ocre text-cafe shadow-sm' : 'text-creme/90 hover:bg-cafe-light hover:text-creme' }}"
                >
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                        </svg>
                        Mesas & Comandas
                    </span>
                    @if($occupiedTablesCount > 0)
                        <span class="px-2 py-0.5 text-xs font-bold rounded-full {{ request()->routeIs('tables.*') ? 'bg-cafe text-creme' : 'bg-pessego text-cafe' }}">
                            {{ $occupiedTablesCount }}
                        </span>
                    @endif
                </a>

                <a
                    href="{{ route('kitchen.index') }}"
                    class="flex items-center justify-between px-3.5 py-3 rounded-xl text-sm font-semibold transition {{ request()->routeIs('kitchen.*') ? 'bg-ocre text-cafe shadow-sm' : 'text-creme/90 hover:bg-cafe-light hover:text-creme' }}"
                >
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.362 5.214A8.252 8.252 0 0 1 12 21 8.25 8.25 0 0 1 6.038 7.047 8.287 8.287 0 0 0 9 9.601a8.983 8.983 0 0 1 3.361-6.867 8.21 8.21 0 0 0 3 2.48Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 18a3.75 3.75 0 0 0 .495-7.468 5.99 5.99 0 0 0-1.925 3.547 5.975 5.975 0 0 1-2.133-1.001A3.75 3.75 0 0 0 12 18Z" />
                        </svg>
                        Tela de Pedidos
                    </span>
                    @if($pendingOrdersCount > 0)
                        <span class="px-2 py-0.5 text-xs font-extrabold rounded-full {{ request()->routeIs('kitchen.*') ? 'bg-cafe text-ocre' : 'bg-ocre text-cafe' }}">
                            {{ $pendingOrdersCount }}
                        </span>
                    @endif
                </a>

                <a
                    href="{{ route('cashier.history') }}"
                    class="flex items-center justify-between px-3.5 py-3 rounded-xl text-sm font-semibold transition {{ request()->routeIs('cashier.*') ? 'bg-ocre text-cafe shadow-sm' : 'text-creme/90 hover:bg-cafe-light hover:text-creme' }}"
                >
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                        </svg>
                        Caixa & Histórico Diário
                    </span>
                </a>

                <a
                    href="{{ route('menu.index') }}"
                    class="flex items-center justify-between px-3.5 py-3 rounded-xl text-sm font-semibold transition {{ request()->routeIs('menu.*') ? 'bg-ocre text-cafe shadow-sm' : 'text-creme/90 hover:bg-cafe-light hover:text-creme' }}"
                >
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                        </svg>
                        Cardápio do Bar
                    </span>
                </a>
            </nav>

            <div class="p-4 border-t border-cafe-light/80 bg-cafe/60">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-xs text-pessego font-medium truncate">Operador ativo</p>
                        <p class="text-sm font-bold text-creme truncate">{{ auth()->user()?->name }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            title="Sair do sistema"
                            class="px-3 py-2 rounded-xl bg-cafe-light hover:bg-pessego hover:text-cafe text-creme text-xs font-bold transition cursor-pointer"
                        >
                            Sair
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Topbar Mobile -->
        <header class="lg:hidden sticky top-0 z-30 bg-cafe text-creme px-4 py-2.5 shadow-md flex items-center justify-between">
            <a href="{{ route('tables.index') }}" class="flex items-center gap-2.5">
                <img src="{{ asset('images/logo-icon.jpg') }}" alt="Seu Maresia" class="h-10 w-10 rounded-full border-2 border-ocre object-cover bg-creme">
                <div>
                    <span class="block font-display text-base font-extrabold tracking-wide text-creme leading-none">SEU MARESIA</span>
                    <span class="block text-[11px] text-ocre font-medium">Comandas & Pedidos</span>
                </div>
            </a>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('kitchen.index') }}"
                    class="relative inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-cafe-light text-creme text-xs font-bold"
                >
                    <span>Pedidos</span>
                    <span class="px-1.5 py-0.5 rounded-full bg-ocre text-cafe text-[11px] font-extrabold">
                        {{ $pendingOrdersCount }}
                    </span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="p-2 rounded-xl bg-cafe-light text-creme/90 hover:text-ocre text-xs font-semibold">
                        Sair
                    </button>
                </form>
            </div>
        </header>

        <!-- Conteúdo Principal -->
        <main class="flex-1 lg:pl-68 pb-24 lg:pb-10">
            @if(session('shift_auto_closed_id'))
                <div class="mx-4 mt-4 lg:mx-8 rounded-2xl bg-pessego/40 border-2 border-ocre px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                    <div class="text-sm text-cafe">
                        <strong>Expediente anterior encerrado automaticamente!</strong>
                        O histórico do turno anterior foi limpo e o PDF de conferência está salvo.
                    </div>
                    <a
                        href="{{ route('closings.pdf', session('shift_auto_closed_id')) }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-cafe text-creme text-xs font-bold hover:bg-cafe-light transition"
                    >
                        Baixar PDF Gerado
                    </a>
                </div>
            @endif

            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-5 lg:pt-7">
                {{ $slot }}
            </div>
        </main>

        <!-- Bottom Tab Bar Mobile -->
        <nav class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-cafe text-creme border-t border-cafe-light shadow-2xl">
            <div class="grid grid-cols-4 h-16">
                <a
                    href="{{ route('tables.index') }}"
                    class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold transition {{ request()->routeIs('tables.*') ? 'text-ocre bg-cafe-light/50' : 'text-creme/75' }}"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                    </svg>
                    <span>Mesas</span>
                </a>

                <a
                    href="{{ route('kitchen.index') }}"
                    class="relative flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold transition {{ request()->routeIs('kitchen.*') ? 'text-ocre bg-cafe-light/50' : 'text-creme/75' }}"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.362 5.214A8.252 8.252 0 0 1 12 21 8.25 8.25 0 0 1 6.038 7.047 8.287 8.287 0 0 0 9 9.601a8.983 8.983 0 0 1 3.361-6.867 8.21 8.21 0 0 0 3 2.48Z" />
                    </svg>
                    <span>Pedidos</span>
                    @if($pendingOrdersCount > 0)
                        <span class="absolute top-1.5 right-5 h-4 min-w-4 px-1 rounded-full bg-ocre text-cafe text-[10px] font-extrabold flex items-center justify-center">
                            {{ $pendingOrdersCount }}
                        </span>
                    @endif
                </a>

                <a
                    href="{{ route('cashier.history') }}"
                    class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold transition {{ request()->routeIs('cashier.*') ? 'text-ocre bg-cafe-light/50' : 'text-creme/75' }}"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                    </svg>
                    <span>Caixa/PDF</span>
                </a>

                <a
                    href="{{ route('menu.index') }}"
                    class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold transition {{ request()->routeIs('menu.*') ? 'text-ocre bg-cafe-light/50' : 'text-creme/75' }}"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                    </svg>
                    <span>Cardápio</span>
                </a>
            </div>
        </nav>
    </div>

    @livewireScripts
</body>
</html>
