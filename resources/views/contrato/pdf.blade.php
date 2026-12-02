<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Contrato de Matrícula #{{ $contrato->id }}</title>
<style>
    @page { margin: 46px 52px 52px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1f2937; line-height: 1.55; }

    .head { border-bottom: 2px solid #1e40af; padding-bottom: 6px; margin-bottom: 14px; }
    .head table { width: 100%; border-collapse: collapse; }
    .head td { border: none; padding: 0; vertical-align: bottom; }
    .head-r { text-align: right; font-size: 7.5px; color: #6b7280; }

    .conteudo { white-space: pre-line; text-align: justify; }

    .assinatura-box { margin-top: 26px; border: 1px solid #d1d5db; border-radius: 6px; padding: 10px 12px; }
    .assinatura-box h2 { font-size: 9px; margin: 0 0 6px; color: #1e40af; text-transform: uppercase; letter-spacing: .5px; }
    .assinatura-box table { width: 100%; border-collapse: collapse; }
    .assinatura-box td { padding: 2px 6px 2px 0; font-size: 8.5px; vertical-align: top; }
    .assinatura-box .rotulo { color: #6b7280; width: 110px; font-size: 7px; text-transform: uppercase; }
    .hash { font-size: 7px; color: #6b7280; word-break: break-all; margin-top: 6px; }

    .pendente { color: #b45309; font-weight: bold; }
    .footer { margin-top: 16px; border-top: 1px solid #e5e7eb; padding-top: 4px; font-size: 7px; color: #9ca3af; }
</style>
</head>
<body>
    <div class="head">
        <table>
            <tr>
                <td style="width:80px;vertical-align:middle;">
                    @include('pdf._logo', ['escola' => $escola, 'style' => 'display:block;max-height:46px;max-width:74px;'])
                </td>
                <td>
                    <strong style="font-size:12px;">Contrato de Matrícula #{{ $contrato->id }}</strong>
                    <div style="color:#6b7280;font-size:8px;">{{ $escola->nome ?? '' }} · Gerado em {{ $contrato->created_at?->format('d/m/Y H:i') }}</div>
                </td>
                <td class="head-r">Documento gerado<br>eletronicamente</td>
            </tr>
        </table>
    </div>

    <div class="conteudo">{{ $contrato->conteudo }}</div>

    <div class="assinatura-box">
        <h2>Registro de assinatura eletrônica</h2>
        @if($contrato->status === 'assinado')
            <table>
                <tr><td class="rotulo">Assinante</td><td><strong>{{ $contrato->assinante_nome }}</strong></td></tr>
                <tr><td class="rotulo">CPF</td><td>{{ $contrato->assinante_cpf }}</td></tr>
                <tr><td class="rotulo">Data e hora</td><td>{{ $contrato->assinado_em?->format('d/m/Y H:i:s') }}</td></tr>
                <tr><td class="rotulo">Endereço IP</td><td>{{ $contrato->assinante_ip }}</td></tr>
                <tr><td class="rotulo">Dispositivo</td><td>{{ $contrato->assinante_user_agent }}</td></tr>
            </table>
            <div class="hash">Hash de verificação (SHA-256): {{ $contrato->hash_verificacao }}</div>
        @else
            <span class="pendente">Documento ainda não assinado — situação: {{ $contrato->status_label }}.</span>
        @endif
    </div>

    <div class="footer">
        Contrato de matrícula #{{ $contrato->id }} · {{ $escola->nome ?? '' }} · emitido em {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
