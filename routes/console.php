<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Lembretes diarios de mensalidades (familias do portal).
Schedule::command('financeiro:lembrar-vencimentos')->dailyAt('07:00');

// Sincronizacao horaria das cobrancas no gateway (baixa/venecidas).
Schedule::command('cobrancas:sincronizar')->hourly();

// Recalculo noturno do uso real de storage por tenant (corrige drift).
Schedule::command('storage:recalcular-cotas')->dailyAt('03:10');

// Retencao: remove entregas de anos letivos encerrados ha mais de 2 anos.
Schedule::command('storage:aplicar-retencao')->weeklyOn(0, '03:40');

// Envio automatico de WhatsApp pendentes (empresas com Evolution API).
Schedule::command('whatsapp:enviar-pendentes')->everyFifteenMinutes();
