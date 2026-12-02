# DeClass — Funcionalidades implementadas (documentação para geração de testes)

Documento de referência de todas as funcionalidades competitivas implementadas no sistema, com o que cada uma faz, como foi configurada e onde testar. Cada seção indica arquivos-chave, rotas, permissões, tabelas e comportamento esperado — use para gerar testes de feature/unit.

> Convenções do sistema relevantes para testes: multi-tenant com escopo global automático por `empresa_id` (resolvido via `EmpresaContext`); permissões por perfil (roles por tenant) checadas por middleware `can:` nas rotas; colunas de auditoria `created_by`/`updated_by` via trait `HasAuditColumns`; views seguem AdminLTE/Bootstrap e recebem só variáveis preparadas no controller.

---

## B1 — Pagamento online no portal da família (boleto/PIX/cartão)

**O que faz:** o responsável vê no portal as mensalidades com os dados de pagamento gerados no gateway (Asaas): link do boleto (`boleto_url`), linha digitável, PIX copia-e-cola e QR code. Modal de pagamento na tela de mensalidades do portal.

**Configuração:** empresa configura gateway em `admin/integracoes` (`EmpresaIntegracaoController`): `gateway_pagamento=asaas`, `gateway_api_key`, `gateway_ambiente` (sandbox/producao), `gateway_webhook_token`. Colunas em `mensalidades`: `boleto_url`, `linha_digitavel`, `pix_copia_cola`, `pix_qr_code` (base64/URL), `metodo_pagamento`, `gateway_payment_id`.

**Como testar:** gerar cobrança para uma mensalidade (secretaria, tela de mensalidades — dropdown de métodos: boleto, PIX, cartão, todos) → verificar colunas preenchidas → abrir portal do responsável → modal exibe os dados. Webhook Asaas (`webhook.asaas`) baixa a mensalidade automaticamente.

**Arquivos:** `app/Services/Gateways/AsaasGateway.php`, `app/Services/MensalidadeCobrancaService.php`, `resources/views/portal/mensalidades.blade.php`, `resources/views/admin/mensalidade/index.blade.php`.

## B2 — Cobrança por cartão de crédito

**O que faz:** secretaria pode gerar a cobrança da mensalidade com método `CREDIT_CARD` ou `UNDEFINED` (todos os meios — cliente escolhe no link Asaas).

**Como testar:** dropdown "Gerar cobrança" na listagem de mensalidades oferece as opções; escolher cartão → Asaas cria payment com billingType correspondente; `metodo_pagamento` gravado na mensalidade.

## B3 — Juros e multa automáticos por atraso

**O que faz:** cobranças geradas no gateway levam multa (%) e juros ao mês (%) configuráveis por empresa, com limites legais (multa ≤ 2%, juros ≤ 1% a.m.).

**Configuração:** campos `cobranca_multa_percentual`, `cobranca_juros_mes_percentual` em `empresas`, editados na tela de integrações. Enviados no payload da cobrança (`fine`, `interest` no Asaas).

**Como testar:** configurar multa 2% e juros 1% → gerar cobrança → payload ao gateway contém os encargos; validação rejeita valores acima dos limites legais.

## B4 — Régua de cobrança configurável multicanal

**O que faz:** regras escalonadas de lembrete de cobrança por empresa: quantos dias antes/depois do vencimento, canal (in-app, e-mail, WhatsApp) e texto personalizado. O comando agendado `LembrarVencimentosCommand` roda diariamente, avalia as regras e dispara os toques — sem duplicar envio já registrado (`regua_cobranca_envios`).

**Configuração:** tabela `regua_cobrancas` (empresa_id, nome, dias_offset — negativo antes/positivo depois do vencimento, canal_inapp/canal_email/canal_whatsapp, mensagem, ativo); CRUD em `ReguaCobrancaController` (`financeiro/regua-cobranca`). Regras padrão criadas para novos tenants.

**Como testar:** criar regra -3 dias com e-mail → mensalidade vencendo em 3 dias → rodar `php artisan lembretes:vencimentos` (verificar nome do comando) → e-mail enfileirado + envio registrado; rodar de novo → não duplica. Teste existente atualizado: ver `tests/Feature` (lembretes).

