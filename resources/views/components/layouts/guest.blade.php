<!DOCTYPE html>
<html lang="pt-BR" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#4A2C18">
    <title>{{ $title ?? 'Entrar' }} — Seu Maresia</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-icon.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-icon.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-full bg-creme text-cafe antialiased selection:bg-ocre selection:text-cafe">
    <div class="relative min-h-screen flex flex-col justify-center items-center px-4 py-10 overflow-hidden">
        <div class="pointer-events-none absolute -top-24 -right-24 h-80 w-80 rounded-full bg-ocre/25 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-24 h-80 w-80 rounded-full bg-pessego/30 blur-3xl"></div>

        <div class="relative w-full max-w-md">
            {{ $slot }}
        </div>
    </div>

    @livewireScripts
</body>
</html>
