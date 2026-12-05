<?php

namespace App\Services;

use App\Models\Contrato;
use App\Models\Matricula;

/**
 * Contratos de matricula: gera o texto a partir dos dados da
 * matricula (partes, objeto, condicoes de pagamento e clausulas
 * gerais) e cria o registro pendente de assinatura.
 */
class ContratoService
{
    /**
     * Gera um contrato pendente para a matricula. Se ja existir um
     * contrato pendente para a mesma matricula, retorna o existente.
     */
    public function gerar(Matricula $matricula): Contrato
    {
        $existente = Contrato::query()
            ->where('matricula_id', $matricula->id)
            ->where('status', 'pendente')
            ->first();

        if ($existente) {
            return $existente;
        }

        $matricula->loadMissing([
            'aluno.pessoa', 'aluno.responsaveis.pessoa',
            'turma.escola', 'turma.anoLetivo', 'turma.etapa', 'planoMensalidade',
        ]);

        return Contrato::create([
            'empresa_id' => $matricula->empresa_id,
            'matricula_id' => $matricula->id,
            'ano_letivo_id' => $matricula->ano_letivo_id,
            'aluno_id' => $matricula->aluno_id,
            'conteudo' => $this->montarTexto($matricula),
            'status' => 'pendente',
            'gerado_por' => auth()->id(),
        ]);
    }