**Arquivos:** `app/Models/ReguaCobranca.php`, `app/Models/ReguaCobrancaEnvio.php`, `app/Console/Commands/LembrarVencimentosCommand.php`, `app/Mail/LembreteMensalidadeMail.php`, `resources/views/financeiro/regua-cobranca*.blade.php`.

## B5 — Renegociação de dívidas

**O que faz:** secretaria seleciona mensalidades vencidas/em aberto de um aluno e gera novo parcelamento: as originais são canceladas (estorno/vínculo) e novas mensalidades criadas com rateio centavo-perfeito do total (com juros/desconto opcionais). Modelo preserva vínculo `renegociacao_itens`.

**Configuração:** tabelas `renegociacoes` + `renegociacao_itens`; rotas `renegociacao.index/create/store`; botão no extrato do aluno quando há dívidas.

**Como testar:** aluno com 3 mensalidades vencidas (total R$ 2.450) → renegociar em 3x com entrada → soma das parcelas == total ao centavo; originais com status cancelado/renegociado; extrato mostra novas. Teste existente cobre o rateio (816,67 + 816,67 + 816,66).

**Arquivos:** `app/Models/Renegociacao.php`, `app/Models/RenegociacaoItem.php`, `app/Services/RenegociacaoService.php`, `app/Http/Controllers/RenegociacaoController.php`, `resources/views/financeiro/renegociacao/`.

## B6 — Informe anual de imposto de renda

**O que faz:** declaração PDF anual de valores pagos (mensalidades + taxas) por aluno/responsável, para o responsável usar na declaração de IR — self-service no portal e emissão pela secretaria.

**Configuração:** `DeclaracaoIrService` consolida pagamentos do ano; rotas `portal` (responsável) e admin (`mensalidade.declaracao-ir`); view `mensalidade/declaracao-ir-pdf.blade.php`; permissões via migration `2026_12_24_000006`.

**Como testar:** pagar mensalidades em 2025 → portal do responsável lista anos disponíveis → baixar PDF 2025 → total pago confere com as mensalidades baixadas; apenas mensalidades pagas entram no cálculo.

## B7 — Ata final de resultados e ficha individual

**O que faz:** PDF oficial da turma com médias finais e resultado (aprovado/reprovado) de todos os alunos, com linha de assinatura (ata final); PDF individual com dados de identificação do aluno + histórico de notas/frequência (ficha individual).

**Configuração:** métodos `ataFinal`/`fichaIndividual` em `BoletimController`; rotas `boletim.turma.ata`/`boletim.aluno.ficha`; views em `resources/views/boletim/`; permissões migration `2026_12_24_000007`.

**Como testar:** turma com notas lançadas → ata final lista alunos em ordem com médias e resultado conforme média mínima da escola; ficha individual traz dados pessoais + disciplinas.

## B8 — Exportação Excel/PDF dos relatórios gerenciais

**O que faz:** os 4 relatórios gerenciais (inadimplência, frequência, aproveitamento, transporte) exportam em Excel (PhpSpreadsheet) e PDF respeitando os filtros aplicados na tela (sessão).

**Configuração:** `app/Services/RelatorioExportService.php` compartilhado; view `pdf/relatorio-generico.blade.php`; rotas `*.exportar` nos 4 controllers; permissões migration `2026_12_24_000008`.

**Como testar:** aplicar filtro de turma no relatório de frequência → exportar Excel → arquivo contém apenas linhas filtradas, cabeçalhos corretos; exportar PDF abre documento formatado.

## B9 — Workflow de solicitação de bolsa

**O que faz:** família solicita bolsa pelo portal (tipo percentual/valor, justificativa, documento opcional); secretaria analisa fila, aprova ou nega; ao aprovar, aplica `bolsa_tipo`/`bolsa_percentual`/`bolsa_valor` na matrícula automaticamente (afetando próximas mensalidades).

**Configuração:** tabela `solicitacoes_bolsa` (status pendente/aprovada/negada); `BolsaSolicitacaoController` + `portal/bolsas.blade.php` + `bolsa_solicitacao/index.blade.php`.

**Como testar:** responsável solicita 50% → aparece pendente na fila da secretaria → aprovar → matrícula fica com bolsa 50% e solicitação aprovada; próxima mensalidade gerada com desconto; negar exige/registra motivo.

---

## Item 1 — PWA (app mobile)

