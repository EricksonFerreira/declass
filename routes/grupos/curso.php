<?php

use App\Http\Controllers\CursoController;
use Illuminate\Support\Facades\Route;

Route::prefix('curso')->name('curso.')->group(function () {
    Route::get('/', [CursoController::class, 'index'])->name('index');
    Route::post('/', [CursoController::class, 'store'])->name('store');
    Route::get('{curso}', [CursoController::class, 'show'])->name('show');
    Route::delete('{curso}', [CursoController::class, 'destroy'])->name('destroy');
    Route::post('{curso}/aulas', [CursoController::class, 'storeAula'])->name('aulas.store');
    Route::delete('aulas/{aula}', [CursoController::class, 'destroyAula'])->name('aulas.destroy');
    Route::post('{curso}/turmas', [CursoController::class, 'sincronizarTurmas'])->name('turmas.sync');
});
