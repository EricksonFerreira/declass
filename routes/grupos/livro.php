<?php

use App\Http\Controllers\LivroController;
use App\Http\Controllers\LivroExemplarController;
use Illuminate\Support\Facades\Route;

Route::prefix('livro')->name('livro.')->group(function () {
    Route::post('setperpage', [LivroController::class, 'setPerPage'])->name('setPerPage');
    Route::get('removerfiltro', [LivroController::class, 'removerFiltro'])->name('removerFiltro');
    Route::get('filtro', [LivroController::class, 'filtro'])->name('filtro');
    Route::post('{livro}/exemplares', [LivroExemplarController::class, 'store'])->name('exemplares.store');
    // Rotas de exemplar dentro do namespace livro.* — a checagem de
    // permissao por rota usa o nome e precisa bater no wildcard do perfil.
    Route::put('exemplar/{exemplar}/situacao', [LivroExemplarController::class, 'situacao'])->name('exemplar.situacao');
    Route::post('exemplar/{exemplar}/baixar', [LivroExemplarController::class, 'baixar'])->name('exemplar.baixar');
});
Route::resource('livro', LivroController::class)
    ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