**O que faz:** portal/sistema instalável como app na tela inicial do celular (Android/iOS): manifest com nome/ícones, service worker com cache de assets estáticos, página offline de fallback e prompt de instalação.

**Configuração:** `public/manifest.webmanifest`, `public/sw.js`, `public/offline.html`, ícones em `public/pwa/`; registro do SW e meta tags em `resources/views/vendor/adminlte/page.blade.php`.

**Como testar:** abrir o sistema no Chrome mobile → menu "Adicionar à tela inicial" → ícone DeClass correto; desligar rede → navegação cai na página offline; assets carregam do cache.

## Item 2 — CRM / funil de captação

**O que faz:** funil de vendas de matrículas com kanban drag-and-drop: etapas personalizáveis, leads com dados do aluno interessado/responsável, timeline de interações (follow-up com data), origem do lead, temperatura/valor potencial, conversão em matrícula.

**Configuração:** tabelas `crm_funil_etapas`, `crm_leads`, `crm_lead_interacoes` (migration `000003`); `CrmCaptacaoController`; rotas em `routes/grupos/crm.php`; views `crm/index.blade.php` (kanban) e `crm/show.blade.php` (timeline); menu "Captação (CRM)"; permissões migration `000004`. Etapas padrão criadas por tenant.

**Como testar:** criar lead → aparece na primeira etapa do kanban → arrastar para outra etapa persiste (Ajax) → registrar interação com follow-up → lead aparece com data de retorno; converter gera vínculo; excluir etapa com leads é bloqueado ou move leads.

## Item 3 — Contrato de matrícula com assinatura eletrônica

**O que faz:** gera contrato de prestação de serviços educacionais a partir da matrícula (dados do aluno, responsável, plano, valores, bolsa, ano letivo); responsável assina eletronicamente no portal digitando o nome completo (com IP/data/user-agent registrados); PDF do contrato com quadro de assinatura.

**Configuração:** tabela `contratos` (migration `000007`); `ContratoService` monta o texto; `ContratoController` admin; portal `portal/contratos` + `portal/contrato-assinar.blade.php`; menu em Matrículas; campos: `assinado_em`, `assinante_nome`, `assinante_ip`, `status` (pendente/assinado/cancelado).

**Como testar:** gerar contrato para matrícula → responsável vê pendente no portal → assinar com nome divergente do responsável deve falhar (validação) → assinar corretamente → status assinado + PDF mostra assinatura e hash; contrato já assinado não aceita nova assinatura.

## Item 4+5 — WhatsApp na régua de cobrança

**O que faz:** além de in-app/e-mail, as regras da régua podem canalizar cobrança por WhatsApp: o comando diário enfileira mensagens com texto personalizado + link `wa.me` na fila `whatsapp_mensagens`; a secretaria abre a central (Financeiro → WhatsApp), clica cada conversa no celular/WhatsApp Web e marca como enviada. **Dois modos**: assistido (padrão, wa.me manual) ou **automático via Evolution API** — configurado em Integrações (URL + instância + chave), o comando `whatsapp:enviar-pendentes` roda a cada 15 minutos e dispara sozinho, com até 3 tentativas antes de marcar erro.

**Configuração:** tabela `whatsapp_mensagens` (migration `000005`: telefone, mensagem, link_wa, status pendente/enviada/erro, mensalidade/regra); campo `canal_whatsapp` em `regua_cobrancas`; `WhatsappCobrancaController` + `financeiro/whatsapp-cobranca.blade.php`; telefone vem do responsável financeiro (normalizado para formato internacional 55+DDD).

**Como testar:** regra com canal WhatsApp → rodar comando → mensagem na fila com link wa.me correto (telefone só dígitos) → central lista pendentes → marcar enviada sai da fila; sem telefone do responsável vira erro/ignorado sem quebrar o comando.

## Item 6 — NFS-e (fila de emissão + adapter)

**O que faz:** fila de emissão de notas fiscais de serviço das mensalidades recebidas. Dois modos: **manual** (secretaria emite no portal da prefeitura e registra número/código de verificação no painel) e **agregador** (envio automático via API REST de intermediador — Focus NFe, eNotas, NFE.io etc., com contrato genérico POST `/nfse` + consulta de retorno). Opção de enfileirar automaticamente na baixa da mensalidade.

