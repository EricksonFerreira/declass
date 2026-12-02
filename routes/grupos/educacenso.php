<?php

use App\Http\Controllers\EducacensoController;
use Illuminate\Support\Facades\Route;

Route::prefix('educacenso')->name('educacenso.')->group(function () {
    Route::get('/', [EducacensoController::class, 'index'])->name('index');
    Route::post('exportar', [EducacensoController::class, 'exportar'])->name('exportar');
});
