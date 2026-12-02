<?php

namespace App\Console\Commands;

use App\Mail\LembreteMensalidadeMail;
use App\Models\Empresa;
use App\Models\Mensalidade;
use App\Models\ReguaCobranca;
use App\Models\ReguaCobrancaEnvio;
use App\Models\User;
use App\Notifications\AvisoSistemaNotification;
use App\Support\EmpresaContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Regua de cobranca: roda diariamente e dispara as regras configuradas
 * pela empresa (Financeiro → Regua de Cobranca). Cada regra combina um
 * deslocamento em dias (negativo = antes do vencimento, positivo = apos)
 * com canais (portal in-app e/ou e-mail) e dispara uma unica vez por
 * mensalidade — o log em regua_cobranca_envios garante a unicidade.
 */
class LembrarVencimentosCommand extends Command
{
    protected $signature = 'financeiro:lembrar-vencimentos';

    protected $description = 'Dispara as regras da régua de cobrança (lembretes de mensalidade por portal e e-mail)';

    public function handle(EmpresaContext $context): int
    {
        $enviados = 0;

        Empresa::query()->where('ativo', 'S')->pluck('id')->each(function (int $empresaId) use ($context, &$enviados) {
            $context->setEmpresaId($empresaId);
            $enviados += $this->processarEmpresa();
        });

        $this->info("Régua processada: {$enviados} envio(s).");

        return self::SUCCESS;
    }

    private function processarEmpresa(): int
    {
        $regras = ReguaCobranca::query()->where('ativo', true)->orderBy('dias')->get();
        if ($regras->isEmpty()) {
            return 0;
        }

        $enviados = 0;

        foreach ($regras as $regra) {
            // dias negativo = antes do vencimento → vencimento alvo e futuro;
            // dias positivo = apos → alvo e passado. Unificando: alvo = hoje - dias.
            $alvo = now()->copy()->subDays($regra->dias)->toDateString();

            $mensalidades = Mensalidade::query()
                ->where('status', 'pendente')
                ->whereDate('vencimento', $alvo)
                ->whereDoesntHave('reguaEnvios', fn ($q) => $q->where('regua_cobranca_id', $regra->id))
                ->with(['matricula.aluno.pessoa', 'matricula.aluno.responsaveis.pessoa', 'matricula.aluno.responsaveis.user', 'matricula.aluno.user'])
                ->get();

            foreach ($mensalidades as $mensalidade) {
                $canais = $this->disparar($mensalidade, $regra);

                if ($canais !== '') {
                    ReguaCobrancaEnvio::create([
                        'empresa_id' => $mensalidade->empresa_id,
                        'regua_cobranca_id' => $regra->id,
                        'mensalidade_id' => $mensalidade->id,
                        'canais' => $canais,
                        'enviado_em' => now(),
                    ]);
                    $enviados++;
                }
            }
        }

        return $enviados;
    }

    /**
     * Dispara o lembrete pelos canais da regra.
     * Retorna os canais efetivamente usados ('app', 'email', 'app+email' ou '').
     */
    private function disparar(Mensalidade $mensalidade, ReguaCobranca $regra): string
    {
        $aluno = $mensalidade->matricula?->aluno;
        if (! $aluno) {
            return '';
        }

        $usados = [];

        if ($regra->canal_app && $this->notificarPortal($mensalidade, $regra)) {
            $usados[] = 'app';
        }

        if ($regra->canal_email && $this->enviarEmails($mensalidade, $regra)) {
            $usados[] = 'email';
        }

        if (($regra->canal_whatsapp ?? false) && $this->enfileirarWhatsapp($mensalidade, $regra)) {
            $usados[] = 'whatsapp';
        }

        return implode('+', $usados);
    }

    private function notificarPortal(Mensalidade $mensalidade, ReguaCobranca $regra): bool
    {
        $aluno = $mensalidade->matricula->aluno;

        $userIds = $aluno->responsaveis
            ->pluck('user_id')
            ->push($aluno->user_id)
            ->filter()
            ->unique()
            ->values();

        if ($userIds->isEmpty()) {
            return false;
        }

        [$titulo, $mensagem] = $this->textos($mensalidade, $regra);
        $vencida = $regra->dias > 0;

        $enviou = false;
        User::query()->whereIn('id', $userIds)->get()->each(function (User $u) use ($titulo, $mensagem, $mensalidade, $regra, $vencida, &$enviou) {
            $u->notify(new AvisoSistemaNotification(
                $titulo,
                $mensagem,
                route('portal.financeiro'),
                'fas fa-file-invoice-dollar',
                $vencida ? 'danger' : 'warning',
                'mensalidade-'.$mensalidade->id.'-regua-'.$regra->id,
                'financeiro'
            ));
            $enviou = true;
        });

        return $enviou;
    }