**Configuração:** tabela `nfse_emissoes` + campos em `empresas` (`nfse_provedor`, `nfse_api_url`, `nfse_api_token`, `nfse_inscricao_municipal`, `nfse_codigo_servico`, `nfse_emitir_automatico`); config em `admin/integracoes`; painel `financeiro/nfse` (`NfseController`): reenviar, registrar manual, cancelar; hook em `MensalidadeService::baixar()`; token do agregador só troca quando preenchido.

**Como testar:** configurar provedor manual + emissão automática → baixar mensalidade → emissão pendente na fila com tomador = responsável financeiro (ou aluno) → registrar manual com número → status emitida; configurar agregador (mock HTTP) → enviar → processando/emitida conforme resposta; erro da API grava `erro_mensagem` e permite reenvio; baixa sem config não enfileira nada nem quebra.

**Arquivos:** `app/Services/NfseService.php`, `app/Models/NfseEmissao.php`, `app/Http/Controllers/NfseController.php`, `resources/views/financeiro/nfse.blade.php`, migrations `000011`/`000012`.

## Item 7 — Confirmação de leitura de comunicados

**O que faz:** avisos/comunicados ganham botão "Confirmar leitura" no portal; admin vê quem leu/não leu por aviso (lista de leitores com data).

**Configuração:** tabela `aviso_leituras` (aviso_id, user_id, lida_em — migration `2026_12_25_000001`); botão em `portal/avisos`; `AvisoController@leituras` + `aviso/leituras.blade.php`; permissões migration `000002`.

**Como testar:** publicar aviso → responsável abre e confirma → registro único (clicar 2x não duplica) → tela admin do aviso lista responsável com data/hora e total de leitores vs. destinatários.

## Item 13 — API pública read-only

**O que faz:** API REST por tenant com autenticação Bearer token: alunos (lista/detalhe com matrículas), turmas, enturmação (alunos da turma com nº chamada), matrículas (filtros status/ano letivo), boletim por aluno (médias/frequência) e mensalidades (filtros status/competência). Paginação `per_page`/`page` (máx. 100).

**Configuração:** tabela `api_tokens` (hash SHA-256 — token em claro exibido só na criação, formato `dcl_*`); middleware `ApiTokenMiddleware` resolve tenant pelo token e fixa `EmpresaContext` (escopo global vale nas queries); gestão em `admin/configuracoes/api-tokens` (`ApiTokenController`) com link na tela de integrações; rotas em `routes/api.php` prefixo `/api/v1`; atualiza `ultimo_uso_em` a cada chamada.

**Como testar:** criar token → `GET /api/v1/alunos` com header correto retorna só alunos do tenant do token; sem token ou revogado → 401; `per_page=1000` clampa para 100; boletim de aluno sem matrícula ativa → 404 JSON; dados de outro tenant inacessíveis (escopo). Header: `Authorization: Bearer {token}`.

**Arquivos:** `app/Http/Controllers/Api/ApiPublicaController.php`, `app/Http/Middleware/ApiTokenMiddleware.php`, `app/Models/ApiToken.php`, `app/Http/Controllers/ApiTokenController.php`, `resources/views/empresa/api-tokens.blade.php`.

---

## Blindagem de armazenamento (storage)

**O que faz:** pipeline completo de proteção do disco de uploads por tenant: (1) toda imagem enviada é comprimida — redimensionada para no máximo 1600px no lado maior (sem upscale), orientação EXIF corrigida e convertida para webp q80 (documentos do aluno q85); PDFs/planilhas/zips passam sem processamento; (2) arquivos são apagados do disco quando o registro dono é excluído (anexos de entrega, materiais, solicitações, devoluções de livro, documentos) — inclusive em cascata quando uma tarefa ou aluno é excluído; (3) todos os uploads vivem sob `empresas/{id}/{modulo}/` — migration moveu os legados (`justificativas/`, `usuarios/foto`, `escolas/logo` etc.); (4) cota de storage por empresa (padrão 10 GB): contador incrementado/decrementado a cada upload/exclusão, aviso na UI aos 80%, bloqueio de novos uploads aos 100% com mensagem amigável (o resto do sistema segue funcionando), widget no dashboard da secretaria com barra de uso; (5) retenção: entregas de tarefa de anos letivos encerrados há 2+ anos são removidas semanalmente (documentos do aluno nunca entram), desligável por empresa.