    /** Texto do contrato com os dados reais da matricula. */
    public function montarTexto(Matricula $matricula): string
    {
        $aluno = $matricula->aluno;
        $pessoa = $aluno?->pessoa;
        $turma = $matricula->turma;
        $escola = $turma?->escola;
        $anoLetivo = $turma?->anoLetivo;
        $plano = $matricula->planoMensalidade;

        $responsavel = $aluno?->responsaveis
            ->sortByDesc(fn ($r) => ($r->pivot->principal ? 2 : 0) + ($r->pivot->tipo === 'legal' ? 1 : 0))
            ->first();
        $respPessoa = $responsavel?->pessoa;

        $valor = $plano?->valor !== null
            ? 'R$ '.number_format((float) $plano->valor, 2, ',', '.')
            : 'o valor vigente informado pela secretaria';

        $linhas = [
            'CONTRATO DE PRESTAÇÃO DE SERVIÇOS EDUCACIONAIS',
            '',
            'CONTRATADA: '.($escola?->nome ?? 'Escola')
                .($escola?->cnpj ? ', CNPJ '.$escola->cnpj : '')
                .($escola?->endereco ? ', com sede em '.trim($escola->endereco.' '.($escola->cidade ?? '').' '.($escola->estado ?? '')) : '')
                .', doravante denominada ESCOLA.',
            '',
            'CONTRATANTE: '.($respPessoa?->nome ?? 'Responsável legal')
                .($respPessoa?->cpf ? ', CPF '.$respPessoa->cpf : '')
                .', doravante denominado RESPONSÁVEL, na qualidade de responsável legal pelo aluno.',
            '',
            'ALUNO(A): '.($pessoa?->nome ?? '—')
                .($pessoa?->data_nascimento ? ', nascido(a) em '.$pessoa->data_nascimento->format('d/m/Y') : '')
                .'.',
            '',
            'CLÁUSULA 1ª — DO OBJETO',
            'A ESCOLA prestará serviços educacionais ao ALUNO na turma '.($turma?->nome ?? '—')
                .($turma?->etapa?->nome ? ' ('.$turma->etapa->nome.')' : '')
                .', ano letivo de '.($anoLetivo?->ano ?? '—')
                .', conforme o calendário escolar, o regimento interno e o projeto pedagógico da instituição.',
            '',
            'CLÁUSULA 2ª — DA MATRÍCULA',
            'A matrícula é válida exclusivamente para o ano letivo indicado, não se renovando automaticamente, e será efetivada mediante o cumprimento das condições deste contrato e a entrega da documentação exigida pela ESCOLA.',
            '',
            'CLÁUSULA 3ª — DAS OBRIGAÇÕES FINANCEIRAS',
            'O RESPONSÁVEL pagará as mensalidades no valor de '.$valor
                .($plano?->nome ? ' (plano '.$plano->nome.')' : '')
                .', nas datas de vencimento definidas nas cobranças emitidas pela ESCOLA. O atraso no pagamento sujeita-se aos encargos previstos na legislação e informados nas cobranças.',
            'A inadimplência superior a 90 (noventa) dias poderá acarretar as medidas cabíveis previstas no regimento da ESCOLA e na legislação vigente, respeitados os direitos do aluno previstos na Lei nº 9.870/99.',
            '',
            'CLÁUSULA 4ª — DAS OBRIGAÇÕES DA ESCOLA',
            'A ESCOLA compromete-se a: (a) oferecer ensino de qualidade, com profissionais habilitados; (b) informar ao RESPONSÁVEL o desempenho e a frequência do ALUNO; (c) comunicar com antecedência alterações de calendário e horários; (d) zelar pela segurança e integridade do ALUNO durante o período escolar.',
            '',
            'CLÁUSULA 5ª — DAS OBRIGAÇÕES DO RESPONSÁVEL',
            'O RESPONSÁVEL compromete-se a: (a) manter os pagamentos em dia; (b) acompanhar a vida escolar do ALUNO; (c) manter os dados cadastrais e de contato atualizados; (d) respeitar o regimento interno da ESCOLA; (e) autorizar ou não, conforme orientação à secretaria, o uso de imagem do ALUNO para fins pedagógicos e institucionais.',
            '',
            'CLÁUSULA 6ª — DO CANCELAMENTO E DA TRANSFERÊNCIA',
            'A rescisão pode ser solicitada pelo RESPONSÁVEL a qualquer tempo, mediante comunicação escrita à secretaria, arcando com as mensalidades devidas até a data do cancelamento, nos termos da legislação aplicável.',
            '',
            'CLÁUSULA 7ª — DA ASSINATURA ELETRÔNICA',
            'As partes reconhecem a validade da assinatura eletrônica realizada por meio do portal da família, com registro de nome, CPF, data e hora, endereço IP e identificação do dispositivo, nos termos da MP nº 2.200-2/2001 e do Código Civil brasileiro.',
            '',
            'E, por estarem de acordo, as partes firmam o presente instrumento eletronicamente.',
            '',
            'Data da geração do documento: '.now()->format('d/m/Y H:i').'.',
        ];

        return implode("\n", $linhas);
    }

    /** Registra a assinatura com evidencias e gera o hash de verificacao. */
    /**
     * Registra assinatura coletada fora do sistema: a escola anexa o PDF
     * assinado manualmente e o contrato e marcado como assinado.
     */
    public function assinarPorAnexo(Contrato $contrato, string $arquivoPath, int $userId): void
    {
        $contrato->update([
            'status' => 'assinado',
            'metodo_assinatura' => 'anexo',
            'arquivo_assinado_path' => $arquivoPath,
            'assinado_em' => now(),
        ]);
    }

    public function assinar(Contrato $contrato, int $userId, string $nome, string $cpf, string $ip, string $userAgent): void
    {
        $momento = now();
        $cpfDigitos = preg_replace('/\D+/', '', $cpf);

        $contrato->update([
            'status' => 'assinado',
            'assinante_user_id' => $userId,
            'assinante_nome' => $nome,
            'assinante_cpf' => $cpfDigitos,
            'assinante_ip' => $ip,
            'assinante_user_agent' => mb_substr($userAgent, 0, 255),
            'assinado_em' => $momento,
            'hash_verificacao' => Contrato::gerarHash($contrato->conteudo, $cpfDigitos, $momento->toIso8601String()),
        ]);
    }
}
