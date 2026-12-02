<?php

use App\Http\Controllers\AgendamentoController;
use Illuminate\Support\Facades\Route;

Route::prefix('agendamento')->name('agendamento.')->group(function () {
    Route::get('/', [AgendamentoController::class, 'index'])->name('index');
    Route::get('filtro', [AgendamentoController::class, 'filtro'])->name('filtro');
    Route::match(['get', 'post'], 'removerfiltro', [AgendamentoController::class, 'removerFiltro'])->name('removerFiltro');
    Route::post('slots', [AgendamentoController::class, 'store'])->name('slots.store');
    Route::delete('slots/{slot}', [AgendamentoController::class, 'destroy'])->name('slots.destroy');
    Route::post('{agendamento}/realizado', [AgendamentoController::class, 'realizado'])->name('realizado');
    Route::post('{agendamento}/cancelar', [AgendamentoController::class, 'cancelar'])->name('cancelar');
});