**Configuração:** limites por contexto centralizados em `config/uploads.php` (tamanho máx., mimes, nº de arquivos) consumidos pelos Form Requests via `App\Support\UploadRules::contexto()`; compressão e cota em `app/Support/UploadStorage.php` (`putImage`/`putMixed`/`putFile`/`deleteFile`); contador em `empresas.storage_bytes_usados`/`storage_cota_bytes` via `StorageQuotaService`; galeria do site limitada a 20 imagens (`uploads.galeria_max`); flag `empresas.retencao_entregas`. Comandos: `storage:limpar-orfaos` (dry-run por padrão, `--force` remove — varre só os diretórios de upload conhecidos comparando com os paths referenciados no banco), `storage:recalcular-cotas` (noturno — corrige drift do contador varrendo o disco), `storage:aplicar-retencao` (semanal). Intervention Image v4 com driver GD.

**Como testar:** upload de foto de 3 MB grava webp com menos de 500 KB e dimensões máx. 1600px; imagem pequena não sofre upscale; PDF passa inalterado; excluir tarefa com entregas remove os arquivos do disco; empresa com cota esgotada tem upload rejeitado com mensagem clara e resto do sistema normal; widget da home exibe X GB de Y GB; `storage:limpar-orfaos --dry-run` lista somente arquivos sem referência no banco.

**Arquivos:** `app/Support/UploadStorage.php`, `app/Support/UploadRules.php`, `app/Services/StorageQuotaService.php`, `config/uploads.php`, `app/Console/Commands/{LimparOrfaos,RecalcularCotas,AplicarRetencao}StorageCommand.php`, `tests/Feature/StorageBlindagemTest.php`, migrations `2026_12_26_000001`/`000002`.

---

## B13 — Bloqueio de serviços do portal por inadimplência

**O que é:** quando há mensalidade vencida além da tolerância, serviços escolhidos do portal da família (horários, frequência, notas e turmas) exibem uma tela de bloqueio amigável orientando a regularizar. O financeiro nunca é bloqueado — a família precisa conseguir ver e pagar a pendência. Quitada a mensalidade, o acesso volta automaticamente.

**Configuração:** tela de Integrações da empresa → seção "Bloqueio por inadimplência": marque as áreas suspensas e a tolerância em dias após o vencimento (0 = bloqueia no dia seguinte). Serviços bloqueáveis definidos em `BloqueioInadimplenciaService::SERVICOS`.

**Como testar:** empresa sem configuração → portal normal; configurada com mensalidade vencida além da tolerância → área configurada mostra a tela de bloqueio e as demais continuam abertas; dentro da tolerância → acesso normal; quitar a mensalidade → acesso liberado.

**Arquivos:** `app/Services/BloqueioInadimplenciaService.php`, `resources/views/portal/bloqueado.blade.php`, migration `2026_12_27_000001`, `tests/Feature/Fase36/BloqueioInadimplenciaTest.php`.

---

## B12 — Rematrícula online self-service pelos pais

**O que é:** a secretaria abre a rematrícula online para um ano letivo de destino; a família vê um banner na home do portal e rematricula cada aluno escolhendo a turma — mesma regra da rematrícula em lote (não duplica matrícula, número de chamada sequencial, plano/bolsa copiados). Quem já está matriculado no ano de destino aparece como "Rematriculado".

**Configuração:** `Matrícula → Rematrícula` → card "Rematrícula online": ative o checkbox e escolha o ano letivo de destino.

**Como testar:** fechada → rota do portal retorna 404 e banner some; aberta → responsável vê banner e a tela com os filhos elegíveis; confirmar cria matrícula ativa no ano de destino com a turma escolhida; repetir não duplica; não permite rematricular aluno de outra família nem turma fora do ano de destino.

**Arquivos:** `app/Services/RematriculaOnlineService.php`, `resources/views/portal/rematricula.blade.php`, métodos `rematricula`/`rematriculaStore` no `PortalController`, migration `2026_12_27_000002`, `tests/Feature/Fase36/RematriculaOnlineTest.php`.

---

## Item 11 — IA assistente configurável (parecer descritivo)

