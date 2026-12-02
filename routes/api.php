<?php

use App\Http\Controllers\Api\ApiPublicaController;
use App\Http\Middleware\ApiTokenMiddleware;
use Illuminate\Support\Facades\Route;

/*
 * API publica do tenant (read-only v1): autenticacao por
 * Authorization: Bearer {token} — tokens gerenciados em
 * Configuracoes → Integrações/API.
 */
Route::prefix('v1')->middleware(ApiTokenMiddleware::class)->group(function () {
    Route::get('alunos', [ApiPublicaController::class, 'alunos']);
    Route::get('alunos/{id}', [ApiPublicaController::class, 'aluno']);
    Route::get('turmas', [ApiPublicaController::class, 'turmas']);
    Route::get('turmas/{id}/alunos', [ApiPublicaController::class, 'turmaAlunos']);
    Route::get('matriculas', [ApiPublicaController::class, 'matriculas']);
    Route::get('boletins/{alunoId}', [ApiPublicaController::class, 'boletim']);
    Route::get('mensalidades', [ApiPublicaController::class, 'mensalidades']);
});
