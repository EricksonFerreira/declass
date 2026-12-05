# Projeto Laravel

## Stack

- Laravel 11
- PHP 8.3
- Blade
- jQuery/Ajax
- MySQL
- Bootstrap/AdminLTE

## Arquitetura

- Controllers devem ser pequenos.
- Regras de negocio ficam em Actions.
- Actions possuem metodo publico `handle()`.
- Validacao fica em Form Requests quando possivel.
- Consultas reutilizaveis devem usar Services, Queries ou Scopes.
- Nao colocar regra de negocio complexa em Blade.
- **Blade recebe so variaveis.** Proibido na view: chamar metodo de model/service (`->metodo()`), referenciar classe/constante (`App\Models\X::CONST`), `app(...)`, `auth()->...`, query builder (`->where`, `->whereNull` em builder). O controller prepara labels, flags, totais e datas formatadas. Para dados por-item em loops/cards, usar acessor Eloquent: metodo `statusLabel()` ganha `getStatusLabelAttribute()` e a view usa `->status_label` (propriedade). Ao criar metodo novo de exibicao no model, criar o acessor junto. Aceito como contrato de exibicao: paginador (`->links()`, `hasPages()`), `->count()/->isEmpty()` em colecao ja carregada, helpers de layout/componentes e blades em `resources/views/vendor`.
- Preservar o padrao existente antes de criar novas abstracoes.

## Fluxo de trabalho do agente

1. Localizar o modulo envolvido.
2. Ler apenas os arquivos diretamente relacionados.
3. Identificar padroes semelhantes no projeto.
4. Apresentar uma explicacao curta da causa.
5. Alterar somente os arquivos necessarios.
6. Rodar testes ou verificacoes focadas.
7. Mostrar os arquivos alterados e possiveis riscos.

## Restricoes

- Nao alterar migrations executadas em producao.
- Nao executar `migrate:fresh`.
- **PROIBICAO ABSOLUTA: deploy/setup NUNCA pode resetar dados de producao.** `?fresh` e `?reset` nao sao aceitos pela rota `setup-producao` (migrate:fresh derruba todas as tabelas; DemoEscolarResetSeeder apaga a massa academica do tenant escola-demo). Os flags existem so no artisan e sao bloqueados quando `APP_ENV=production` salvo `DECLASS_SETUP_PERMITIR_RESET=true` no .env (uso emergencial — remover na sequencia). `db:seed` e idempotente: so preenche campos vazios (site da escola-demo so configura quando `site_titulo` esta vazio; `dominio` so faz backfill). Seeders `*ResetSeeder` ficam fora da central `/admin/comandos`.
- Nao mudar contratos publicos sem necessidade.
- Nao modificar arquivos fora do escopo solicitado.
- Nao criar classes genericas sem beneficio concreto.
- Nao ler `vendor`, `storage`, `node_modules` ou logs completos.

## Comandos preferenciais

```bash
php artisan test --filter=NomeDoTeste
php artisan route:list --path=reserva
php artisan tinker
./vendor/bin/pint --test
```

## Deploy (Hostinger)

### Producao atual — declass.ericksondev.online (sistema escolar)