**O que é:** integração com qualquer endpoint OpenAI-compatible (OpenAI, OpenRouter, Ollama, proxy Azure) por empresa. Primeiro recurso: parecer descritivo do aluno gerado com base nas médias reais por disciplina — o professor revisa, copia e ajusta; a IA redige, quem assina é o professor. Falha ou ausência de configuração degrada graciosamente (IA nunca quebra o fluxo).

**Configuração:** Integrações da empresa → seção "IA assistente": endpoint (vazio = OpenAI), chave da API, modelo (ex.: `gpt-4o-mini`) e ativar. Botão "Parecer IA" na tela do boletim do aluno.

**Como testar:** sem configurar → tela do parecer avisa e não oferece geração; com IA configurada e notas lançadas → gerar retorna texto coerente citando as médias reais; API fora do ar → tela responde normalmente sem texto.

**Arquivos:** `app/Services/IaService.php`, `app/Http/Controllers/ParecerIaController.php`, `resources/views/avaliacao/parecer.blade.php`, migrations `2026_12_27_000003`/`000004`, `tests/Feature/Fase36/ParecerIaTest.php`.

---

## B17 — Controle de cheques (custódia/liquidação)

**O que é:** registro dos cheques recebidos com fluxo `em_custodia → depositado → liquidado` (datas de cada transição), devolução antes da liquidação, vínculo opcional à conta a receber que o cheque paga, totais por status no topo e bloqueio de exclusão de cheque liquidado.

**Configuração:** menu Financeiro → Cheques. Perfis financeiro/secretaria recebem o acesso automaticamente.

**Como testar:** registrar cheque entra em custódia; não é possível liquidar sem passar pelo depósito; devolvido grava a data; liquidado não pode ser devolvido nem excluído; cheques de outro tenant não aparecem.

**Arquivos:** `app/Models/Cheque.php`, `app/Http/Controllers/ChequeController.php`, `resources/views/cheque/`, migrations `2026_12_27_000005`/`000006`, `tests/Feature/Fase36/ChequeTest.php`.

---

## B10 — Agendamento de atendimento pela coordenação

**O que é:** a equipe (coordenação/secretaria) abre horários de atendimento com data, hora, duração e número de vagas; a família reserva pelo portal informando assunto e aluno relacionado. A vaga é consumida em tempo real, o cancelamento libera a vaga e a equipe dá baixa como realizado.

**Configuração:** menu Agendamentos (admin) — abrir horários. A família usa o card "Agendamento" na home do portal.

**Como testar:** aberto o horário, a família agenda e a vaga é consumida; slot cheio recusa nova reserva; cancelar libera a vaga; não é possível agendar aluno de outra família nem horário passado/inativo; equipe marca como realizado; slot com reservas ativas não pode ser removido.

**Arquivos:** `app/Models/Agendamento{Slot}.php`, `app/Http/Controllers/AgendamentoController.php`, métodos `agendamentos*` no `PortalController`, `resources/views/agendamento/` e `portal/agendamentos.blade.php`, migrations `2026_12_27_000007`/`000008`, `tests/Feature/Fase36/AgendamentoTest.php`.

---

## Item 14 — Conciliação bancária (import OFX/CSV + matching)

**O que é:** importação do extrato do Internet Banking em OFX ou CSV simples (`data;descrição;valor`, valor negativo = débito). Lançamentos são deduplicados por hash — reimportar o mesmo extrato nunca duplica. Créditos são casados automaticamente com contas a receber previstas por valor exato e vencimento a até 5 dias; confirmar o casamento baixa a conta como recebida na data do extrato (forma "transferência"). Lançamentos sem casamento (tarifas, débitos) podem ser ignorados. Lançamento já conciliado não é sugerido de novo para outra conta.

**Configuração:** menu Financeiro → Conciliação Bancária — sem configuração adicional.

**Como testar:** importar OFX grava créditos e débitos; reimportar não duplica; crédito de valor exato sugere a conta certa; conciliar baixa a conta como recebida na data do lançamento; CSV com vírgula decimal brasileira é interpretado; ignorar encerra o lançamento.

**Arquivos:** `app/Services/ConciliacaoService.php`, `app/Models/Conciliacao{Importacao,Lancamento}.php`, `app/Http/Controllers/ConciliacaoController.php`, `resources/views/conciliacao/`, migrations `2026_12_27_000009`/`000010`, `tests/Feature/Fase36/ConciliacaoTest.php`.