    private function enviarEmails(Mensalidade $mensalidade, ReguaCobranca $regra): bool
    {
        $aluno = $mensalidade->matricula->aluno;

        // E-mails das pessoas dos responsaveis + das contas de portal
        // (responsaveis e aluno) — deduplicados.
        $destinos = [];

        foreach ($aluno->responsaveis as $responsavel) {
            $emailPessoa = $responsavel->pessoa?->email;
            $nome = $responsavel->pessoa?->nome ?? 'responsável';
            foreach (array_filter([$emailPessoa, $responsavel->user?->email]) as $email) {
                $destinos[$email] = $nome;
            }
        }

        if ($aluno->user?->email) {
            $destinos[$aluno->user->email] = $aluno->pessoa?->nome ?? 'aluno';
        }

        if (empty($destinos)) {
            return false;
        }

        $enviou = false;
        foreach ($destinos as $email => $nome) {
            try {
                Mail::to($email)->send(new LembreteMensalidadeMail($mensalidade, $nome, $regra->dias));
                $enviou = true;
            } catch (\Throwable $e) {
                $this->warn("Falha ao enviar e-mail para {$email}: {$e->getMessage()}");
            }
        }

        return $enviou;
    }

    /**
     * Enfileira a cobranca no WhatsApp: o texto fica pronto para a
     * secretaria disparar pelo wa.me (envio automatico exige API
     * oficial, que e paga e configurada pela propria escola).
     */
    private function enfileirarWhatsapp(Mensalidade $mensalidade, ReguaCobranca $regra): bool
    {
        $aluno = $mensalidade->matricula->aluno;
        [, $mensagem] = $this->textos($mensalidade, $regra);
        $mensagem = 'Olá! '.ucfirst($mensagem).' Qualquer dúvida, estamos à disposição.';

        $enfileirou = false;
        $telefonesVistos = [];

        foreach ($aluno->responsaveis as $responsavel) {
            $pessoa = $responsavel->pessoa;
            $telefone = $pessoa?->celular ?: $pessoa?->telefone;
            $digitos = preg_replace('/\D+/', '', (string) $telefone);

            if (strlen($digitos) < 10 || isset($telefonesVistos[$digitos])) {
                continue;
            }
            $telefonesVistos[$digitos] = true;

            \App\Models\WhatsappMensagem::create([
                'empresa_id' => $mensalidade->empresa_id,
                'mensalidade_id' => $mensalidade->id,
                'regua_cobranca_id' => $regra->id,
                'origem' => 'regua',
                'destinatario_nome' => $pessoa?->nome ?? 'responsável',
                'telefone' => $digitos,
                'mensagem' => $mensagem,
                'status' => 'pendente',
            ]);
            $enfileirou = true;
        }

        return $enfileirou;
    }

    /** Titulo e corpo do lembrete conforme o momento da regra. */
    private function textos(Mensalidade $mensalidade, ReguaCobranca $regra): array
    {
        $aluno = $mensalidade->matricula->aluno;
        $nomeAluno = $aluno->pessoa?->nome ?? 'aluno';
        $competencia = \Carbon\Carbon::createFromFormat('Y-m', $mensalidade->competencia)->format('m/Y');
        $valor = 'R$ '.number_format((float) $mensalidade->valor, 2, ',', '.');
        $vencimento = $mensalidade->vencimento->format('d/m/Y');

        $situacao = match (true) {
            $regra->dias > 0 => "está vencida há {$regra->dias} dia(s)",
            $regra->dias === 0 => 'vence hoje',
            default => 'vence em '.abs($regra->dias).' dia(s)',
        };

        $titulo = $regra->dias > 0 ? 'Mensalidade vencida' : 'Mensalidade a vencer';

        return [
            $titulo,
            "A mensalidade de {$nomeAluno} ({$competencia}, {$valor}, vencimento {$vencimento}) {$situacao}. Pague por boleto, Pix ou cartão pelo portal.",
        ];
    }
}
