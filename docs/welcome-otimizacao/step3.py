# -*- coding: utf-8 -*-
import io, sys
sys.stdout = io.TextIOWrapper(sys.stdout.buffer, encoding='utf-8')
from urllib.parse import quote

w = open('resources/views/welcome.blade.php', encoding='utf-8').read()
erros = []

def sub(old, new, label):
    global w
    if old in w:
        w = w.replace(old, new, 1)
        print('ok:', label)
    else:
        erros.append(label)
        print('FALHOU:', label)

NUM = '558192554172'
ZAP_ESP = 'https://wa.me/' + NUM + '?text=' + quote('Olá! Quero falar com um especialista sobre o DeClass para a minha escola.')
DEMO = 'https://vilanova.ericksondev.online/'

# ============ 1. DE-JARGON FAQ ============
sub('Para os dois. Cada empresa pode ter várias escolas/unidades; os dados são isolados por tenant e o seletor de escola filtra toda a operação por unidade, com relatórios consolidados e permissões por perfil.',
    'Para os dois. Uma mesma conta pode ter várias escolas/unidades: os dados de cada uma ficam completamente isolados e o seletor de escola filtra toda a operação por unidade, com relatórios consolidados e permissões por perfil.', 'faq rede sem jargao')

sub('Sim. Todo registro é vinculado à empresa (tenant) e as consultas são sempre filtradas por ela. O controle de acesso é granular, cada perfil só vê e faz o que lhe é permitido, e as ações sensíveis ficam registradas em auditoria.',
    'Sim. Todo registro é vinculado à sua escola e nenhuma escola vê dados de outra — nem por acidente: cada consulta do sistema é filtrada automaticamente. O controle de acesso é granular, cada pessoa só vê e faz o que o perfil dela permite, e as ações sensíveis ficam registradas em log de segurança.', 'faq seguranca sem jargao')

# ============ 2. CTA FINAL ============
sub('''        <div class="hero-ctas">
            <a href="{{ route('cadastro.empresa.create') }}" class="btn btn-amber btn-lg">Começar agora <i class="fas fa-arrow-right"></i></a>
            <a href="{{ route('login') }}" class="btn btn-ghost-light btn-lg">Já tenho acesso</a>
        </div>''',
'''        <div class="hero-ctas">
            <a href="''' + ZAP_ESP + '''" target="_blank" rel="noopener" class="btn btn-amber btn-lg"><i class="fab fa-whatsapp"></i> Falar com um especialista</a>
            <a href="''' + DEMO + '''" target="_blank" rel="noopener" class="btn btn-ghost-light btn-lg"><i class="fas fa-external-link-alt"></i> Ver demonstração</a>
        </div>''', 'cta final')

# ============ 3. MOVER ADD-ONS PARA DEPOIS DA FAQ (roadmap) ============
addons_bloco = '''        {{-- ===== ADD-ONS ===== --}}
        <div class="addons">
            <div class="addon">
                <div class="ico"><i class="fas fa-database"></i></div>
                <h4>Armazenamento extra</h4>
                <div class="aprice">R$ 9,90<small>/mês por +10 GB</small></div>
                <p>Fotos comprimidas automaticamente no upload — 10 GB duram anos de operação.</p>
            </div>
            <div class="addon">
                <div class="ico"><i class="fab fa-whatsapp"></i></div>
                <h4>WhatsApp automático <span class="em-breve">em breve</span></h4>
                <div class="aprice">R$ 67<small>/mês</small></div>
                <p>Régua de cobrança e avisos enviados direto no WhatsApp da família.</p>
            </div>
            <div class="addon">
                <div class="ico"><i class="fas fa-file-signature"></i></div>
                <h4>Assinatura eletrônica <span class="em-breve">em breve</span></h4>
                <div class="aprice">R$ 39<small>/mês</small></div>
                <p>Contratos de matrícula assinados digitalmente, com validade jurídica.</p>
            </div>
        </div>

'''
sub(addons_bloco, '', 'remover addons dos planos')