---

## Item 10 — Checkout da matrícula (taxa paga na hora)

**O que é:** quando a empresa configura o valor da taxa de matrícula, toda matrícula nova — manual, por rematrícula ou por aprovação de solicitação — gera automaticamente a cobrança da taxa com vencimento em 7 dias. Como a cobrança é uma mensalidade do sistema, todo o fluxo de pagamento já existente funciona sem código extra: a família paga no portal com PIX, boleto ou cartão, o webhook baixa sozinho e a régua de cobrança lembra. Idempotente — nunca duplica a taxa.

**Configuração:** Integrações da empresa → "Checkout da matrícula": informe o valor. Vazio = sem cobrança (padrão).

**Como testar:** configurado o valor, criar matrícula gera mensalidade "Taxa de matrícula" pendente; sem configurar, nada é gerado; reprocessar não duplica; a cobrança aparece no portal financeiro da família pagável como qualquer mensalidade.

**Arquivos:** `app/Services/TaxaMatriculaService.php`, hook `created` no `app/Models/Matricula.php`, migration `2026_12_27_000011`, `tests/Feature/Fase36/TaxaMatriculaTest.php`.

---

## B11 — Importação em massa de alunos e responsáveis (CSV)

**O que é:** upload de CSV com colunas `nome_aluno, data_nascimento, nome_responsavel, cpf_responsavel, telefone_responsavel, email_responsavel, parentesco` (separador `;` ou `,`). Preview linha a linha com validação antes de gravar; confirmação reprocessa o arquivo (sem estado em sessão). Responsável é deduplicado pelo CPF — irmãos no arquivo compartilham o mesmo responsável e CPF já cadastrado é reutilizado; aluno com mesmo nome+nascimento no tenant é pulado.

**Configuração:** menu Importação em Massa — sem configuração adicional.

**Como testar:** CSV válido importa alunos e agrupa irmãos no mesmo responsável; linhas com erro são sinalizadas no preview e ignoradas; reimportar o mesmo arquivo não duplica; responsável com CPF já cadastrado é reutilizado em importações seguintes.

**Arquivos:** `app/Services/ImportacaoAlunosService.php`, `app/Http/Controllers/ImportacaoAlunosController.php`, `resources/views/importacao/`, migration `2026_12_27_000012`, `tests/Feature/Fase36/ImportacaoAlunosTest.php`.

---

## B16 — Plano de contas multinível + controle de caixa

**O que é (plano de contas):** árvore de contas de receita/despesa com código hierárquico automático (`1`, `1.1`, `1.2`) — filho herda o tipo do pai; contas com filhos exibem selo "grupo"; exclusão bloqueada quando há subcontas ou lançamentos vinculados (usar inativação). Lançamentos de contas a receber/despesas podem referenciar a conta analítica (coluna `plano_conta_id` disponível).

**O que é (caixa):** um caixa aberto por vez com saldo inicial, movimentações manuais de entrada/saída (pagamentos em dinheiro, sangria, suprimento) com saldo calculado em tempo real, e fechamento com conferência do saldo físico informado — diferenças sinalizadas no histórico. Caixa fechado não aceita movimentações.

**Configuração:** menu Financeiro → Plano de Contas e Caixa.

**Como testar:** códigos `1`, `1.1`, `1.2` gerados na sequência; conta filha herda tipo do pai mesmo se informado outro; conta com filhos não exclui; caixa abre uma única vez; saldo calculado = inicial + entradas − saídas; fechamento com diferença registra o valor exato; fechado rejeita movimentação.

**Arquivos:** `app/Models/{PlanoConta,Caixa,CaixaMovimentacao}.php`, `app/Http/Controllers/{PlanoConta,Caixa}Controller.php`, `resources/views/plano_contas/` e `caixa/`, migrations `2026_12_27_000013`/`000014`, `tests/Feature/Fase36/PlanoContasCaixaTest.php`.

---

## B14 — Avaliação por competências (BNCC) + relatório descritivo

