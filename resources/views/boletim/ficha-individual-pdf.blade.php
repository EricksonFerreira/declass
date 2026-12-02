<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Ficha Individual — {{ $aluno->pessoa->nome ?? 'Aluno' }}</title>
<style>
    @page { margin: 34px 36px 40px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #1f2937; line-height: 1.4; }

    .head { border-bottom: 2px solid #1e40af; padding-bottom: 5px; margin-bottom: 10px; }
    .head table { width: 100%; border-collapse: collapse; }
    .head td { border: none; padding: 0; vertical-align: bottom; }
    h1 { font-size: 14px; margin: 0; color: #111827; }
    .sub { color: #6b7280; font-size: 7.5px; margin-top: 2px; }
    .head-r { text-align: right; font-size: 7px; color: #6b7280; }

    h2 { font-size: 9.5px; margin: 12px 0 4px; color: #1e40af; text-transform: uppercase; letter-spacing: .4px; }

    table.dados { width: 100%; border-collapse: collapse; }
    .dados td { border: 1px solid #e5e7eb; padding: 3px 6px; font-size: 8px; }
    .dados td.rotulo { background: #f9fafb; color: #6b7280; width: 130px; font-size: 7px; text-transform: uppercase; }

    table.rend { width: 100%; border-collapse: collapse; margin-top: 2px; }
    .rend th, .rend td { border: 1px solid #d1d5db; padding: 3px 6px; font-size: 8px; text-align: center; }
    .rend thead th { background: #f3f4f6; font-size: 7px; text-transform: uppercase; color: #374151; }
    .rend td.disc { text-align: left; }

    .aprovado { color: #15803d; font-weight: bold; }
    .reprovado { color: #b91c1c; font-weight: bold; }
    .sem-res { color: #9ca3af; }

    .obs { border: 1px solid #e5e7eb; padding: 5px 7px; min-height: 34px; font-size: 8px; color: #374151; }

    .assinatura { margin-top: 48px; text-align: center; }
    .assinatura .linha { border-top: 1px solid #374151; margin: 0 120px; padding-top: 3px; font-size: 8px; }

    .footer { margin-top: 14px; border-top: 1px solid #e5e7eb; padding-top: 4px; font-size: 7px; color: #9ca3af; }
</style>
</head>
<body>
    @php $pessoa = $aluno->pessoa; $freq = $frequencia ?? null; @endphp

    <div class="head">
        <table>
            <tr>
                <td style="width:80px;vertical-align:middle;">
                    @include('pdf._logo', ['escola' => $turma->escola, 'style' => 'display:block;max-height:46px;max-width:74px;'])
                </td>
                <td>
                    <h1>Ficha Individual do Aluno</h1>
                    <div class="sub">{{ $turma->escola->nome ?? '' }} · Ano letivo {{ $turma->anoLetivo->ano ?? '' }}</div>
                </td>
                <td class="head-r">Emitido em<br>{{ now()->format('d/m/Y') }}</td>
            </tr>
        </table>
    </div>

    <h2>Identificação</h2>
    <table class="dados">
        <tr><td class="rotulo">Nome</td><td>{{ $pessoa->nome ?? '—' }}</td><td class="rotulo">Registro acadêmico</td><td>{{ $aluno->registro_academico ?? '—' }}</td></tr>
        <tr><td class="rotulo">Data de nascimento</td><td>{{ $pessoa->data_nascimento?->format('d/m/Y') ?? '—' }}</td><td class="rotulo">Sexo</td><td>{{ $sexoLabel }}</td></tr>
        <tr><td class="rotulo">CPF</td><td>{{ $pessoa->cpf ?? '—' }}</td><td class="rotulo">RG</td><td>{{ $pessoa->rg ?? '—' }}</td></tr>
        <tr><td class="rotulo">Responsável</td><td colspan="3">{{ $responsavelNome }}</td></tr>
        <tr><td class="rotulo">Endereço</td><td colspan="3">{{ $enderecoCompleto }}</td></tr>
    </table>

    <h2>Matrícula</h2>
    <table class="dados">
        <tr><td class="rotulo">Turma</td><td>{{ $turma->nome }}</td><td class="rotulo">Etapa</td><td>{{ $turma->etapa->nome ?? '—' }}</td></tr>
        <tr><td class="rotulo">Turno</td><td>{{ $turma->turno ?? '—' }}</td><td class="rotulo">Data de ingresso</td><td>{{ $aluno->data_ingresso?->format('d/m/Y') ?? '—' }}</td></tr>
    </table>

    <h2>Rendimento escolar</h2>
    <table class="rend">
        <thead>
            <tr>
                <th style="text-align:left;">Disciplina</th>
                <th style="width:80px;">Média final</th>
                <th style="width:90px;">Situação</th>
            </tr>
        </thead>
        <tbody>
            @foreach($disciplinas as $disciplina)
                @php
                    $media = $medias[$disciplina->id] ?? null;
                    $corte = $disciplina->media_aprovacao_na_turma;
                @endphp
                <tr>
                    <td class="disc">{{ $disciplina->nome }}</td>
                    <td>{{ $media !== null ? number_format($media, 1, ',', '.') : '—' }}</td>
                    <td class="{{ $media === null ? 'sem-res' : ($media >= $corte ? 'aprovado' : 'reprovado') }}">
                        {{ $media === null ? '—' : ($media >= $corte ? 'Atingiu' : 'Não atingiu') }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="dados" style="margin-top:6px;">
        <tr>
            <td class="rotulo">Frequência</td>
            <td>{{ $freq && $freq['pct'] !== null ? number_format($freq['pct'], 1, ',', '.').'%' : '—' }} ({{ $freq['presente'] ?? 0 }} presenças, {{ $freq['falta'] ?? 0 }} faltas)</td>
            <td class="rotulo">Resultado final</td>
            <td class="{{ ($resultado ?? null) === 'aprovado' ? 'aprovado' : (($resultado ?? null) === 'reprovado' ? 'reprovado' : 'sem-res') }}">
                {{ ($resultado ?? null) === 'aprovado' ? 'APROVADO' : (($resultado ?? null) === 'reprovado' ? 'REPROVADO' : 'Em andamento') }}
            </td>
        </tr>
    </table>

    <h2>Ocorrências e observações</h2>
    <div class="obs">
        @if(($ocorrencias ?? collect())->isNotEmpty())
            Registradas {{ $ocorrencias->count() }} ocorrência(s) no ano letivo.
            @foreach($ocorrencias_resumo ?? [] as $tipo => $qtde)
                {{ ucfirst($tipo) }}: {{ $qtde }}.
            @endforeach
        @else
            Sem ocorrências disciplinares registradas no ano letivo.
        @endif
        @if($aluno->observacoes)
            <br>{{ $aluno->observacoes }}
        @endif
    </div>

    <div class="assinatura">
        <div class="linha">Secretaria Escolar</div>
    </div>

    <div class="footer">
        {{ $turma->escola->nome ?? '' }} — Ficha individual do aluno · {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
