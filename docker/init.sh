#!/usr/bin/env bash
set -euo pipefail

if [ ! -f /var/www/html/artisan ]; then
    echo "==> Criando projeto Laravel 12..."
    rm -rf /tmp/laravel-init
    composer create-project laravel/laravel:^12.0 /tmp/laravel-init --prefer-dist --no-interaction
    cp -a /tmp/laravel-init/. /var/www/html/
    rm -rf /tmp/laravel-init
fi

echo "==> Instalando Livewire 3 e DomPDF..."
composer require livewire/livewire:^3.5 barryvdh/laravel-dompdf:^3.1 --no-interaction

echo "==> Publicando configuracoes e assets do Livewire e DomPDF..."
php artisan livewire:publish --assets
php artisan vendor:publish --provider="Barryvdh\DomPDF\ServiceProvider" --force

echo "==> Instalando pacotes NPM e SDK Vercel Schedules..."
npm install
npm install @vercel/schedules

echo "==> Scaffold concluido com sucesso!"
