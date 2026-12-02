<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Lembrete de mensalidade</title>
<style>
  body { margin:0; padding:0; background:#f4f6f9; font-family:'Segoe UI', Arial, sans-serif; color:#333; }
  .wrapper { max-width:600px; margin:32px auto; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 2px 12px rgba(0,0,0,.08); }
  .header { background:#0a1628; padding:32px 40px; text-align:center; }
  .header h1 { color:#fff; font-size:1.4rem; margin:0; font-weight:700; letter-spacing:.01em; }
  .body { padding:36px 40px; }
  .greeting { font-size:1.05rem; font-weight:700; color:#0a1628; margin-bottom:12px; }
  p { font-size:.92rem; line-height:1.7; color:#444; margin:0 0 16px; }
  .info-box { background:#f0f4ff; border:1px solid #c7d7f8; border-radius:10px; padding:20px 24px; margin:24px 0; }
  .info-box .label { font-size:.75rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:#6b7280; margin-bottom:4px; }
  .info-box .value { font-size:.95rem; font-weight:700; color:#0a1628; margin-bottom:12px; }
  .info-box .value:last-child { margin-bottom:0; }
  .vencida { color:#b91c1c; }
  .cta { text-align:center; margin:28px 0 8px; }
  .cta a { display:inline-block; background:#0a1628; color:#fff !important; text-decoration:none; font-weight:700; font-size:.92rem; padding:12px 28px; border-radius:8px; }
  .footer { background:#f8fafc; border-top:1px solid #e5e7eb; padding:20px 40px; text-align:center; font-size:.78rem; color:#9ca3af; line-height:1.6; }
</style>
</head>
<body>
<div class="wrapper">
  <div class="header">
    <h1>{{ $vencido ? 'Mensalidade vencida' : 'Lembrete de mensalidade' }}</h1>
  </div>

  <div class="body">
    <div class="greeting">Olá, {{ $nomeDestinatario }}!</div>

    @if ($vencido)
      <p>
        A mensalidade de <strong>{{ $mensalidade->matricula?->aluno?->pessoa?->nome ?? 'seu(sua) filho(a)' }}</strong>
        venceu em <strong>{{ $mensalidade->vencimento->format('d/m/Y') }}</strong> e ainda está em aberto.
        Regularize para evitar encargos por atraso.
      </p>
    @elseif ($dias === 0)
      <p>
        A mensalidade de <strong>{{ $mensalidade->matricula?->aluno?->pessoa?->nome ?? 'seu(sua) filho(a)' }}</strong>
        <strong>vence hoje</strong> ({{ $mensalidade->vencimento->format('d/m/Y') }}).
      </p>
    @else
      <p>
        Lembrete: a mensalidade de <strong>{{ $mensalidade->matricula?->aluno?->pessoa?->nome ?? 'seu(sua) filho(a)' }}</strong>
        vence em <strong>{{ $mensalidade->vencimento->format('d/m/Y') }}</strong>.
      </p>
    @endif

    <div class="info-box">
      <div class="label">Competência</div>
      <div class="value">{{ $competenciaFormatada }}</div>

      <div class="label">Valor</div>
      <div class="value {{ $vencido ? 'vencida' : '' }}">{{ $valorFormatado }}</div>

      <div class="label">Vencimento</div>
      <div class="value">{{ $mensalidade->vencimento->format('d/m/Y') }}</div>
    </div>

    <p>
      Você pode pagar por boleto, Pix ou cartão de crédito direto pelo portal
      da família — a baixa é automática após o pagamento.
    </p>

    <div class="cta">
      <a href="{{ $portalUrl }}">Acessar o portal da família</a>
    </div>
  </div>

  <div class="footer">
    Este é um e-mail automático enviado pela escola por meio da plataforma. Em caso de dúvidas, procure a secretaria.
  </div>
</div>
</body>
</html>