# inserir secao roadmap depois do fechamento da FAQ (antes do CTA final)
sub('''{{-- ================= CTA FINAL ================= --}}''',
'''{{-- ================= ROADMAP / ADD-ONS ================= --}}
<section class="plans roadmap-sec" id="roadmap" style="padding-top:3.5rem">
    <div class="wrap center">
        <span class="eyebrow" style="background:rgba(245,158,11,.15);color:#fbbf24"><i class="fas fa-road"></i> Roadmap — o que vem por aí</span>
        <h2 style="font-size:1.7rem">Add-ons em desenvolvimento</h2>
        <p class="lead" style="margin-bottom:2rem">Estamos construindo estes complementos. Quem já é cliente terá condição especial de lançamento.</p>
        <div class="addons">
            <div class="addon">
                <div class="ico"><i class="fas fa-database"></i></div>
                <h4>Armazenamento extra</h4>
                <div class="aprice">R$ 9,90<small>/mês por +10 GB</small></div>
                <p>Fotos comprimidas automaticamente no upload — 10 GB duram anos de operação.</p>
            </div>
            <div class="addon">
                <div class="ico"><i class="fab fa-whatsapp"></i></div>
                <h4>WhatsApp automático <span class="em-breve">em breve</span></h4>
                <div class="aprice">R$ 67<small>/mês</small></div>
                <p>Régua de cobrança e avisos enviados direto no WhatsApp da família.</p>
            </div>
            <div class="addon">
                <div class="ico"><i class="fas fa-file-signature"></i></div>
                <h4>Assinatura eletrônica <span class="em-breve">em breve</span></h4>
                <div class="aprice">R$ 39<small>/mês</small></div>
                <p>Contratos de matrícula assinados digitalmente, com validade jurídica.</p>
            </div>
        </div>
    </div>
</section>

{{-- ================= CTA FINAL ================= --}}''', 'secao roadmap pos-faq')

# ============ 4. FOOTER ============
sub('''            <div>
                <a href="/" class="brand"><img src="{{ asset('assets/imgs/logo-sem-texto.png') }}" alt="" style="height:30px"> DECLASS</a>
                <p>Plataforma SaaS de gestão escolar multi-tenant para escolas e redes de ensino com múltiplas unidades.</p>
            </div>''',
'''            <div>
                <a href="/" class="brand"><img src="{{ asset('assets/imgs/logo-sem-texto.png') }}" alt="" style="height:30px"> DECLASS</a>
                <p>Gestão completa para escolas e redes de ensino: do primeiro contato com a família ao certificado.</p>
                <p style="margin-top:.8rem"><i class="fas fa-envelope" style="margin-right:.4rem"></i> <a href="mailto:contato@declass.com.br" style="color:#cbd5e1">contato@declass.com.br</a></p>
            </div>''', 'footer brand + email')

sub('''            <div>
                <h4>Empresa</h4>
                <ul>
                    <li><a href="#sobre">Sobre o Declass</a></li>
                    <li><a href="{{ route('cadastro.empresa.create') }}">Criar minha escola</a></li>
                    <li><a href="{{ route('login') }}">Acessar o sistema</a></li>
                </ul>
            </div>
            <div>
                <h4>Suporte</h4>
                <ul>
                    <li><a href="{{ route('login') }}">Entrar no sistema</a></li>
                    <li><a href="{{ route('cadastro.empresa.create') }}">Começar agora</a></li>
                </ul>
            </div>''',
'''            <div>
                <h4>Empresa</h4>
                <ul>
                    <li><a href="#sobre">Sobre o Declass</a></li>
                    <li><a href="''' + DEMO + '''" target="_blank" rel="noopener">Demonstração ao vivo</a></li>
                    <li><a href="''' + ZAP_ESP + '''" target="_blank" rel="noopener">Falar com um especialista</a></li>
                    <li><a href="{{ route('login') }}">Acessar o sistema</a></li>
                </ul>
            </div>
            <div>
                <h4>Legal</h4>
                <ul>
                    <li><a href="{{ url('/privacidade') }}">Política de Privacidade</a></li>
                    <li><a href="{{ url('/termos') }}">Termos de Uso</a></li>
                </ul>
            </div>''', 'footer secoes')

