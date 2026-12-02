<?php

namespace App\Mail;

use App\Models\Mensalidade;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * E-mail da regua de cobranca: lembrete de mensalidade a vencer,
 * no vencimento ou vencida, enviado aos responsaveis.
 */
class LembreteMensalidadeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Mensalidade $mensalidade,
        public string $nomeDestinatario,
        public int $dias,
    ) {}

    public function envelope(): Envelope
    {
        $assunto = $this->dias > 0
            ? 'Mensalidade vencida'
            : 'Lembrete de mensalidade';

        return new Envelope(subject: $assunto.' — '.$this->alunoNome());
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.financeiro.lembrete-mensalidade',
            with: [
                'competenciaFormatada' => \Carbon\Carbon::createFromFormat('Y-m', $this->mensalidade->competencia)->format('m/Y'),
                'valorFormatado' => 'R$ '.number_format((float) $this->mensalidade->valor, 2, ',', '.'),
                'vencido' => $this->dias > 0,
                'portalUrl' => route('portal.financeiro'),
            ],
        );
    }

    private function alunoNome(): string
    {
        return $this->mensalidade->matricula?->aluno?->pessoa?->nome ?? 'aluno';
    }
}
