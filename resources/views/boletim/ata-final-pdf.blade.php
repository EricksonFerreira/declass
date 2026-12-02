<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Ata Final — {{ $turma->nome }}</title>
<style>
    @page { margin: 34px 36px 40px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.35; }

    .head { border-bottom: 2px solid #1e40af; padding-bottom: 5px; margin-bottom: 9px; }
    .head table { width: 100%; border-collapse: collapse; }
    .head td { border: none; padding: 0; vertical-align: bottom; }
    h1 { font-size: 14px; margin: 0; color: #111827; }
    .sub { color: #6b7280; font-size: 7.5px; margin-top: 2px; }
    .head-r { text-align: right; font-size: 7px; color: #6b7280; }

    table.ata { width: 100%; border-collapse: collapse; }
    .ata th, .ata td { border: 1px solid #d1d5db; padding: 3px 4px; text-align: center; font-size: 7px; }
    .ata thead th { background: #f3f4f6; font-size: 6.5px; text-transform: uppercase; color: #374151; }
    .ata tbody tr.alt td { background: #fafafa; }
    .ata td.aluno { text-align: left; font-weight: bold; }
    .ata td.aluno small { color: #9ca3af; font-weight: normal; }

    .aprovado { color: #15803d; font-weight: bold; }
    .reprovado { color: #b91c1c; font-weight: bold; }
    .sem-res { color: #9ca3af; }

    .assinaturas { margin-top: 46px; width: 100%; }
    .assinaturas td { width: 40%; border: none; text-align: center; font-size: 8px; padding-top: 4px; }
    .assinaturas .linha { border-top: 1px solid #374151; margin: 0 30px; padding-top: 3px; }
    .assinaturas .espaco { width: 20%; }

    .footer { margin-top: 12px; border-top: 1px solid #e5e7eb; padding-top: 4px; font-size: 7px; color: #9ca3af; }
</style>
</head>
<body>
    <div class="head">
        <table>
            <tr>
                <td style="width:80px;vertical-align:middle;">
                    @include('pdf._logo', ['escola' => $turma->escola, 'style' => 'display:block;max-height:46px;max-width:74px;'])
                </td>
                <td>
                    <h1>Ata Final de Resultados — {{ $turma->nome }}</h1>
                    <div class="sub">
                        {{ $turma->escola->nome ?? '' }} · Ano letivo {{ $turma->anoLetivo->ano ?? '' }}
                        · {{ $turma->etapa->nome ?? '' }} · {{ $turma->turno ?? '' }}
                    </div>
                </td>
                <td class="head-r">Emitido em<br>{{ now()->format('d/m/Y') }}</td>
            </tr>
        </table>
    </div>

    <table class="ata">
        <thead>
            <tr>
                <th style="width:24px;">Nº</th>
                <th style="text-align:left;">Aluno</th>
                @foreach($disciplinas as $disciplina)
                    <th>{{ \Illuminate\Support\Str::limit($disciplina->nome, 12) }}</th>
                @endforeach
                <th style="width:44px;">Freq. %</th>
                <th style="width:60px;">Resultado</th>
            </tr>
        </thead>
        <tbody>
            @foreach($matriculas as $matricula)
                @php $resultado = $resultados[$matricula->id] ?? null; @endphp
                <tr class="{{ $loop->even ? 'alt' : '' }}">
                    <td>{{ $matricula->numero_chamada ?? $loop->iteration }}</td>
                    <td class="aluno">{{ $matricula->aluno->pessoa->nome ?? 'Aluno' }}</td>
                    @foreach($disciplinas as $disciplina)
                        @php $media = $medias["{$matricula->id}:{$disciplina->id}"] ?? null; @endphp
                        <td>{{ $media !== null ? number_format($media, 1, ',', '.') : '—' }}</td>
                    @endforeach
                    @php $freq = $frequencias[$matricula->id] ?? null; @endphp
                    <td>{{ $freq && $freq['pct'] !== null ? number_format($freq['pct'], 1, ',', '.') : '—' }}</td>
                    <td class="{{ $resultado === 'aprovado' ? 'aprovado' : ($resultado === 'reprovado' ? 'reprovado' : 'sem-res') }}">
                        {{ $resultado === 'aprovado' ? 'APROVADO' : ($resultado === 'reprovado' ? 'REPROVADO' : '—') }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p style="font-size:7px;color:#6b7280;margin-top:8px;">
        Documento oficial de encerramento do ano letivo {{ $turma->anoLetivo->ano ?? '' }}, registrando as médias finais
        por disciplina, a frequência percentual e o resultado final de cada aluno matriculado na turma {{ $turma->nome }}.
        A ausência de resultado indica dados insuficientes (avaliações pendentes) à data de emissão.
    </p>

    <table class="assinaturas">
        <tr>
            <td><div class="linha">Direção</div></td>
            <td class="espaco"></td>
            <td><div class="linha">Secretaria Escolar</div></td>
        </tr>
    </table>

    <div class="footer">
        {{ $turma->escola->nome ?? '' }} — Ata final de resultados · {{ $turma->nome }} · {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
