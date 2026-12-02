<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>{{ $titulo }}</title>
<style>
    @page { margin: 34px 36px 40px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.35; }

    .head { border-bottom: 2px solid #1e40af; padding-bottom: 5px; margin-bottom: 9px; }
    .head table { width: 100%; border-collapse: collapse; }
    .head td { border: none; padding: 0; vertical-align: bottom; }
    h1 { font-size: 13px; margin: 0; color: #111827; }
    .head-r { text-align: right; font-size: 7px; color: #6b7280; }

    table.rel { width: 100%; border-collapse: collapse; }
    .rel th, .rel td { border: none; border-bottom: 1px solid #f3f4f6; padding: 3px 5px; text-align: left; font-size: 7.5px; }
    .rel thead th { border-bottom: 1px solid #d1d5db; background: #f3f4f6; font-size: 6.5px; text-transform: uppercase; color: #6b7280; }
    .rel tbody tr.alt td { background: #fafafa; }

    .footer { margin-top: 12px; border-top: 1px solid #e5e7eb; padding-top: 4px; font-size: 7px; color: #9ca3af; }
</style>
</head>
<body>
    <div class="head">
        <table>
            <tr>
                <td><h1>{{ $titulo }}</h1></td>
                <td class="head-r">Emitido em<br>{{ now()->format('d/m/Y H:i') }}</td>
            </tr>
        </table>
    </div>

    <table class="rel">
        <thead>
            <tr>
                @foreach($cabecalhos as $cabecalho)
                    <th>{{ $cabecalho }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($linhas as $linha)
                <tr class="{{ $loop->even ? 'alt' : '' }}">
                    @foreach($linha as $valor)
                        <td>{{ $valor }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($cabecalhos) }}" style="text-align:center;color:#9ca3af;">Sem registros para os filtros aplicados.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">{{ $titulo }} · {{ count($linhas) }} registro(s) · {{ now()->format('d/m/Y H:i') }}</div>
</body>
</html>
