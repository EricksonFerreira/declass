<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Termos de Uso — DECLASS</title>
    <meta name="description" content="Termos de Uso do Declass: condições de contratação, planos, responsabilidades e cancelamento da plataforma de gestão escolar.">
    <link rel="icon" type="image/png" href="{{ asset('assets/imgs/logo-sem-texto.png') }}">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet">
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:'Figtree',system-ui,sans-serif;color:#0f172a;background:#f8fafc;line-height:1.7}
        header{background:#0b1530;padding:1rem 0}
        .wrap{max-width:820px;margin:0 auto;padding:0 1.5rem}
        header .brand{display:flex;align-items:center;gap:.6rem;color:#fff;text-decoration:none;font-weight:800;font-size:1.1rem;letter-spacing:.04em}
        header img{height:30px}
        main{padding:3rem 0 4rem}
        h1{font-size:1.9rem;margin-bottom:.4rem}
        .atual{color:#64748b;font-size:.85rem;margin-bottom:2rem}
        h2{font-size:1.2rem;margin:2rem 0 .6rem;color:#0b1530}
        p{margin-bottom:.9rem;color:#334155;font-size:.95rem}
        ul{margin:0 0 .9rem 1.3rem;color:#334155;font-size:.95rem}
        li{margin-bottom:.35rem}
        a{color:#1e3a8a}
        footer{background:#0b1530;color:#94a3b8;padding:1.6rem 0;font-size:.85rem;text-align:center}
        footer a{color:#cbd5e1}
        .card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:2.2rem}
    </style>
</head>
<body>
<header>
    <div class="wrap">
        <a href="/" class="brand"><img src="{{ asset('assets/imgs/logo-sem-texto.png') }}" alt="DECLASS"> DECLASS</a>
    </div>
</header>
<main>
    <div class="wrap">
        <div class="card">
            <h1>Termos de Uso</h1>
            <p class="atual">Última atualização: {{ date('d/m/Y') }}</p>

            <h2>1. O serviço</h2>
            <p>O DECLASS é uma plataforma web de gestão escolar que reúne matrículas, diário de classe, avaliações, boletins, financeiro, biblioteca, transporte, saúde escolar, portal da família e demais módulos descritos no site. Ao contratar o DECLASS, a escola ("contratante") declara ter lido e aceito estes Termos de Uso.</p>

            <h2>2. Planos e cobrança</h2>
            <ul>
                <li><strong>Plano Escola</strong>: R$ 1,50 por aluno ativo por mês, com mensalidade mínima de R$ 150. A quantidade de alunos ativos é calculada automaticamente pelo sistema, pelo número de matrículas vigentes.</li>
                <li><strong>Plano Rede</strong>: para grupos com 2 ou mais unidades, ou escolas com 800+ alunos, com condições comerciais específicas contratadas por escrito.</li>
                <li><strong>Usuários ilimitados</strong>: professores, secretaria e demais perfis não geram custo adicional.</li>
                <li><strong>Armazenamento</strong>: 10 GB inclusos; armazenamento adicional disponível como complemento.</li>
            </ul>

            <h2>3. Implantação</h2>
            <p>A implantação é cobrada uma única vez, no valor equivalente a 2 mensalidades do plano, e inclui migração dos dados (alunos, responsáveis, turmas e financeiro), configuração inicial e treinamento da equipe. <strong>No plano anual, a implantação é isenta.</strong></p>

            <h2>4. Plano anual</h2>
            <p>No plano anual, a contratante paga o equivalente a 10 mensalidades e usa o serviço por 12 meses, com isenção da taxa de implantação. Os valores são calculados com base na quantidade de alunos ativos no momento da contratação e ajustados conforme o contrato.</p>

            <h2>5. Sem fidelidade</h2>
            <p>No plano mensal não há fidelidade nem multa de cancelamento: a contratante pode cancelar a qualquer momento, com efeito ao fim do ciclo já pago. Em caso de cancelamento, a contratante pode solicitar a exportação dos seus dados em formato estruturado.</p>

            <h2>6. Responsabilidades da contratante</h2>
            <ul>
                <li>Manter seus dados cadastrais e de cobrança atualizados.</li>
                <li>Ser a controladora dos dados de alunos, responsáveis e colaboradores, nos termos da LGPD — incluindo a garantia de base legal para o tratamento e, quando aplicável, as autorizações de uso de imagem.</li>
                <li>Administrar os acessos dos seus usuários, definindo perfis e permissões adequados, e manter a confidencialidade das senhas.</li>
                <li>Não usar a plataforma para finalidades ilícitas ou em violação a direitos de terceiros.</li>
            </ul>

            <h2>7. Responsabilidades do DECLASS</h2>
            <ul>
                <li>Manter a plataforma disponível e operar os dados conforme as instruções da contratante e a <a href="{{ url('/privacidade') }}">Política de Privacidade</a>.</li>
                <li>Aplicar medidas de segurança técnicas e organizacionais compatíveis com a sensibilidade dos dados.</li>
                <li>Comunicar incidentes de segurança relevantes à contratante, conforme exigido pela legislação.</li>
            </ul>
            <p>O DECLASS não se responsabiliza por decisões pedagógicas ou administrativas tomadas com base nas informações registradas na plataforma pela própria contratante, nem por indisponibilidades decorrentes de falhas de infraestrutura de terceiros fora de seu controle razoável.</p>

            <h2>8. Suspensão e rescisão</h2>
            <p>O acesso pode ser suspenso em caso de inadimplência superior a 30 dias, mediante aviso prévio, ou em caso de uso da plataforma em violação a estes termos ou à lei. Em qualquer hipótese de encerramento, será garantida à contratante a possibilidade de exportação dos seus dados antes da exclusão definitiva.</p>

            <h2>9. Propriedade intelectual</h2>
            <p>A plataforma, seu código, marca e documentação são de titularidade do DECLASS. Os dados cadastrados pertencem à contratante e aos titulares — o DECLASS não adquire qualquer direito sobre eles além do necessário à prestação do serviço.</p>

            <h2>10. Alterações</h2>
            <p>Estes termos podem ser atualizados. Alterações relevantes serão comunicadas com antecedência mínima de 30 dias; a continuação do uso após o prazo implica aceite das novas condições. Preços vigentes estão sempre publicados no site — não praticamos preços negociados individualmente fora das condições públicas.</p>

            <h2>11. Contato e foro</h2>
            <p>Fale com a gente pelo e-mail <a href="mailto:contato@declass.com.br">contato@declass.com.br</a>. Em caso de controvérsia, as partes elegem o foro da comarca da sede do DECLASS, salvo disposição legal em contrário.</p>
        </div>
    </div>
</main>
<footer>
    <div class="wrap">
        © {{ date('Y') }} DECLASS · <a href="/">Voltar ao site</a> · <a href="{{ url('/privacidade') }}">Política de Privacidade</a>
    </div>
</footer>
</body>
</html>