**O que é:** catálogo de competências/habilidades da empresa com código (ex.: BNCC `EF01MA01`), vínculo opcional a disciplina e etapa — competências sem etapa valem para todos os alunos. Na tela do aluno (botão "Competências" no boletim), o professor marca o nível de desenvolvimento por período: não avaliado, em desenvolvimento, atingido parcialmente, atingido — com observação livre por item. O relatório descritivo individual agrupa as avaliações por disciplina, pronto para impressão. Marcação única por competência/período (salvar atualiza); competência já avaliada não pode ser excluída.

**Configuração:** menu Competências — cadastre o catálogo da escola (pode colar os códigos BNCC). Sem configuração adicional.

**Como testar:** cadastrar competência com etapa; marcar nível do aluno no período grava; salvar de novo atualiza em vez de duplicar; relatório lista código, descrição, nível e observação; competência avaliada não é excluída.

**Arquivos:** `app/Models/{Competencia,CompetenciaAvaliacao}.php`, `app/Http/Controllers/CompetenciaController.php`, `resources/views/competencia/`, migrations `2026_12_27_000015`/`000016`, `tests/Feature/Fase36/CompetenciaTest.php`.

---

## Modo offline da chamada (completude do item 1 — app/PWA)
**O que faz**: o diário de frequência do professor funciona sem internet depois de aberto: cada alteração vira rascunho em `localStorage` na hora; o envio tenta a rede primeiro e, se falhar, mantém o rascunho com aviso persistente; ao voltar a conexão (ou reabrir a página) o pendente é reenviado automaticamente — o servidor recebe o mesmo payload de sempre, sem mudança de contrato. Complementa o PWA, que já serve as páginas visitadas em leitura offline (service worker network-first).
**Como configurar**: nada — está ativo nas telas de chamada e frequência do diário.
**Arquivos-chave**: `public/js/chamada-offline.js`, forms `data-chamada-offline` em `diario/frequencia.blade.php` e `diario/chamada.blade.php`.

## Backlog NÃO implementado ainda (documentar quando feito)

Todos os itens do backlog comparativo foram implementados. Nenhuma pendência registrada.

---

## Operação e deploy

- Deploy: push na `main` → auto-deploy Hostinger; após migrations novas rodar `/migrations/setup-producao?token={APP_MIGRATION_ROUTE_TOKEN}` em produção.
- Migrations desta leva: `2026_12_24_000003`–`000010` (B1–B9), `2026_12_25_000001`–`000012` (itens concorrentes) `2026_12_26_000001`/`000002` (blindagem de storage — a 000002 move fisicamente os arquivos legados no disco) e `2026_12_27_000001`–`000018` (B13, B12, IA, cheques, agendamento, EAD), `2026_12_28_000001`–`000003` (Educacenso, solver de grade) — todas idempotentes, nenhuma destrutiva.
- Permissões novas são concedidas por migration própria (roles por tenant: Administrador/Secretaria conforme o módulo); `PerfisEscolaresSeeder` não re-sincroniza roles existentes.
- Comandos agendados relevantes: lembretes da régua de cobrança (diário), sync de cobranças do gateway, `storage:recalcular-cotas` (noturno) e `storage:aplicar-retencao` (semanal).


## WhatsApp automatico via Evolution API (complemento do item 5)

Envio real sem clique: alem do modo assistido (wa.me), a empresa pode configurar uma instancia Evolution API (integracoes da empresa) com URL, instancia e token. Com `whatsapp_auto` ligado, o comando agendado `whatsapp:enviar-pendentes` (a cada 5 min) dispara os lembretes/regua pendentes pela API e marca falhas para revisao. Sem configuracao, o sistema segue no modo assistido. Testes: `WhatsappAutomaticoTest`.

## Modo offline da chamada do professor (complemento do item 1)

O diario de frequencia salva rascunho no localStorage a cada alteracao quando a submissao falha (sem rede). Ao reconectar (evento online), reenvia automaticamente com banner de status. O service worker do PWA ja cobria leitura offline; isto cobre a escrita. Testes: `ChamadaOfflineTest`.

## NFS-e — correcoes estruturais (item 6)

Tres bugs impediam a feature de funcionar em qualquer cenario: resolucao do responsavel financeiro corrigida para o vinculo via pivot `tipo` do aluno; trait de auditoria removida do model (tabela usa created_by/updated_by); permissoes nfse.* incluidas no seeder e no mapa de rotas extras (tenants novos nao tinham acesso). Testes: `NfseEmissaoTest` (13 cenarios).
