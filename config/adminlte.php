<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Tí­tulo
    |--------------------------------------------------------------------------
    |
    | Aqui você pode alterar o título padrão do seu painel de administração.
    |
    | Para instruções detalhadas, você pode consultar a seção de título aqui:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'title' => 'DECLASS',
    'title_prefix' => '',
    'title_postfix' => '',

    /*
    |--------------------------------------------------------------------------
    | Favicon
    |--------------------------------------------------------------------------
    |
    | Aqui você pode ativar o favicon.
    |
    | Para instruções detalhadas, você pode consultar a seção de favicon aqui:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'use_ico_only' => true,
    'use_full_favicon' => false,

    /*
    |--------------------------------------------------------------------------
    | Fontes do Google
    |--------------------------------------------------------------------------
    |
    | Aqui você pode permitir ou não o uso de fontes externas do Google. Desativar as
    | fontes do Google pode ser útil se o acesso à internet do seu painel de administração
    | for restrito de alguma forma.
    |
    | Para instruções detalhadas, você pode consultar a seção de fontes do Google aqui:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'google_fonts' => [
        'allowed' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Logo do Painel de Administração
    |--------------------------------------------------------------------------
    |
    | Aqui você pode alterar o logo do seu painel de administração.
    |
    | Para instruções detalhadas, você pode consultar a seção de logo aqui:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'logo' => '<b>DECLASS</b>',
    'logo_img' => 'assets/imgs/logo-sem-texto.png',
    'logo_img_class' => 'brand-image',
    'logo_img_xl' => null,
    'logo_img_xl_class' => 'brand-image-xs',
    'logo_img_alt' => 'Logo DECLASS',

    /*
    |--------------------------------------------------------------------------
    | Logo de Autenticação
    |--------------------------------------------------------------------------
    |
    | Aqui você pode configurar um logo alternativo para usar nas telas de login e registro.
    | Quando desativado, o logo do painel de administração será usado.
    |
    | Para instruções detalhadas, você pode consultar a seção de logo de autenticação aqui:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'auth_logo' => [
        'enabled' => true,
        'img' => [
            'path' => 'public/assets/imgs/logo-sem-texto.png',
            'alt' => 'Logo de Autenticação',
            'class' => '',
            'width' => 50,
            'height' => 50,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Animação de Pré-carregamento
    |--------------------------------------------------------------------------
    |
    | Aqui você pode alterar a configuração da animação de pré-carregamento. Atualmente, dois
    | modos são suportados: 'fullscreen' para uma animação de pré-carregamento em tela cheia
    | e 'cwrapper' para anexar a animação de pré-carregamento ao elemento content-wrapper
    | e evitar sobreposição com as barras laterais e a barra superior.
    |
    | Para instruções detalhadas, você pode consultar a seção de pré-carregamento aqui:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'preloader' => [
        'enabled' => true,
        'mode' => 'cwrapper',
        'img' => [
            'path' => 'assets/imgs/logo-sem-texto.png',
            'alt' => 'Imagem de Pré-carregamento DECLASS',
            'effect' => 'animation__shake',
            'width' => 160,
            'height' => 160,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Menu do Usuário
    |--------------------------------------------------------------------------
    |
    | Aqui você pode ativar e alterar o menu do usuário.
    |
    | Para instruções detalhadas, você pode consultar a seção de menu do usuário aqui:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'usermenu_enabled' => true,
    'usermenu_header' => false,
    'usermenu_header_class' => 'bg-primary',
    'usermenu_image' => true,
    'usermenu_desc' => false,
    'usermenu_profile_url' => false,

    /*
    |--------------------------------------------------------------------------
    | Layout
    |--------------------------------------------------------------------------
    |
    | Here we change the layout of your admin panel.
    |
    | For detailed instructions you can look the layout section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'layout_topnav' => null,
    'layout_boxed' => null,
    'layout_fixed_sidebar' => null,
    'layout_fixed_navbar' => null,
    'layout_fixed_footer' => null,
    'layout_dark_mode' => null,

    /*
    |--------------------------------------------------------------------------
    | Authentication Views Classes
    |--------------------------------------------------------------------------
    |
    | Here you can change the look and behavior of the authentication views.
    |
    | For detailed instructions you can look the auth classes section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'classes_auth_card' => 'bg-gradient-dark',
    'classes_auth_header' => '',
    'classes_auth_body' => 'bg-gradient-dark',
    'classes_auth_footer' => 'text-left text-light',
    'classes_auth_icon' => 'fa-fw text-light',
    'classes_auth_btn' => 'btn-flat btn-light',

    /*
    |--------------------------------------------------------------------------
    | Admin Panel Classes
    |--------------------------------------------------------------------------
    |
    | Here you can change the look and behavior of the admin panel.
    |
    | For detailed instructions you can look the admin panel classes here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'classes_body' => '',
    'classes_brand' => '',
    'classes_brand_text' => '',
    'classes_content_wrapper' => '',
    'classes_content_header' => '',
    'classes_content' => '',
    'classes_sidebar' => 'sidebar-light-secondary',
    'classes_sidebar_nav' => 'nav-child-indent nav-compact text-sm',
    'classes_topnav' => 'navbar-white navbar-light',
    'classes_topnav_nav' => 'navbar-expand',
    'classes_topnav_container' => 'container',

    /*
    |--------------------------------------------------------------------------
    | Sidebar
    |--------------------------------------------------------------------------
    |
    | Here we can modify the sidebar of the admin panel.
    |
    | For detailed instructions you can look the sidebar section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'sidebar_mini' => false,
    'sidebar_collapse' => false,
    'sidebar_collapse_auto_size' => false,
    'sidebar_collapse_remember' => false,
    'sidebar_collapse_remember_no_transition' => true,
    'sidebar_scrollbar_theme' => 'os-theme-light',
    'sidebar_scrollbar_auto_hide' => 'l',
    'sidebar_nav_accordion' => true,
    'sidebar_nav_animation_speed' => 300,

    /*
    |--------------------------------------------------------------------------
    | Control Sidebar (Right Sidebar)
    |--------------------------------------------------------------------------
    |
    | Here we can modify the right sidebar aka control sidebar of the admin panel.
    |
    | For detailed instructions you can look the right sidebar section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'right_sidebar' => false,
    'right_sidebar_icon' => 'fas fa-cogs',
    'right_sidebar_theme' => 'dark',
    'right_sidebar_slide' => true,
    'right_sidebar_push' => true,
    'right_sidebar_scrollbar_theme' => 'os-theme-light',
    'right_sidebar_scrollbar_auto_hide' => 'l',

    /*
    |--------------------------------------------------------------------------
    | URLs
    |--------------------------------------------------------------------------
    |
    | Here we can modify the url settings of the admin panel.
    |
    | For detailed instructions you can look the urls section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'use_route_url' => false,
    'dashboard_url' => trim((string) config('app.admin_prefix', 'admin'), '/').'/home',
    'logout_url' => trim((string) config('app.admin_prefix', 'admin'), '/').'/logout',
    'login_url' => trim((string) config('app.admin_prefix', 'admin'), '/').'/login',
    'register_url' => trim((string) config('app.admin_prefix', 'admin'), '/').'/register',
    'password_reset_url' => trim((string) config('app.admin_prefix', 'admin'), '/').'/forgot-password',
    'password_email_url' => trim((string) config('app.admin_prefix', 'admin'), '/').'/forgot-password',
    'profile_url' => trim((string) config('app.admin_prefix', 'admin'), '/').'/profile',

    /*
    |--------------------------------------------------------------------------
    | Laravel Mix
    |--------------------------------------------------------------------------
    |
    | Here we can enable the Laravel Mix option for the admin panel.
    |
    | For detailed instructions you can look the laravel mix section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Other-Configuration
    |
    */

    'enabled_laravel_mix' => false,
    'laravel_mix_css_path' => 'css/app.css',
    'laravel_mix_js_path' => 'js/app.js',

    /*
    |--------------------------------------------------------------------------
    | Menu Items
    |--------------------------------------------------------------------------
    |
    | Here we can modify the sidebar/top navigation of the admin panel.
    |
    | For detailed instructions you can look here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Menu-Configuration
    |
    */

    'menu' => [
        [
            'type' => 'navbar-notification',
            'id' => 'navbar-notificacoes',
            'icon' => 'far fa-bell',
            'icon_color' => 'secondary',
            'label' => 0,
            'label_color' => 'warning',
            'route' => 'notificacoes.index',
            'topnav_right' => true,
            'dropdown_mode' => true,
            'dropdown_flabel' => 'Ver todas',
            'update_cfg' => [
                'route' => 'notificacoes.navbar',
                'period' => 60,
            ],
        ],
        [
            'type' => 'navbar-search',
            'text' => 'search',
            'topnav_right' => false,
        ],
        [
            'type' => 'fullscreen-widget',
            'topnav_right' => false,
        ],
        [
            'text' => 'Início',
            'route' => 'home',
            'icon' => 'fas fa-home',
        ],

        // Professor: atalho direto para as turmas que leciona
        // (somente_professor — ProfessorMenuFilter esconde dos demais).
        [
            'text' => 'Minhas Turmas',
            'route' => 'turma.index',
            'icon' => 'fas fa-chalkboard-teacher',
            'somente_professor' => true,
        ],
        [
            'text' => 'Meus Horários',
            'route' => 'meus_horarios.index',
            'icon' => 'fas fa-calendar-week',
            'somente_professor' => true,
            'can' => 'meus_horarios.index',
        ],

        // PORTAL DO ALUNO/FAMILIA — itens soltos da sidebar de contas
        // de portal (somente_portal — PortalMenuFilter esconde dos
        // colaboradores e limita a sidebar do aluno a estes itens).
        [
            'text' => 'Meus Horários',
            'route' => 'portal.horarios',
            'can' => 'portal.horarios',
            'icon' => 'fas fa-calendar-week',
            'somente_portal' => true,
        ],
        [
            'text' => 'Minhas Disciplinas',
            'route' => 'portal.disciplinas',
            'can' => 'portal.disciplinas',
            'icon' => 'fas fa-book-open',
            'somente_portal' => true,
        ],
        [
            'text' => 'Turmas',
            'route' => 'portal.turmas',
            'can' => 'portal.turmas',
            'icon' => 'fas fa-chalkboard',
            'somente_portal' => true,
        ],
        [
            'text' => 'Frequência',
            'route' => 'portal.frequencia',
            'can' => 'portal.frequencia',
            'icon' => 'fas fa-calendar-check',
            'somente_portal' => true,
        ],
        [
            'text' => 'Notas',
            'route' => 'portal.notas',
            'can' => 'portal.notas',
            'icon' => 'fas fa-star',
            'somente_portal' => true,
        ],
        [
            'text' => 'Alertas',
            'route' => 'portal.alertas',
            'can' => 'portal.alertas',
            'icon' => 'fas fa-exclamation-circle',
            'somente_portal' => true,
        ],
        [
            'text' => 'Avisos',
            'route' => 'portal.avisos',
            'can' => 'portal.avisos',
            'icon' => 'fas fa-bullhorn',
            'somente_portal' => true,
        ],
        [
            'text' => 'Agenda',
            'route' => 'portal.agenda',
            'can' => 'portal.agenda',
            'icon' => 'fas fa-calendar-alt',
            'somente_portal' => true,
        ],
        [
            'text' => 'Solicitações',
            'icon' => 'fas fa-inbox',
            'somente_portal' => true,
            'submenu' => [
                [
                    'text' => 'Nova Solicitação',
                    'route' => 'portal.solicitacoes.create',
                    'can' => 'portal.solicitacoes',
                    'icon' => 'fas fa-plus',
                    'somente_portal' => true,
                ],
                [
                    'text' => 'Minhas Solicitações',
                    'route' => 'portal.solicitacoes',
                    'can' => 'portal.solicitacoes',
                    'icon' => 'fas fa-list',
                    'somente_portal' => true,
                ],
            ],
        ],
        [
            'text' => 'Biblioteca',
            'icon' => 'fas fa-book-open',
            'somente_portal' => true,
            'submenu' => [
                [
                    'text' => 'Meus Empréstimos',
                    'route' => 'portal.emprestimos',
                    'can' => 'portal.emprestimos',
                    'icon' => 'fas fa-book-reader',
                    'somente_portal' => true,
                ],
            ],
        ],
        [
            'text' => 'Pagamentos',
            'route' => 'portal.financeiro',
            'can' => 'portal.financeiro',
            'icon' => 'fas fa-wallet',
            'somente_portal' => true,
        ],
        [
            'text' => 'Bolsas e Descontos',
            'route' => 'portal.bolsas',
            'can' => 'portal.bolsas',
            'icon' => 'fas fa-percent',
            'somente_portal' => true,
        ],
        [
            'text' => 'Contratos',
            'route' => 'portal.contratos',
            'can' => 'portal.contratos',
            'icon' => 'fas fa-file-signature',
            'somente_portal' => true,
        ],
        [
            'text' => 'Documentos',
            'route' => 'portal.documentos',
            'can' => 'portal.documentos',
            'icon' => 'fas fa-file-alt',
            'somente_portal' => true,
        ],

        // ORGANIZAÇÃO ADMINISTRATIVA — cadastros e configuração
        // definidos pela coordenação/secretaria/administração.
        // Oculta para professores (eles tem a Operação Pedagógica).
        [
            'key' => 'org_admin',
            'text' => 'Organização Administrativa',
            'icon' => 'fas fa-cogs',
            'ocultar_professor' => true,
            'submenu' => [
                [
                    'text' => 'Escolas',
                    'route' => 'escola.index',
                    'can' => 'escola.index',
                    'icon' => 'fas fa-school',
                ],
                [
                    'text' => 'Estrutura Acadêmica',
                    'icon' => 'fas fa-sitemap',
                    'submenu' => [
                        [
                            'text' => 'Anos Letivos',
                            'route' => 'ano_letivo.index',
                            'can' => 'ano_letivo.index',
                            'icon' => 'fas fa-calendar-alt',
                        ],
                        [
                            'text' => 'Períodos Letivos',
                            'route' => 'periodo_letivo.index',
                            'can' => 'periodo_letivo.index',
                            'icon' => 'fas fa-calendar-week',
                        ],
                        [
                            'text' => 'Etapas',
                            'route' => 'etapa.index',
                            'can' => 'etapa.index',
                            'icon' => 'fas fa-layer-group',
                        ],
                        [
                            'text' => 'Disciplinas',
                            'route' => 'disciplina.index',
                            'can' => 'disciplina.index',
                            'icon' => 'fas fa-book',
                        ],
                    ],
                ],
                [
                    'text' => 'Turmas e Horários',
                    'icon' => 'fas fa-chalkboard-teacher',
                    'submenu' => [
                        [
                            'text' => 'Turmas',
                            'route' => 'turma.index',
                            'can' => 'turma.index',
                            'icon' => 'fas fa-chalkboard-teacher',
                        ],
                        [
                            'text' => 'Grades de Horário',
                            'route' => 'horarios.index',
                            'can' => 'horarios.index',
                            'icon' => 'fas fa-calendar-week',
                        ],
                        [
                            'text' => 'Matriz de Horários',
                            'route' => 'horario_matriz.index',
                            'can' => 'horario_matriz.index',
                            'icon' => 'fas fa-clock',
                        ],
                    ],
                ],
                [
                    'text' => 'Matrículas',
                    'icon' => 'fas fa-id-card',
                    'submenu' => [
                        [
                            'text' => 'Matrículas',
                            'route' => 'matricula.index',
                            'can' => 'matricula.index',
                            'icon' => 'fas fa-id-card',
                        ],
                        [
                            'text' => 'Rematrícula em Lote',
                            'route' => 'matricula.rematricula',
                            'can' => 'matricula.rematricula',
                            'icon' => 'fas fa-exchange-alt',
                        ],
                        [
                            'text' => 'Contratos',
                            'route' => 'contrato.index',
                            'can' => 'contrato.index',
                            'icon' => 'fas fa-file-signature',
                        ],
                        [
                            'text' => 'Pré-matrículas',
                            'route' => 'solicitacao_matricula.index',
                            'can' => 'solicitacao_matricula.index',
                            'icon' => 'fas fa-user-plus',
                        ],
                    ],
                ],
                [
                    'text' => 'Pessoas',
                    'icon' => 'fas fa-users',
                    'submenu' => [
                        [
                            'text' => 'Colaboradores',
                            'route' => ['usuario.index', ['grupo' => 'funcionarios']],
                            'can' => 'usuario.index',
                            'icon' => 'fas fa-briefcase',
                        ],
                        [
                            'text' => 'Alunos',
                            'route' => ['usuario.index', ['grupo' => 'alunos']],
                            'can' => 'usuario.index',
                            'icon' => 'fas fa-user-graduate',
                        ],
                        [
                            'text' => 'Responsáveis',
                            'route' => ['usuario.index', ['grupo' => 'responsaveis']],
                            'can' => 'usuario.index',
                            'icon' => 'fas fa-user-friends',
                        ],
                        [
                            'text' => 'Todos os usuários',
                            'route' => 'usuario.index',
                            'can' => 'usuario.index',
                            'icon' => 'fas fa-users',
                        ],
                        [
                            'text' => 'Perfis de Acesso',
                            'route' => 'regra.index',
                            'icon' => 'fas fa-user-shield',
                            'can' => 'acessar-superadmin',
                        ],
                    ],
                ],
                [
                    'text' => 'Dados e Integrações',
                    'icon' => 'fas fa-database',
                    'submenu' => [
                        [
                            'text' => 'Importação em Massa',
                            'route' => 'importacao.index',
                            'can' => 'importacao.index',
                            'icon' => 'fas fa-file-import',
                        ],
                        [
                            'text' => 'Educacenso/INEP',
                            'route' => 'educacenso.index',
                            'can' => 'educacenso.index',
                            'icon' => 'fas fa-file-export',
                        ],
                    ],
                ],
                [
                    'text' => 'Alunos e Família',
                    'icon' => 'fas fa-user-graduate',
                    'submenu' => [
                        [
                            'text' => 'Alunos',
                            'route' => 'aluno.index',
                            'can' => 'aluno.index',
                            'icon' => 'fas fa-user-graduate',
                        ],
                        [
                            'text' => 'Responsáveis',
                            'route' => 'responsavel.index',
                            'can' => 'responsavel.index',
                            'icon' => 'fas fa-user-friends',
                        ],
                        [
                            'text' => 'Portal Familiar',
                            'route' => 'portal.index',
                            'can' => 'portal.index',
                            'icon' => 'fas fa-home',
                        ],
                        [
                            'text' => 'Solicitações das Famílias',
                            'route' => 'solicitacao.index',
                            'can' => 'solicitacao.index',
                            'icon' => 'fas fa-inbox',
                        ],
                        [
                            'text' => 'Tipos de Solicitação',
                            'route' => 'tipo_solicitacao.index',
                            'can' => 'tipo_solicitacao.index',
                            'icon' => 'fas fa-list-ul',
                        ],
                        [
                            'text' => 'Documentos Solicitados',
                            'route' => 'documento_solicitacao.index',
                            'can' => 'documento_solicitacao.index',
                            'icon' => 'fas fa-file-import',
                        ],
                        [
                            'text' => 'Saúde dos Alunos',
                            'route' => 'saude.index',
                            'can' => 'saude.index',
                            'icon' => 'fas fa-notes-medical',
                        ],
                    ],
                ],
                [
                    'text' => 'Acompanhamento',
                    'icon' => 'fas fa-tasks',
                    'submenu' => [
                        [
                            'text' => 'Agendamentos',
                            'route' => 'agendamento.index',
                            'can' => 'agendamento.index',
                            'icon' => 'fas fa-calendar-check',
                        ],
                        [
                            'text' => 'Ocorrências',
                            'route' => 'ocorrencia.index',
                            'can' => 'ocorrencia.index',
                            'icon' => 'fas fa-exclamation-circle',
                        ],
                        [
                            'text' => 'Planos de Atendimento',
                            'route' => 'plano_atendimento.index',
                            'can' => 'plano_atendimento.index',
                            'icon' => 'fas fa-hands-helping',
                        ],
                        [
                            'text' => 'Atestados e Abonos',
                            'route' => 'justificativa.index',
                            'can' => 'justificativa.index',
                            'icon' => 'fas fa-file-medical',
                        ],
                        [
                            'text' => 'Tarefas',
                            'route' => 'tarefa.index',
                            'can' => 'tarefa.index',
                            'icon' => 'fas fa-tasks',
                        ],
                    ],
                ],
            ],
        ],

        // OPERAÇÃO PEDAGÓGICA — rotina do dia a dia acadêmico,
        // visível também para professores (filtrada por permissão).
        [
            'key' => 'op_pedagogica',
            'text' => 'Operação Pedagógica',
            'icon' => 'fas fa-chalkboard',
            'submenu' => [
                [
                    'text' => 'Calendário',
                    'icon' => 'fas fa-calendar-check',
                    'submenu' => [
                        [
                            'text' => 'Calendário Letivo',
                            'route' => 'calendario.index',
                            'can' => 'calendario.index',
                            'icon' => 'fas fa-calendar-alt',
                        ],
                        [
                            'text' => 'Feriados',
                            'route' => 'feriado.index',
                            'can' => 'feriado.index',
                            'icon' => 'fas fa-umbrella-beach',
                        ],
                        [
                            'text' => 'Agenda',
                            'route' => 'evento.index',
                            'can' => 'evento.index',
                            'icon' => 'fas fa-calendar-alt',
                        ],
                    ],
                ],
                [
                    'text' => 'Diário e Avaliações',
                    'icon' => 'fas fa-clipboard-check',
                    'submenu' => [
                        [
                            'text' => 'Diário de Classe',
                            'route' => 'diario.index',
                            'can' => 'diario.index',
                            'icon' => 'fas fa-clipboard-list',
                        ],
                        [
                            'text' => 'Avaliações',
                            'route' => 'avaliacao.index',
                            'can' => 'avaliacao.index',
                            'icon' => 'fas fa-star-half-alt',
                        ],
                        [
                            'text' => 'Agenda de Avaliações',
                            'route' => 'avaliacao.agenda',
                            'can' => 'avaliacao.index',
                            'icon' => 'fas fa-calendar-check',
                        ],
                        [
                            'text' => 'Boletim',
                            'route' => 'boletim.index',
                            'can' => 'boletim.index',
                            'icon' => 'fas fa-file-alt',
                        ],
                        [
                            'text' => 'Competências',
                            'route' => 'competencia.index',
                            'can' => 'competencia.index',
                            'icon' => 'fas fa-puzzle-piece',
                        ],
                        [
                            'text' => 'Cursos EAD',
                            'route' => 'curso.index',
                            'can' => 'curso.index',
                            'icon' => 'fas fa-video',
                        ],
                    ],
                ],
            ],
        ],

        // RELATÓRIOS
        [
            'key' => 'relatorios',
            'text' => 'Relatórios',
            'icon' => 'fas fa-chart-bar',
            'submenu' => [
                [
                    'text' => 'Frequência',
                    'route' => 'relatorio_frequencia.index',
                    'can' => 'relatorio_frequencia.index',
                    'icon' => 'fas fa-clipboard-check',
                ],
                [
                    'text' => 'Inadimplência',
                    'route' => 'relatorio_inadimplencia.index',
                    'can' => 'relatorio_inadimplencia.index',
                    'icon' => 'fas fa-money-bill-wave',
                ],
                [
                    'text' => 'Transporte',
                    'route' => 'relatorio_transporte.index',
                    'can' => 'relatorio_transporte.index',
                    'icon' => 'fas fa-route',
                ],
                [
                    'text' => 'Aproveitamento',
                    'route' => 'relatorio_aproveitamento.index',
                    'can' => 'relatorio_aproveitamento.index',
                    'icon' => 'fas fa-chart-line',
                ],
            ],
        ],

        // COMUNICAÇÃO
        [
            'key' => 'comunicacao',
            'text' => 'Comunicação',
            'icon' => 'fas fa-bullhorn',
            'submenu' => [
                [
                    'text' => 'Avisos',
                    'route' => 'aviso.index',
                    'can' => 'aviso.index',
                    'icon' => 'fas fa-bullhorn',
                ],
                [
                    'text' => 'Pesquisas',
                    'route' => 'pesquisa.index',
                    'can' => 'pesquisa.index',
                    'icon' => 'fas fa-poll',
                ],
            ],
        ],

        // OPERAÇÕES — setores de apoio escolar.
        [
            'key' => 'operacoes',
            'text' => 'Operações',
            'icon' => 'fas fa-concierge-bell',
            'submenu' => [
                [
                    'text' => 'Biblioteca',
                    'icon' => 'fas fa-book-open',
                    'submenu' => [
                        [
                            'text' => 'Empréstimos',
                            'route' => 'emprestimo.index',
                            'can' => 'emprestimo.index',
                            'icon' => 'fas fa-book-reader',
                        ],
                        [
                            'text' => 'Acervo',
                            'route' => 'livro.index',
                            'can' => 'livro.index',
                            'icon' => 'fas fa-book',
                        ],
                    ],
                ],
                [
                    'text' => 'Transporte',
                    'icon' => 'fas fa-bus',
                    'submenu' => [
                        [
                            'text' => 'Passageiros',
                            'route' => 'transporte_aluno.index',
                            'can' => 'transporte_aluno.index',
                            'icon' => 'fas fa-user-friends',
                        ],
                        [
                            'text' => 'Rotas',
                            'route' => 'rota_transporte.index',
                            'can' => 'rota_transporte.index',
                            'icon' => 'fas fa-route',
                        ],
                        [
                            'text' => 'Veículos',
                            'route' => 'veiculo.index',
                            'can' => 'veiculo.index',
                            'icon' => 'fas fa-truck',
                        ],
                    ],
                ],
                [
                    'text' => 'Alimentação',
                    'icon' => 'fas fa-utensils',
                    'submenu' => [
                        [
                            'text' => 'Cardápios',
                            'route' => 'cardapio.index',
                            'can' => 'cardapio.index',
                            'icon' => 'fas fa-concierge-bell',
                        ],
                    ],
                ],
                [
                    'text' => 'Estoque',
                    'icon' => 'fas fa-boxes',
                    'submenu' => [
                        [
                            'text' => 'Materiais',
                            'route' => 'material.index',
                            'can' => 'material.index',
                            'icon' => 'fas fa-box-open',
                        ],
                        [
                            'text' => 'Movimentação de Materiais',
                            'route' => 'material.movimentacao.index',
                            'can' => 'material.movimentacao.index',
                            'icon' => 'fas fa-exchange-alt',
                        ],
                    ],
                ],
            ],
        ],

        // CAPTAÇÃO DE ALUNOS (CRM)
        [
            'key' => 'captacao',
            'text' => 'Captação (CRM)',
            'route' => 'crm.index',
            'can' => 'crm.index',
            'icon' => 'fas fa-filter',
            'ocultar_professor' => true,
        ],

        // FINANCEIRO
        [
            'key' => 'financeiro',
            'text' => 'Financeiro',
            'icon' => 'fas fa-hand-holding-usd',
            'submenu' => [
                [
                    'text' => 'Cobrança',
                    'icon' => 'fas fa-file-invoice-dollar',
                    'submenu' => [
                        [
                            'text' => 'Mensalidades',
                            'route' => 'mensalidade.index',
                            'can' => 'mensalidade.index',
                            'icon' => 'fas fa-file-invoice-dollar',
                        ],
                        [
                            'text' => 'Planos de Mensalidade',
                            'route' => 'plano_mensalidade.index',
                            'can' => 'plano_mensalidade.index',
                            'icon' => 'fas fa-tags',
                        ],
                        [
                            'text' => 'Régua de Cobrança',
                            'route' => 'regua_cobranca.index',
                            'can' => 'regua_cobranca.index',
                            'icon' => 'fas fa-bell',
                        ],
                        [
                            'text' => 'Cobranças WhatsApp',
                            'route' => 'whatsapp_cobranca.index',
                            'can' => 'whatsapp_cobranca.index',
                            'icon' => 'fab fa-whatsapp',
                        ],
                        [
                            'text' => 'Renegociações',
                            'route' => 'renegociacao.index',
                            'can' => 'renegociacao.index',
                            'icon' => 'fas fa-handshake',
                        ],
                        [
                            'text' => 'Solicitações de Bolsa',
                            'route' => 'bolsa_solicitacao.index',
                            'can' => 'bolsa_solicitacao.index',
                            'icon' => 'fas fa-percent',
                        ],
                        [
                            'text' => 'NFS-e — Notas fiscais',
                            'route' => 'nfse.index',
                            'can' => 'nfse.index',
                            'icon' => 'fas fa-file-invoice',
                        ],
                    ],
                ],
                [
                    'text' => 'Tesouraria',
                    'icon' => 'fas fa-university',
                    'submenu' => [
                        [
                            'text' => 'Contas a Receber',
                            'route' => 'conta_receber.index',
                            'can' => 'conta_receber.index',
                            'icon' => 'fas fa-hand-holding-usd',
                        ],
                        [
                            'text' => 'Contas a Pagar',
                            'route' => 'despesa.index',
                            'can' => 'despesa.index',
                            'icon' => 'fas fa-file-invoice',
                        ],
                        [
                            'text' => 'Caixa',
                            'route' => 'caixa.index',
                            'can' => 'caixa.index',
                            'icon' => 'fas fa-cash-register',
                        ],
                        [
                            'text' => 'Cheques',
                            'route' => 'cheque.index',
                            'can' => 'cheque.index',
                            'icon' => 'fas fa-money-check',
                        ],
                        [
                            'text' => 'Conciliação Bancária',
                            'route' => 'conciliacao.index',
                            'can' => 'conciliacao.index',
                            'icon' => 'fas fa-exchange-alt',
                        ],
                        [
                            'text' => 'Plano de Contas',
                            'route' => 'plano_contas.index',
                            'can' => 'plano_contas.index',
                            'icon' => 'fas fa-sitemap',
                        ],
                    ],
                ],
                [
                    'text' => 'Análises',
                    'icon' => 'fas fa-chart-pie',
                    'submenu' => [
                        [
                            'text' => 'Visão Geral',
                            'route' => 'financeiro_visao_geral.index',
                            'can' => 'financeiro_visao_geral.index',
                            'icon' => 'fas fa-chart-line',
                        ],
                        [
                            'text' => 'Fluxo de Caixa',
                            'route' => 'fluxo_caixa.index',
                            'can' => 'fluxo_caixa.index',
                            'icon' => 'fas fa-chart-line',
                        ],
                        [
                            'text' => 'DRE',
                            'route' => 'dre.index',
                            'can' => 'dre.index',
                            'icon' => 'fas fa-balance-scale',
                        ],
                    ],
                ],
            ],
        ],

        // SISTEMA (somente superadmin)
        [
            'key' => 'configuracoes',
            'text' => 'Configurações',
            'icon' => 'fas fa-cogs',
            'can' => 'acessar-superadmin',
            'submenu' => [
                [
                    'text' => 'Painel da Rede',
                    'route' => 'rede.index',
                    'icon' => 'fas fa-network-wired',
                ],
                [
                    'text' => 'Empresas',
                    'route' => 'empresa.index',
                    'icon' => 'fas fa-building',
                ],
                [
                    'text' => 'Espelhar acesso',
                    'route' => 'espelhamento.index',
                    'can' => 'acessar-superadmin',
                    'icon' => 'fas fa-user-secret',
                ],
                [
                    'text' => 'Comandos',
                    'route' => 'comandos.index',
                    'icon' => 'fas fa-terminal',
                ],
                [
                    'text' => 'Logs',
                    'route' => 'log-viewer.index',
                    'icon' => 'fas fa-file-alt',
                ],
            ],
        ],
    ],
    /*
    |--------------------------------------------------------------------------
    | Menu Filters
    |--------------------------------------------------------------------------
    |
    | Here we can modify the menu filters of the admin panel.
    |
    | For detailed instructions you can look the menu filters section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Menu-Configuration
    |
    */

    'filters' => [
        App\Menu\Filters\AutoPermissionFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\GateFilter::class,
        App\Menu\Filters\SolicitacaoMatriculaBadgeFilter::class,
        App\Menu\Filters\RoutePermissionVisibilityFilter::class,
        App\Menu\Filters\ProfessorMenuFilter::class,
        App\Menu\Filters\PortalMenuFilter::class,
        App\Menu\Filters\RemoveEmptySubmenuFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\HrefFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\SearchFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\ActiveFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\ClassesFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\LangFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\DataFilter::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Plugins Initialization
    |--------------------------------------------------------------------------
    |
    | Here we can modify the plugins used inside the admin panel.
    |
    | For detailed instructions you can look the plugins section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Plugins-Configuration
    |
    */

    'plugins' => [
        'Datatables' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.10.19/js/dataTables.bootstrap4.min.js',
                ],
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.10.19/css/dataTables.bootstrap4.min.css',
                ],
            ],
        ],
        'Select2' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/select2/4.0.3/js/select2.min.js',
                ],
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/select2/4.0.3/css/select2.css',
                ],
            ],
        ],
        'Chartjs' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/Chart.js/2.7.0/Chart.bundle.min.js',
                ],
            ],
        ],
        'Sweetalert2' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.jsdelivr.net/npm/sweetalert2@8',
                ],
            ],
        ],
        'AppCustom' => [
            'active' => true,
            'files' => [
                [
                    'type' => 'css',
                    'asset' => true,
                    'location' => 'css/app-custom.css',
                ],
                [
                    'type' => 'js',
                    'asset' => true,
                    'location' => 'js/app-custom.js',
                ],
            ],
        ],
        'IcheckBootstrap' => [
            'active' => true,
            'files' => [
                [
                    'type' => 'css',
                    'asset' => true,
                    'location' => 'vendor/adminlte/plugins/icheck-bootstrap/icheck-bootstrap.min.css',
                ],
            ],
        ],
        'Pace' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/pace/1.0.2/themes/blue/pace-theme-center-radar.min.css',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/pace/1.0.2/pace.min.js',
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | IFrame
    |--------------------------------------------------------------------------
    |
    | Here we change the IFrame mode configuration. Note these changes will
    | only apply to the view that extends and enable the IFrame mode.
    |
    | For detailed instructions you can look the iframe mode section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/IFrame-Mode-Configuration
    |
    */

    'iframe' => [
        'default_tab' => [
            'url' => null,
            'title' => null,
        ],
        'buttons' => [
            'close' => true,
            'close_all' => true,
            'close_all_other' => true,
            'scroll_left' => true,
            'scroll_right' => true,
            'fullscreen' => true,
        ],
        'options' => [
            'loading_screen' => 10,
            'auto_show_new_tab' => true,
            'use_navbar_items' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Livewire
    |--------------------------------------------------------------------------
    |
    | Here we can enable the Livewire support.
    |
    | For detailed instructions you can look the livewire here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Other-Configuration
    |
    */

    'livewire' => false,
];