# ============ 5. BOTAO FLUTUANTE WHATSAPP ============
sub('        /* footer */',
'''        /* botao flutuante whatsapp */
        .wpp-float{position:fixed;bottom:22px;right:22px;z-index:900;width:58px;height:58px;border-radius:50%;background:#25d366;display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.7rem;box-shadow:0 8px 24px rgba(37,211,102,.45);text-decoration:none;transition:transform .2s,box-shadow .2s}
        .wpp-float:hover{transform:scale(1.08);box-shadow:0 12px 32px rgba(37,211,102,.55);color:#fff}
        .wpp-float::after{content:'';position:absolute;inset:-4px;border-radius:50%;border:2px solid rgba(37,211,102,.5);animation:wpp-pulse 2s infinite}
        @keyframes wpp-pulse{0%{transform:scale(1);opacity:1}100%{transform:scale(1.35);opacity:0}}

        /* footer */''', 'css botao flutuante')

sub('</footer>',
'''</footer>

<a href="''' + ZAP_ESP + '''" target="_blank" rel="noopener" class="wpp-float" aria-label="Falar no WhatsApp"><i class="fab fa-whatsapp"></i></a>''', 'html botao flutuante')

# ============ 6. MENU MOBILE: fechar ao clicar ============
sub('''{{-- ================= FOOTER ================= --}}''',
'''<script>
// menu mobile: fecha ao clicar em qualquer link
document.querySelectorAll('#navLinks a').forEach(function (a) {
    a.addEventListener('click', function () {
        document.getElementById('navLinks').classList.remove('open');
    });
});
</script>

{{-- ================= FOOTER ================= --}}''', 'js fechar menu mobile')

# ============ 7. PROVA SOCIAL: bloco preparado (comentado) ============
sub('{{-- ================= PLANOS ================= --}}',
'''{{--
    ================================================================
    PROVA SOCIAL — BLOCO PRONTO PARA RECEBER DEPOIMENTOS
    ================================================================
    Quando houver 2-3 depoimentos de escolas clientes, descomentar e
    preencher o bloco abaixo (fica entre Módulos e Planos, posição de
    maior impacto na decisão). Sugestão de coleta: pedir ao primeiro
    cliente piloto um parágrafo + autorização de uso do nome da escola.

<section class="prova-social" id="depoimentos">
    <div class="wrap center">
        <span class="eyebrow"><i class="fas fa-quote-left"></i> Quem já usa</span>
        <h2>Escolas que já simplificaram a gestão</h2>
        <div class="depo-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1.4rem;margin-top:2rem;text-align:left">
            <div style="background:#fff;border:1px solid var(--line);border-radius:14px;padding:1.6rem">
                <p style="font-style:italic;color:#475569">"DEPOIMENTO 1 — resultado concreto, ex.: reduzimos X horas de trabalho manual por semana."</p>
                <p style="margin-top:1rem;font-weight:700">Nome do responsável</p>
                <p style="font-size:.82rem;color:#64748b">Cargo — Nome da Escola, Cidade/UF</p>
            </div>
            <div style="background:#fff;border:1px solid var(--line);border-radius:14px;padding:1.6rem">
                <p style="font-style:italic;color:#475569">"DEPOIMENTO 2"</p>
                <p style="margin-top:1rem;font-weight:700">Nome do responsável</p>
                <p style="font-size:.82rem;color:#64748b">Cargo — Nome da Escola, Cidade/UF</p>
            </div>
            <div style="background:#fff;border:1px solid var(--line);border-radius:14px;padding:1.6rem">
                <p style="font-style:italic;color:#475569">"DEPOIMENTO 3"</p>
                <p style="margin-top:1rem;font-weight:700">Nome do responsável</p>
                <p style="font-size:.82rem;color:#64748b">Cargo — Nome da Escola, Cidade/UF</p>
            </div>
        </div>
    </div>
</section>
    ================================================================ --}}

{{-- ================= PLANOS ================= --}}''', 'bloco prova social')

open('resources/views/welcome.blade.php', 'w', encoding='utf-8').write(w)
print('---')
print('erros:', len(erros), erros if erros else '')
