<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Informe de Pagamentos {{ $ano }} — {{ $aluno->pessoa->nome ?? 'Aluno' }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222; }
    .cab { text-align: center; border-bottom: 3px double #1d4ed8; padding-bottom: 10px; margin-bottom: 20px; }
    .cab h1 { font-size: 17px; margin: 0; color: #1d4ed8; text-transform: uppercase; }
    .cab h2 { font-size: 13px; margin: 4px 0 0; font-weight: normal; color: #444; }
    .cab .end { font-size: 10px; color: #666; margin-top: 4px; }
    .titulo { text-align: center; font-size: 14px; font-weight: bold; letter-spacing: 1px; margin: 16px 0 14px; }
    table.dados { width: 100%; border-collapse: collapse; margin: 10px 0 16px; }
    table.dados td { border: 1px solid #bbb; padding: 6px 10px; }
    table.dados td.lbl { background: #f1f5f9; font-weight: bold; width: 32%; font-size: 10px; text-transform: uppercase; }
    table.valores { width: 100%; border-collapse: collapse; margin: 14px 0; }
    table.valores th { background: #1d4ed8; color: #fff; padding: 6px 10px; font-size: 10px; text-transform: uppercase; text-align: left; }
    table.valores td { border: 1px solid #ccc; padding: 5px 10px; font-size: 11px; }
    table.valores tr.total td { background: #f1f5f9; font-weight: bold; font-size: 12px; }
    .texto { line-height: 1.6; text-align: justify; margin-bottom: 14px; font-size: 11px; }
    .assinatura { margin-top: 60px; text-align: center; }
    .assinatura .linha { border-top: 1px solid #333; width: 300px; margin: 0 auto; padding-top: 6px; font-size: 10px; color: #555; }
    .rodape { margin-top: 24px; font-size: 9px; color: #888; text-align: center; }
</style>
</head>
<body>
    @php
        $escolaDoc = $aluno->escola;
    @endphp

    <div class="cab">
        @include('pdf._logo', ['escola' => $escolaDoc])
        <h1>{{ $escolaDoc->nome ?? 'Escola' }}</h1>
        @if($escolaDoc?->cnpj)<div class="end">CNPJ: {{ $escolaDoc->cnpj }}</div>@endif
        @if($escolaDoc?->endereco)<div class="end">{{ $escolaDoc->endereco }}</div>@endif
        <h2>Informe de Pagamentos — Imposto de Renda {{ $ano }}</h2>
    </div>

    <div class="titulo">DECLARAÇÃO DE VALORES RECEBIDOS — ANO-CALENDÁRIO {{ $ano }}</div>

    <p class="texto">
        Declaramos, para fins de comprovação junto à Receita Federal do Brasil, que recebemos
        no ano-calendário de {{ $ano }} os valores abaixo discriminados, referentes a serviços
        educacionais do(a) aluno(a) identificado(a) a seguir.
    </p>

    <table class="dados">
        <tr>
            <td class="lbl">Aluno(a)</td>
            <td>{{ $aluno->pessoa->nome ?? '—' }}@if($aluno->registro_academico) — RA {{ $aluno->registro_academico }}@endif</td>
        </tr>
        <tr>
            <td class="lbl">Responsável financeiro</td>
            <td>
                {{ $responsavel?->pessoa?->nome ?? '—' }}
                @if($responsavel?->pessoa?->cpf) — CPF {{ $responsavel->pessoa->cpf }}@endif
            </td>
        </tr>
    </table>

    <table class="valores">
        <thead>
            <tr>
                <th style="width: 22%;">Data do pagamento</th>
                <th>Discriminação</th>
                <th style="width: 18%; text-align: right;">Valor (R$)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($linhas as $linha)
                <tr>
                    <td>{{ $linha['data']->format('d/m/Y') }}</td>
                    <td>{{ $linha['descricao'] }}</td>
                    <td style="text-align: right;">{{ number_format($linha['valor'], 2, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" style="text-align: center; color: #777;">Nenhum pagamento registrado neste ano-calendário.</td>
                </tr>
            @endforelse
            <tr class="total">
                <td colspan="2">TOTAL RECEBIDO EM {{ $ano }}</td>
                <td style="text-align: right;">R$ {{ number_format($total, 2, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <p class="texto" style="font-style: italic; color: #555;">
        Total por extenso: {{ \App\Support\ValorExtenso::converter((float) $total) }}.
    </p>

    <div class="assinatura">
        <div style="margin-bottom: 40px; font-size: 11px;">{{ $escolaDoc?->cidade ?? '' }}@if($escolaDoc?->cidade),@endif {{ now()->format('d/m/Y') }}</div>
        <div class="linha">{{ $escolaDoc->nome ?? 'Escola' }} — Secretaria</div>
    </div>

    <div class="rodape">
        Documento emitido eletronicamente pela plataforma DECLASS em {{ now()->format('d/m/Y H:i') }}.
    </div>
</body>
</html>
