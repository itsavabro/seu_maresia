<?php

use App\Http\Middleware\EnsurePreviousShiftClosed;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$isServerless = (bool) (
    getenv('VERCEL')
    || getenv('VERCEL_ENV')
    || isset($_ENV['VERCEL'])
    || isset($_SERVER['VERCEL'])
    || ! is_writable(dirname(__DIR__).'/storage')
);

if ($isServerless) {
    $storagePath = '/tmp/storage';
    $directories = [
        $storagePath.'/app/public',
        $storagePath.'/bootstrap',
        $storagePath.'/fonts',
        $storagePath.'/framework/cache/data',
        $storagePath.'/framework/sessions',
        $storagePath.'/framework/testing',
        $storagePath.'/framework/views',
        $storagePath.'/logs',
    ];

    foreach ($directories as $directory) {
        if (! is_dir($directory)) {
            @mkdir($directory, 0755, true);
        }
    }
}

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/');
        $middleware->validateCsrfTokens(except: [
            'internal/schedules/daily-close',
        ]);
        $middleware->alias([
            'shift.check' => EnsurePreviousShiftClosed::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

if ($isServerless) {
    $app->useStoragePath('/tmp/storage');
}

return $app;