- Site criado em 2026-11-06; docroot `/home/u735272302/domains/declass.ericksondev.online/public_html`.
- Banco: `u735272302_declass` (user igual), host interno `127.0.0.1:3306`.
- **Deploy = `git push` na `main`** (auto-deploy Git ativo no site): o servidor da pull e roda `composer install` sozinho. Durante o deploy a app pode dar **500 transitorio** — esperar terminar. Apos deploy com migration nova, rodar `setup-producao` (abaixo).
- **Deploy e ADITIVO: arquivo deletado no git NAO some do servidor** (caso real: `public/manifest.webmanifest` apagado no commit seguiu sendo servido pelo nginx e sombreando a rota dinamica). Ao remover arquivo de `public/`, nunca depender da remocao — mudar a URL/caminho referenciado no codigo (foi o que se fez: manifest canonico em `/pwa/manifest.webmanifest`) ou remover manualmente no servidor.
- `.env` de producao vive no docroot (nao vem do repo); `vendor/` e regenerado pelo deploy. `public/storage` deve ser symlink para `storage/app/public` — se um upload novo 404, verificar se virou pasta real e rodar `setup-producao` (o `prepararLinkStorage` renomeia e recria o link; a rota fallback `/storage/{path}` cobre enquanto isso).
- Deploy manual alternativo (raro): `scripts/build-deploy-package.sh` gera `declass-deploy.tar.gz` (vendor --no-dev + faker + `.env.production`, sem `public/storage`/`storage/app`/cache) → `hosting_deploy` type=static.
- Blade: nao misturar `@php(expr)` inline com `@endphp` mais adiante no mesmo arquivo — o regex `@php(.*?)@endphp` engole o meio como bloco cru (parse error + corrompe o contador de `@forelse` no `view:cache`, gerando `$__empty_-N` em views seguintes). Usar sempre `@php expr; @endphp`.
- Sessao/cache em `file` no .env de producao (drivers `database` exigem tabelas que nao existem antes do primeiro migrate).
- Setup remoto: `GET /migrations/setup-producao?token={APP_MIGRATION_ROUTE_TOKEN}&demo=1` roda optimize:clear + storage:link + migrate --force + db:seed (+DemoEscolarSeeder com `demo=1`) + tenant/superadmins. Idempotente e SEM opções destrutivas — ver proibicao em Restricoes.
- Cron `schedule:run` criado via API (uid em `.hostinger/site.json`).
- Metadados do deploy em `.hostinger/site.json`.

### Legado — declock.ericksondev.online (sistema antigo de locacao)

- Auto-deploy Git ativo: push na `main` (repo `David-e-Erickson/declock`) clona no docroot `public_html` e roda `composer install` automaticamente.
- O docroot serve `public/` via o `.htaccess` da raiz (rastreado no git — nao remover).
- `.env` de producao vive no docroot e e preservado entre deploys; nunca commitar.
- O clone limpa arquivos nao rastreados: `vendor/`, `bootstrap/cache` e o symlink `public/storage` sao recriados pelo deploy (`composer install` + `post-autoload-dump`: `storage:link` e `migrate --force`).
- Cron obrigatorio (ja configurado): `* * * * * php .../public_html/artisan schedule:run`.
- Se precisar rodar comandos manualmente em producao: `/admin/comandos` (whitelist: migrate, optimize, storage:link, seeders etc.).
- Banco: MySQL `u694151234_declock` em `localhost` (host interno; `srv792.hstgr.io` e so para acesso externo).

## Notas operacionais (sessao UX/permissoes)

- **Permissoes**: `PerfisEscolaresSeeder` NAO re-sincroniza roles ja existentes — apos editar padroes de um perfil, aplicar direto em `role_has_permissions` (roles sao por empresa — ha um role por perfil por tenant). Permissoes diretas por usuario: concessao em `model_has_permissions`, negacao em `user_permission_denies` (superadmin gerencia em `usuario.show`).
- **Views padrao de listagem**: `partials/ux-index-styles` + `partials/ux-view-toggle` (cards/tabela com localStorage `*_index_view`) + `partials/entity-picker` (modal de busca para entidades grandes).
- **Checkboxes**: `icheck-bootstrap` global via `config/adminlte.php` + `public/js/app-custom.js` (auto-aplica `icheck-primary` em `.form-check` com label).
- **Compilar blades**: `php artisan view:cache && php artisan view:clear` (dev) para validar sintaxe.
- **Mobile**: grid `repeat(7,1fr)` de calendarios vira marcador colorido em <=576px; tabelas sempre em `table-responsive`; `col-6` bare e o padrao para stats 2-por-linha no celular.
- **PWA**: `manifest.webmanifest` e dinamico (rota `pwa.manifest` -> PwaManifestController + PwaBrandingService) — no dominio personalizado do tenant o app instalavel leva nome/cor_primaria/logo da empresa; demais dominios caem na marca DeClass. Icones do tenant gerados sob demanda em `storage/app/public/pwa-icons/` (nome com hash do logo_path — troca de logo muda a URL, dispensa invalidar cache; geracoes antigas sao descartadas). NUNCA recriar `public/manifest.webmanifest` estatico: o Apache o serviria antes do Laravel e sombrearia a rota.
