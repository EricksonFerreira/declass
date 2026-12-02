<?php

namespace App\Services\Pagamentos;

use App\Contracts\GatewayPagamento;
use Illuminate\Support\Facades\Http;

/**
 * Integracao Asaas (https://asaas.com/api/v3).
 * Boleto e Pix: cria/atualiza o customer pelo CPF e gera o payment;
 * a baixa chega pelo webhook ou pela sincronizacao (consultar).
 */
class AsaasGateway implements GatewayPagamento
{
    private const STATUS_PAGOS = ['RECEIVED', 'CONFIRMED', 'RECEIVED_IN_CASH'];

    private const STATUS_VENCIDOS = ['OVERDUE'];

    private const STATUS_CANCELADOS = ['DELETED', 'REFUNDED', 'REFUND_REQUESTED'];

    public function __construct(
        private readonly string $apiKey,
        private readonly string $ambiente = 'sandbox'
    ) {}

    public function cobrar(array $dados): array
    {
        $valor = (float) ($dados['valor'] ?? 0);
        $customer = $dados['customer'] ?? [];
        $metodo = strtoupper((string) ($dados['metodo'] ?? 'BOLETO'));

        if ($valor <= 0 || empty($customer['cpf_cnpj'])) {
            return ['ok' => false, 'erro' => 'Valor ou CPF/CNPJ do pagador invalido.'];
        }

        $customerId = $this->upsertCustomer($customer);
        if (! $customerId) {
            return ['ok' => false, 'erro' => 'Falha ao cadastrar o pagador no Asaas.'];
        }

        $payload = [
            'customer' => $customerId,
            'billingType' => $metodo,
            'value' => $valor,
            'dueDate' => $dados['vencimento'] ?? now()->addDays(1)->toDateString(),
            'description' => $dados['descricao'] ?? 'Mensalidade escolar',
            'externalReference' => (string) ($dados['referencia'] ?? ''),
            'postalService' => false,
        ];

        // Encargos por atraso: multa (percentual fixo) e juros (% ao mes, pro rata die).
        if (($multa = (float) ($dados['multa_percentual'] ?? 0)) > 0) {
            $payload['fine'] = ['value' => $multa, 'type' => 'PERCENTAGE'];
        }
        if (($juros = (float) ($dados['juros_mes_percentual'] ?? 0)) > 0) {
            $payload['interest'] = ['value' => $juros];
        }

        $r = $this->http()->post('/payments', $payload);
        if (! $r->successful()) {
            return ['ok' => false, 'erro' => $this->erro($r)];
        }

        $p = $r->json();
        $saida = [
            'ok' => true,
            'payment_id' => $p['id'],
            'status' => $p['status'] ?? 'PENDING',
            'boleto_url' => $p['bankSlipUrl'] ?? $p['invoiceUrl'] ?? null,
            'linha_digitavel' => $p['identificationField'] ?? null,
            'pix_copia_cola' => null,
            'pix_qr_base64' => null,
        ];

        if ($metodo === 'PIX') {
            $saida = array_merge($saida, $this->pixDados($p['id']));
        }

        return $saida;
    }

    public function consultar(string $paymentId): array
    {
        $r = $this->http()->get("/payments/{$paymentId}");
        if (! $r->successful()) {
            return ['ok' => false, 'erro' => $this->erro($r)];
        }

        $p = $r->json();
        $saida = [
            'ok' => true,
            'status' => $p['status'] ?? null,
            'pago_em' => $p['paymentDate'] ?? $p['confirmedDate'] ?? $p['clientPaymentDate'] ?? null,
            'valor_recebido' => $p['netValue'] ?? $p['value'] ?? null,
            'boleto_url' => $p['bankSlipUrl'] ?? $p['invoiceUrl'] ?? null,
            'linha_digitavel' => $p['identificationField'] ?? null,
            'billing_type' => $p['billingType'] ?? null,
        ];

        // Quando o pagador escolheu Pix na fatura (ou a cobranca ja nasceu Pix),
        // aproveita a consulta para preencher copia-cola/QR se ainda nao temos.
        if (($p['billingType'] ?? null) === 'PIX') {
            $saida = array_merge($saida, $this->pixDados($paymentId));
        }

        return $saida;
    }

    public function cancelar(string $paymentId): array
    {
        $r = $this->http()->delete("/payments/{$paymentId}");

        return $r->successful()
            ? ['ok' => true]
            : ['ok' => false, 'erro' => $this->erro($r)];
    }

    /** Status interno traduzido para o fluxo do Declass. */
    public static function traduzStatus(?string $status): ?string
    {
        return match (true) {
            in_array($status, self::STATUS_PAGOS, true) => 'recebida',
            in_array($status, self::STATUS_VENCIDOS, true) => 'vencida',
            in_array($status, self::STATUS_CANCELADOS, true) => 'cancelada',
            default => 'pendente',
        };
    }

    /** Copia-cola e QR (base64) do Pix de uma cobranca; vazios se ainda nao gerados. */
    private function pixDados(string $paymentId): array
    {
        $qr = $this->http()->get("/payments/{$paymentId}/pixQrCode");
        if (! $qr->successful()) {
            return [];
        }

        return array_filter([
            'pix_copia_cola' => $qr->json('payload'),
            'pix_qr_base64' => $qr->json('encodedImage'),
        ]);
    }

    private function upsertCustomer(array $c): ?string
    {
        $cpf = preg_replace('/\D/', '', (string) ($c['cpf_cnpj'] ?? ''));

        $busca = $this->http()->get('/customers', ['cpfCnpj' => $cpf]);
        if ($busca->successful() && ($busca->json('totalCount') ?? 0) > 0) {
            return $busca->json('data.0.id');
        }

        $r = $this->http()->post('/customers', [
            'name' => $c['nome'] ?? 'Responsável',
            'cpfCnpj' => $cpf,
            'email' => $c['email'] ?? null,
            'phone' => $c['telefone'] ?? null,
            'notificationDisabled' => false,
        ]);

        return $r->successful() ? $r->json('id') : null;
    }

    private function http()
    {
        return Http::withHeaders(['access_token' => $this->apiKey])
            ->timeout(20)
            ->baseUrl($this->ambiente === 'producao'
                ? 'https://api.asaas.com/v3'
                : 'https://sandbox.asaas.com/api/v3');
    }

    private function erro($r): string
    {
        return $r->json('errors.0.description') ?? ('Asaas HTTP '.$r->status());
    }
}
