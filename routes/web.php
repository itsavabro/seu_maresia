<?php

use App\Http\Controllers\DailyClosingDownloadController;
use App\Http\Controllers\InternalScheduleController;
use App\Livewire\Auth\Login;
use App\Livewire\Cashier\DailyHistory;
use App\Livewire\Kitchen\KitchenDisplay;
use App\Livewire\Menu\MenuManager;
use App\Livewire\Tables\TableDetail;
use App\Livewire\Tables\TablesBoard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
});

Route::post('/internal/schedules/daily-close', [InternalScheduleController::class, 'dailyClose'])
    ->name('internal.schedules.daily-close');

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');

Route::middleware(['auth', 'shift.check'])->group(function () {
    Route::get('/', TablesBoard::class)->name('tables.index');
    Route::get('/mesas/{diningTable}', TableDetail::class)->name('tables.show');
    Route::get('/tela-pedidos', KitchenDisplay::class)->name('kitchen.index');
    Route::get('/historico-diario', DailyHistory::class)->name('cashier.history');
    Route::get('/fechamentos/{dailyClosing}/pdf', DailyClosingDownloadController::class)->name('closings.pdf');
    Route::get('/cardapio', MenuManager::class)->name('menu.index');
});
