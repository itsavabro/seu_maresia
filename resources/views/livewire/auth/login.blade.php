<div class="bg-white/95 backdrop-blur rounded-3xl border-2 border-ocre/60 shadow-2xl p-6 sm:p-8">
    <div class="flex flex-col items-center text-center mb-6">
        <div class="w-full max-w-[270px] rounded-2xl bg-white p-2 mb-3">
            <img
                src="{{ asset('images/logo-horizontal.jpg') }}"
                alt="Logo Seu Maresia"
                class="w-full h-24 object-contain"
            >
        </div>
        <h1 class="font-display text-2xl font-extrabold text-cafe">Bem-vindo ao Seu Maresia</h1>
        <p class="text-sm text-cafe-muted mt-1">Gerenciamento de mesas, comandas e pedidos</p>
    </div>

    <form wire:submit="authenticate" class="space-y-4">
        <div>
            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-cafe mb-1.5">
                E-mail da Equipe
            </label>
            <input
                id="email"
                type="email"
                wire:model="email"
                autocomplete="email"
                placeholder="equipe@seumaresia.com.br"
                class="w-full rounded-xl border-2 border-creme-dark bg-creme/60 px-3.5 py-3 text-sm font-medium text-cafe placeholder:text-cafe-muted/60 focus:border-ocre focus:bg-white focus:outline-none transition"
            >
            @error('email')
                <p class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-xs font-bold uppercase tracking-wider text-cafe mb-1.5">
                Senha
            </label>
            <input
                id="password"
                type="password"
                wire:model="password"
                autocomplete="current-password"
                placeholder="••••••••"
                class="w-full rounded-xl border-2 border-creme-dark bg-creme/60 px-3.5 py-3 text-sm font-medium text-cafe placeholder:text-cafe-muted/60 focus:border-ocre focus:bg-white focus:outline-none transition"
            >
            @error('password')
                <p class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-between pt-1">
            <label class="inline-flex items-center gap-2 text-sm font-medium text-cafe-light cursor-pointer">
                <input
                    type="checkbox"
                    wire:model="remember"
                    class="h-4 w-4 rounded border-cafe-muted text-ocre focus:ring-ocre"
                >
                <span>Manter conectado neste aparelho</span>
            </label>
        </div>

        <button
            type="submit"
            wire:loading.attr="disabled"
            class="w-full mt-2 rounded-2xl bg-ocre hover:bg-ocre-dark active:scale-[0.99] text-cafe font-extrabold text-base py-3.5 px-5 shadow-md transition flex items-center justify-center gap-2 cursor-pointer"
        >
            <span wire:loading.remove wire:target="authenticate">Entrar no Sistema</span>
            <span wire:loading wire:target="authenticate">Entrando...</span>
        </button>
    </form>
</div>
