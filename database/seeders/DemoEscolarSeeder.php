<?php

namespace Database\Seeders;

use App\Models\Aluno;
use App\Models\Atribuicao;
use App\Models\Avaliacao;
use App\Models\Aviso;
use App\Models\Cardapio;
use App\Models\Diario;
use App\Models\Disciplina;
use App\Models\Empresa;
use App\Models\EntregaTarefa;
use App\Models\Escola;
use App\Models\Etapa;
use App\Models\Frequencia;
use App\Models\Matricula;
use App\Models\Ocorrencia;
use App\Models\ParadaTransporte;
use App\Models\PeriodoLetivo;
use App\Models\Pessoa;
use App\Models\PlanoAtendimento;
use App\Models\Responsavel;
use App\Models\RotaTransporte;
use App\Models\Tarefa;
use App\Models\TransporteAluno;
use App\Models\Turma;
use App\Models\User;
use App\Models\Veiculo;
use App\Support\EmpresaContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Massa de demonstracao da REDE escolar completa.
 *
 * Pressupoe a empresa 'escola-demo' (criada pelo DatabaseSeeder).
 * Popula 3 escolas, 5 anos letivos (2022-2026), todas as etapas
 * com turmas A/B (~20-30 alunos por turma, coortes que progridem
 * de ano), periodos letivos configuraveis (4 bimestres na Central
 * e Norte; 2 semestres na Sul — ex. modelo de faculdade), diario,
 * frequencia, avaliacoes, notas, financeiro, avisos e biblioteca.
 * Tudo idempotente: se o tenant ja tiver alunos, a massa academica
 * nao e duplicada.
 *
 * Execute: php artisan db:seed --class=DemoEscolarSeeder
 *
 * ─────────────────────────────────────────────────────────────
 * COMO ACESSAR (tela /login — 3 campos)
 * ─────────────────────────────────────────────────────────────
 *
 * Campo "Slug da empresa":  escola-demo
 * Campo "E-mail ou usuário": um dos e-mails abaixo
 * Campo "Senha":             password   (igual para todos)
 *
 * Contas de teste por perfil:
 *
 *  diretor@escolademo.test        administrador  — acesso total a tudo
 *  prof1@escolademo.test          professor      — diario, chamada,
 *                                                 avaliacoes e boletim
 *                                                 apenas das turmas
 *                                                 em que leciona
 *                                                 (itinerante: duas
 *                                                 unidades, sem
 *                                                 conflito de horario)
 *  prof2@escolademo.test          professor      — idem prof1
 *  secretaria@escolademo.test     secretario    — cadastro e gestao
 *                                                 Academica/Administrativa
 *  coordenador@escolademo.test    coordenador    — visao academica
 *                                                 (sem escrita em
 *                                                 diarios/notas)
 *  responsavel@escolademo.test    responsavel    — PORTAL: pai dos
 *                                                 dois alunos demo
 *                                                 (RA-DEMO-01/02):
 *                                                 boletim,
 *                                                 frequencia e
 *                                                 financeiro deles
 *  aluno@escolademo.test          aluno          — PORTAL: irmao
 *                                                 mais velho
 *                                                 (RA-DEMO-01):
 *                                                 matriculas
 *                                                 2022-2026 em
 *                                                 progressao de
 *                                                 serie (3º->7º Ano)
 *                                                 com frequencia e
 *                                                 notas retroativas;
 *                                                 a irma tem 4 anos
 *                                                 a menos e segue
 *                                                 1º->3º Ano
 *  financeiro@escolademo.test     financeiro     — mensalidades,
 *                                                 planos, baixas e
 *                                                 inadimplencia
 *  bibliotecario@escolademo.test   bibliotecario  — acervo e
 *                                                 emprestimos de
 *                                                 livros
 *
 * Superadmin da plataforma (slug diferente):
 *  slug:   declass
 *  e-mail: admin@declass.test
 *  senha:  password
 *
 * O que conferir apos o login:
 *  - Menu lateral + cards do dashboard mudam conforme o perfil
 *  - responsavel/aluno caem direto no "Portal Familiar"
 *  - professor so ve as proprias turmas no diario/avaliacoes
 *  - boletim mostra medias, frequencia e notas por disciplina
 *  - pagina da turma lista colegas de classe e tarefas
 *    (atividades/trabalhos/provas) com entregas dos alunos
 *  - periodo-letivo mostra 4 bimestres (Central/Norte) e
 *    2 semestres (Unidade Sul)
 *  - escolas, anos letivos e turmas das 3 unidades em
 *    Vida Academica > Escolas / Anos Letivos / Turmas
 * ─────────────────────────────────────────────────────────────
 */
class DemoEscolarSeeder extends Seeder
{
    private const SENHA = 'password';

    private const ANO_INICIAL = 2022;

    private const ANO_ATUAL = 2026;

    /**
     * Trilhas por segmento: posicoes = "anos" que viram nome de
     * turma ("1º Ano A"). A coorte que entra na posicao 0 avanca
     * uma posicao por ano letivo.
     */
    private const TRILHAS = [
        'infantil' => [
            'etapa' => 'Educação Infantil',
            'segmento' => 'infantil',
            'ordem' => 1,
            'posicoes' => ['Pré I', 'Pré II'],
        ],
        'fundamental1' => [
            'etapa' => 'Fundamental I',
            'segmento' => 'fundamental',
            'ordem' => 2,
            'posicoes' => ['1º Ano', '2º Ano', '3º Ano', '4º Ano', '5º Ano'],
        ],
        'fundamental2' => [
            'etapa' => 'Fundamental II',
            'segmento' => 'fundamental',
            'ordem' => 3,
            'posicoes' => ['6º Ano', '7º Ano', '8º Ano', '9º Ano'],
        ],
        'medio' => [
            'etapa' => 'Ensino Médio',
            'segmento' => 'medio',
            'ordem' => 4,
            'posicoes' => ['1º Médio', '2º Médio', '3º Médio'],
        ],
    ];

    private const LETRAS = ['A', 'B'];

    /** Cache de etapa_id por trilha (o tenant e unico neste seeder). */
    private array $etapaCache = [];

    /** Maior sequencia de RA ja usada por escola (para colegas novos). */
    private array $seqAlunos = [];

    public function run(): void
    {
        // A massa e grande (~15 mil registros); garante tempo de execucao.
        @set_time_limit(0);

        $empresa = Empresa::query()->where('slug', 'escola-demo')->first();

        if (! $empresa) {
            $this->command->warn('Empresa escola-demo nao encontrada. Rode db:seed primeiro.');

            return;
        }

        app(EmpresaContext::class)->setEmpresaId($empresa->id);

        $this->call(PerfisEscolaresSeeder::class);

        $usuarios = $this->usuarios($empresa);
        $escolas = $this->escolas($empresa);

        // Massa academica: processada por escola — se a execucao
        // for interrompida, uma nova rodada retoma so o que falta.
        $this->massaAcademica($empresa, $escolas, $usuarios);
        $this->alunosPortalDemo($empresa, $escolas, $usuarios);
        $this->vincularPortalContas($empresa, $usuarios);

        // Modulos complementares: idempotentes, reexecutaveis.
        $this->financeiro($empresa);
        $this->comunicacao($empresa);
        $this->biblioteca($empresa);
        $this->transporte($empresa, array_values($escolas));
        $this->alimentacao($empresa, array_values($escolas));
        $this->ocorrencias($empresa);
        $this->planosAtendimento($empresa);
        $this->tarefas($empresa, $usuarios);
        $this->agenda($empresa, array_values($escolas), $usuarios);
        $this->feriadosNacionais($empresa);
        $this->pesquisas($empresa, array_values($escolas), $usuarios);
        $this->saude($empresa);
        $this->estoque($empresa, array_values($escolas));
        $this->solicitacoesMatricula($empresa, array_values($escolas), $usuarios);
        $this->matrizHorarios($empresa, array_values($escolas));
        $this->gradesCurriculares($empresa, array_values($escolas), $usuarios);

        $this->command->info('Massa demo criada com sucesso.');
    }

    /** Unidades da rede: reaproveita a Unidade Central do DatabaseSeeder. */
    private function escolas(Empresa $empresa): array
    {
        $defs = [
            'unidade-central' => ['nome' => 'Escola Vila Nova', 'cidade' => 'São Paulo', 'capacidade' => 1200, 'cor_primaria' => '#1e3a8a', 'cor_secundaria' => '#f59e0b'],
            'unidade-norte' => ['nome' => 'Unidade Norte', 'cidade' => 'São Paulo', 'capacidade' => 900, 'cor_primaria' => '#166534', 'cor_secundaria' => '#84cc16'],
            'unidade-sul' => ['nome' => 'Campus Sul', 'cidade' => 'São Paulo', 'capacidade' => 800, 'cor_primaria' => '#7c2d12', 'cor_secundaria' => '#fb923c'],
        ];

        $escolas = [];
        foreach ($defs as $slug => $d) {
            $escolas[$slug] = Escola::query()->firstOrCreate(
                ['empresa_id' => $empresa->id, 'slug' => $slug],
                [
                    'nome' => $d['nome'],
                    'email' => $slug.'@escolademo.test',
                    'cidade' => $d['cidade'],
                    'estado' => 'SP',
                    'capacidade_alunos' => $d['capacidade'],
                    'turno_padrao' => 'integral',
                    'cor_primaria' => $d['cor_primaria'],
                    'cor_secundaria' => $d['cor_secundaria'],
                    'ativa' => 'S',
                ]
            );
        }

        return $escolas;
    }

    /**
     * Matrizes de horario nomeadas (seg-sex) por escola+turno.
     * Slots legados (escola+turno sem horario_id) sao herdados
     * pela matriz criada; turmas se vinculam via horario_id.
     */
    private function matrizHorarios(Empresa $empresa, array $escolas): void
    {
        // Intervalo de 20min apos a 2a aula (gap entre o fim de uma
        // aula e o inicio da seguinte aparece como "Intervalo" na grade).
        $turnos = [
            'matutino' => [['07:00', '07:50'], ['07:50', '08:40'], ['09:00', '09:50'], ['09:50', '10:40'], ['10:40', '11:30']],
            'vespertino' => [['13:00', '13:50'], ['13:50', '14:40'], ['15:00', '15:50'], ['15:50', '16:40'], ['16:40', '17:30']],
        ];
        $nomes = ['matutino' => 'Matutino Regular', 'vespertino' => 'Vespertino Regular'];

        foreach ($escolas as $escola) {
            foreach ($turnos as $turno => $aulas) {
                $horario = \App\Models\Horario::firstOrCreate(
                    [
                        'empresa_id' => $empresa->id,
                        'escola_id' => $escola->id,
                        'turno' => $turno,
                        'nome' => $nomes[$turno],
                    ],
                    ['ativo' => 'S']
                );

                // Slots legados passam a pertencer a esta matriz.
                \App\Models\HorarioSlot::query()
                    ->where('empresa_id', $empresa->id)
                    ->where('escola_id', $escola->id)
                    ->where('turno', $turno)
                    ->whereNull('horario_id')
                    ->update(['horario_id' => $horario->id]);

                foreach ([1, 2, 3, 4, 5] as $dia) {
                    foreach ($aulas as $i => [$inicio, $fim]) {
                        // updateOrCreate: corrige os horarios de slots
                        // ja existentes (ex.: quando o intervalo muda).
                        \App\Models\HorarioSlot::updateOrCreate(
                            [
                                'empresa_id' => $empresa->id,
                                'horario_id' => $horario->id,
                                'dia_semana' => $dia,
                                'ordem' => $i + 1,
                            ],
                            [
                                'escola_id' => $escola->id,
                                'turno' => $turno,
                                'hora_inicio' => $inicio,
                                'hora_fim' => $fim,
                            ]
                        );
                    }
                }
            }
        }
    }

    /**
     * Grade semanal das turmas do ano atual: vincula cada turma a
     * matriz do seu turno e distribui as disciplinas ofertadas
     * pelos slots (proporcional a carga), respeitando os mesmos
     * conflitos do TurmaGradeService — professor nao fica em duas
     * salas no mesmo horario nem a sala recebe duas turmas —
     * alimentando "Meus Horarios" e a grade da turma de forma
     * organizada. Antes, redistribui as atribuicoes de professor
     * de forma equilibrada por disciplina.
     */
    private function gradesCurriculares(Empresa $empresa, array $escolas, array $usuarios): void
    {
        // Intervalo de cada celula por turma (dia|ordem => HH:MM|HH:MM)
        // — resolve o horario da turma (vinculado ou legado).
        $intervalosPorTurma = [];
        Turma::query()
            ->where('empresa_id', $empresa->id)
            ->with('horario.slots')
            ->get(['id', 'horario_id', 'escola_id', 'turno'])
            ->each(function ($t) use (&$intervalosPorTurma) {
                $slots = $t->horario?->slots;
                if ((! $slots || $slots->isEmpty()) && $t->escola_id && $t->turno) {
                    $slots = \App\Models\HorarioSlot::query()
                        ->where('escola_id', $t->escola_id)->where('turno', $t->turno)->get();
                }
                foreach (($slots ?? collect()) as $s) {
                    $intervalosPorTurma[$t->id][$s->dia_semana.'|'.$s->ordem]
                        = substr((string) $s->hora_inicio, 0, 5).'|'.substr((string) $s->hora_fim, 0, 5);
                }
            });

        // Ocupacao por professor e sala: lista de intervalos por
        // dia — professor itinerante nao pode estar em duas
        // escolas no mesmo horario real, mesmo com grades
        // diferentes; em dias distintos, sem problema.
        $ocupadoProf = [];
        $ocupadoSala = [];
        \App\Models\HorarioTurma::query()
            ->where('empresa_id', $empresa->id)
            ->get(['id', 'turma_id', 'dia_semana', 'ordem', 'user_id', 'sala'])
            ->each(function ($a) use (&$ocupadoProf, &$ocupadoSala, $intervalosPorTurma) {
                $iv = $intervalosPorTurma[$a->turma_id][$a->dia_semana.'|'.$a->ordem] ?? null;
                if (! $iv) {
                    return;
                }
                [$ini, $fim] = explode('|', $iv);
                if ($a->user_id) {
                    $ocupadoProf[$a->user_id][$a->dia_semana][] = ['i' => $ini, 'f' => $fim];
                }
                if ($a->sala) {
                    $ocupadoSala[mb_strtolower(trim($a->sala))][$a->dia_semana][] = ['i' => $ini, 'f' => $fim];
                }
            });

        // Verdadeiro se algum intervalo ocupado no dia sobrepoe
        // o candidato [ini,fim) — cobre grades com horarios
        // diferentes entre escolas.
        $conflita = function (array $mapa, int|string $chave, int $dia, string $ini, string $fim): bool {
            foreach (($mapa[$chave][$dia] ?? []) as $o) {
                if ($ini < $o['f'] && $o['i'] < $fim) {
                    return true;
                }
            }

            return false;
        };

        foreach ($escolas as $indice => $escola) {
            // prof1/prof2 sao itinerantes: lecionam nas duas
            // primeiras unidades (dias/horarios diferentes — o
            // controle de conflito impede sobreposicao real).
            $this->sincronizarAtribuicoes($empresa, $escola, $usuarios, $indice < 2);

            $horariosPorTurno = \App\Models\Horario::query()
                ->where('empresa_id', $empresa->id)
                ->where('escola_id', $escola->id)
                ->with('slots')
                ->get()
                ->keyBy('turno');

            if ($horariosPorTurno->isEmpty()) {
                continue;
            }

            $anoAtual = \App\Models\AnoLetivo::query()
                ->where('empresa_id', $empresa->id)
                ->where('escola_id', $escola->id)
                ->where('ano', self::ANO_ATUAL)
                ->first();

            // Vincula TODAS as turmas da escola a matriz do turno;
            // grade semanal so nas turmas do ano atual.
            Turma::query()
                ->where('empresa_id', $empresa->id)
                ->where('escola_id', $escola->id)
                ->whereNull('horario_id')
                ->get(['id', 'turno'])
                ->each(function ($t) use ($horariosPorTurno) {
                    if ($h = $horariosPorTurno->get($t->turno)) {
                        $t->horario_id = $h->id;
                        $t->save();
                    }
                });

            $turmas = Turma::query()
                ->where('empresa_id', $empresa->id)
                ->where('escola_id', $escola->id)
                ->when($anoAtual, fn ($q) => $q->where('ano_letivo_id', $anoAtual->id))
                ->with(['disciplinas', 'atribuicoes'])
                ->orderBy('id')
                ->get();

            // Salas deterministicas por escola+turno (C-M01 =
            // Unidade Central, matutino, sala 01): evita a colisao
            // de salas aleatorias que deixava turmas sem nenhum
            // slot livre, e mantem o nome legivel na grade.
            $siglaEscola = strtoupper(collect(explode('-', $escola->slug ?? 'escola'))->map(fn ($p) => mb_substr($p, 0, 1))->implode(''));
            $seqSala = ['matutino' => 0, 'vespertino' => 0];
            $letraTurno = ['matutino' => 'M', 'vespertino' => 'V'];
            foreach ($turmas as $turma) {
                $seqSala[$turma->turno] = ($seqSala[$turma->turno] ?? 0) + 1;
                $salaNome = 'Sala '.$siglaEscola.'-'.($letraTurno[$turma->turno] ?? 'T').str_pad((string) $seqSala[$turma->turno], 2, '0', STR_PAD_LEFT);
                if ($turma->sala !== $salaNome) {
                    $turma->sala = $salaNome;
                    $turma->save();
                }
            }

            foreach ($turmas as $turma) {
                $horario = $horariosPorTurno->get($turma->turno);
                if (! $horario || $horario->slots->isEmpty()) {
                    continue;
                }

                if (! $turma->horario_id) {
                    $turma->horario_id = $horario->id;
                    $turma->save();
                }

                $jaMontada = \App\Models\HorarioTurma::query()
                    ->where('turma_id', $turma->id)->exists();
                if ($jaMontada) {
                    continue;
                }

                // Candidatos em ordem de aula x dia (coluna a coluna)
                // com deslocamento por turma para nao competirem
                // sempre pelos mesmos slots.
                $celulas = [];
                foreach ($horario->slots->pluck('ordem')->unique()->sort() as $ordem) {
                    foreach ($horario->slots->pluck('dia_semana')->unique()->sort() as $dia) {
                        $celulas[] = [$dia, $ordem];
                    }
                }
                $offset = count($celulas) ? $turma->id % count($celulas) : 0;
                $celulas = array_merge(array_slice($celulas, $offset), array_slice($celulas, 0, $offset));

                $livres = array_fill_keys(array_map(fn ($c) => $c[0].'|'.$c[1], $celulas), true);
                $profPorDisciplina = $turma->atribuicoes->where('ativo', 'S')->keyBy('disciplina_id');
                $salaKey = $turma->sala ? mb_strtolower(trim($turma->sala)) : null;
                $intervaloCelula = $horario->slots
                    ->mapWithKeys(fn ($s) => [
                        $s->dia_semana.'|'.$s->ordem => substr((string) $s->hora_inicio, 0, 5).'|'.substr((string) $s->hora_fim, 0, 5),
                    ])->all();

                $nDisc = max(1, $turma->disciplinas->count());
                $quota = intdiv(count($celulas), $nDisc);
                $extra = count($celulas) % $nDisc;

                DB::transaction(function () use ($turma, $celulas, &$livres, $profPorDisciplina, $salaKey, $intervaloCelula, $conflita, $quota, $extra, $empresa, $escola, &$ocupadoProf, &$ocupadoSala) {
                    foreach ($turma->disciplinas->values() as $idx => $disciplina) {
                        $alvo = min(
                            max(1, (int) ($disciplina->pivot->carga_horaria_semanal ?? $quota)),
                            $quota + ($idx < $extra ? 1 : 0)
                        );
                        $profId = $profPorDisciplina->get($disciplina->id)?->user_id;

                        for ($k = 0; $k < $alvo; $k++) {
                            $pick = null;
                            $semProf = false;

                            foreach ($celulas as [$dia, $ordem]) {
                                if (empty($livres[$dia.'|'.$ordem])) {
                                    continue;
                                }
                                [$ini, $fim] = explode('|', $intervaloCelula[$dia.'|'.$ordem]);
                                if ($profId && $conflita($ocupadoProf, $profId, $dia, $ini, $fim)) {
                                    continue;
                                }
                                if ($salaKey && $conflita($ocupadoSala, $salaKey, $dia, $ini, $fim)) {
                                    continue;
                                }
                                $pick = [$dia, $ordem, $ini, $fim];
                                break;
                            }

                            // Professor sem slot livre: aula ainda entra
                            // na grade, mas sem docente vinculado.
                            if (! $pick && $profId) {
                                foreach ($celulas as [$dia, $ordem]) {
                                    if (empty($livres[$dia.'|'.$ordem])) {
                                        continue;
                                    }
                                    [$ini, $fim] = explode('|', $intervaloCelula[$dia.'|'.$ordem]);
                                    if ($salaKey && $conflita($ocupadoSala, $salaKey, $dia, $ini, $fim)) {
                                        continue;
                                    }
                                    $pick = [$dia, $ordem, $ini, $fim];
                                    $semProf = true;
                                    break;
                                }
                            }

                            if (! $pick) {
                                break;
                            }

                            [$dia, $ordem, $ini, $fim] = $pick;
                            \App\Models\HorarioTurma::create([
                                'empresa_id' => $empresa->id,
                                'escola_id' => $escola->id,
                                'turma_id' => $turma->id,
                                'dia_semana' => $dia,
                                'ordem' => $ordem,
                                'disciplina_id' => $disciplina->id,
                                'user_id' => $semProf ? null : $profId,
                                'sala' => $turma->sala,
                            ]);
                            unset($livres[$dia.'|'.$ordem]);
                            if ($profId && ! $semProf) {
                                $ocupadoProf[$profId][$dia][] = ['i' => $ini, 'f' => $fim];
                            }
                            if ($salaKey) {
                                $ocupadoSala[$salaKey][$dia][] = ['i' => $ini, 'f' => $fim];
                            }
                        }
                    }
                });
            }
        }
    }

    /**
     * Estrutura academica completa por escola: anos letivos,
     * periodos, etapas, turmas, coortes de alunos, matriculas e
     * a operacao completa do ano atual. Idempotente por escola.
     */
    private function massaAcademica(Empresa $empresa, array $escolas, array $usuarios): void
    {
        $this->etapas($empresa);
        $this->disciplinas($empresa);

        foreach ($escolas as $escola) {
            // Considera populada so quando ha matriculas ativas no
            // ano atual — coortes criadas sem operacao nao contam,
            // entao uma execucao interrompida pode ser retomada.
            $populada = Matricula::query()
                ->where('empresa_id', $empresa->id)
                ->where('status', 'ativa')
                ->whereHas('anoLetivo', fn ($q) => $q->where('ano', self::ANO_ATUAL))
                ->whereHas('turma', fn ($q) => $q->where('escola_id', $escola->id))
                ->exists();

            if ($populada) {
                $this->command->info("Escola {$escola->nome} ja populada — pulando.");

                continue;
            }

            $this->command->info("Populando {$escola->nome}...");

            // Transacao por escola: se o processo morrer no meio
            // (ex.: timeout), o rollback deixa a escola intacta
            // para a proxima execucao recomecar do zero.
            DB::transaction(function () use ($empresa, $escola, $usuarios) {
                $semestres = $escola->slug === 'unidade-sul';
                $coortes = $this->criarCoortes($empresa, $escola);
                $rows = $this->matriculasDaEscola($empresa, $escola, $semestres, $coortes);

                foreach (array_chunk($rows, 500) as $chunk) {
                    DB::table('matriculas')->insert($chunk);
                }

                $this->operacaoEscola($empresa, $escola, $usuarios);
            });

            $this->command->info("  {$escola->nome}: populada.");
        }
    }

    /** Etapas (segmentos) compartilhadas pelo tenant. */
    private function etapas(Empresa $empresa): array
    {
        $etapas = [];
        foreach (self::TRILHAS as $key => $trilha) {
            $etapas[$key] = Etapa::firstOrCreate(
                ['empresa_id' => $empresa->id, 'nome' => $trilha['etapa']],
                [
                    'segmento' => $trilha['segmento'],
                    'ordem' => $trilha['ordem'],
                    'ativo' => 'S',
                ]
            );
        }

        return $etapas;
    }

    /** Disciplinas base compartilhadas pelo tenant. */
    private function disciplinas(Empresa $empresa)
    {
        $disciplinas = collect();
        foreach ([
            ['Matemática', 'MAT'], ['Português', 'POR'], ['Ciências', 'CIE'],
            ['História', 'HIS'], ['Geografia', 'GEO'], ['Inglês', 'ING'],
            ['Educação Física', 'EDF'], ['Artes', 'ART'],
        ] as [$nome, $sigla]) {
            $disciplinas->push(Disciplina::firstOrCreate(
                ['empresa_id' => $empresa->id, 'nome' => $nome],
                ['sigla' => $sigla]
            ));
        }

        return $disciplinas;
    }

    /**
     * Coortes de alunos por trilha: entram no inicio da trilha e
     * avancam uma posicao por ano. Entradas anteriores a 2022
     * garantem que TODA posicao esteja preenchida em todos os
     * anos da janela — ex.: Fundamental I entra desde 2018.
     *
     * @return array<string, array<int, array{entrada:int,letra:string,alunos:array<int,int>}>>
     */
    private function criarCoortes(Empresa $empresa, Escola $escola): array
    {
        $coortes = [];
        $contador = 0;

        foreach (self::TRILHAS as $key => $trilha) {
            $tamanhoTrilha = count($trilha['posicoes']);
            $primeiraEntrada = self::ANO_INICIAL - ($tamanhoTrilha - 1);

            foreach (range($primeiraEntrada, self::ANO_ATUAL) as $entrada) {
                foreach (self::LETRAS as $letra) {
                    $alunosIds = [];
                    $total = random_int(20, 30);

                    for ($i = 0; $i < $total; $i++) {
                        $contador++;
                        [$aluno] = $this->criarAlunoComResponsavel(
                            $empresa, $escola, $contador, $entrada
                        );
                        $alunosIds[] = $aluno->id;
                    }

                    $coortes[$key][] = [
                        'entrada' => $entrada,
                        'letra' => $letra,
                        'alunos' => $alunosIds,
                    ];
                }
            }
        }

        return $coortes;
    }

    /** Pessoa + aluno + responsavel legal + vinculo (1 coorte). */
    private function criarAlunoComResponsavel(Empresa $empresa, Escola $escola, int $seq, int $anoEntrada): array
    {
        $pessoa = Pessoa::create([
            'empresa_id' => $empresa->id,
            'nome' => fake()->name(),
            'cpf' => fake()->unique()->numerify('###.###.###-##'),
            'data_nascimento' => fake()->dateTimeBetween('-17 years', '-6 years')->format('Y-m-d'),
            'sexo' => fake()->randomElement(['M', 'F']),
            'email' => fake()->unique()->safeEmail(),
            'telefone' => fake()->numerify('119########'),
        ]);

        $aluno = Aluno::create([
            'empresa_id' => $empresa->id,
            'pessoa_id' => $pessoa->id,
            'escola_id' => $escola->id,
            'registro_academico' => 'RA-'.$escola->id.'-'.str_pad($seq, 5, '0', STR_PAD_LEFT),
            'data_ingresso' => $anoEntrada.'-02-05',
            'turno_preferencial' => fake()->randomElement(['matutino', 'vespertino', 'integral']),
            'ativo' => 'S',
        ]);

        $respPessoa = Pessoa::create([
            'empresa_id' => $empresa->id,
            'nome' => fake()->name(),
            'cpf' => fake()->unique()->numerify('###.###.###-##'),
            'data_nascimento' => fake()->dateTimeBetween('-50 years', '-25 years')->format('Y-m-d'),
            'sexo' => fake()->randomElement(['M', 'F']),
            'email' => fake()->unique()->safeEmail(),
            'celular' => fake()->numerify('119########'),
        ]);

        $responsavel = Responsavel::create([
            'empresa_id' => $empresa->id,
            'pessoa_id' => $respPessoa->id,
            'profissao' => fake()->randomElement(['Comerciante', 'Professor', 'Enfermeiro', 'Advogado', 'Autônomo', 'Funcionário público']),
            'local_trabalho' => fake()->company(),
            'ativo' => 'S',
        ]);

        $aluno->responsaveis()->attach($responsavel->id, [
            'tipo' => 'legal',
            'principal' => true,
            'pode_retirar' => true,
            'autoriza_contato' => true,
        ]);

        return [$aluno, $responsavel];
    }

    /**
     * Anos letivos, periodos, turmas e matriculas de uma escola.
     * Retorna as linhas de matricula para insert em lote.
     */
    private function matriculasDaEscola(
        Empresa $empresa,
        Escola $escola,
        bool $semestres,
        array $coortes
    ): array {
        $rows = [];
        $agora = now();
        $anos = range(self::ANO_INICIAL, self::ANO_ATUAL);

        foreach ($anos as $ano) {
            $anoLetivo = \App\Models\AnoLetivo::firstOrCreate(
                ['empresa_id' => $empresa->id, 'escola_id' => $escola->id, 'ano' => $ano],
                [
                    'data_inicio' => $ano.'-02-01',
                    'data_fim' => $ano.'-12-15',
                    'status' => $ano === self::ANO_ATUAL ? 'letivo' : 'encerrado',
                    'periodicidade' => $semestres ? 'semestral' : 'bimestral',
                    'ativo' => 'S',
                ]
            );

            $this->criarPeriodos($empresa, $escola, $anoLetivo, $semestres);

            // Turmas do ano: toda posicao A/B de cada trilha.
            $turmasAno = [];
            foreach (self::TRILHAS as $key => $trilha) {
                $etapaId = $this->etapaId($empresa, $key);
                foreach ($trilha['posicoes'] as $pos => $nomePosicao) {
                    foreach (self::LETRAS as $letra) {
                        $nome = $nomePosicao.' '.$letra;
                        $turma = Turma::firstOrCreate(
                            ['empresa_id' => $empresa->id, 'nome' => $nome, 'ano_letivo_id' => $anoLetivo->id],
                            [
                                'escola_id' => $escola->id,
                                'etapa_id' => $etapaId,
                                'turno' => fake()->randomElement(['matutino', 'vespertino']),
                                'sala' => 'Sala '.fake()->numberBetween(1, 30),
                                'capacidade_maxima' => 35,
                                'ativo' => 'S',
                            ]
                        );
                        $turmasAno["$key|$pos|$letra"] = $turma;
                    }
                }
            }

            // Disciplinas ofertadas em todas as turmas do ano.
            $disciplinas = Disciplina::query()->where('empresa_id', $empresa->id)->get();
            foreach ($turmasAno as $turma) {
                foreach ($disciplinas as $disciplina) {
                    DB::table('turma_disciplina')->updateOrInsert(
                        ['turma_id' => $turma->id, 'disciplina_id' => $disciplina->id],
                        ['carga_horaria_semanal' => fake()->numberBetween(3, 6), 'created_at' => $agora, 'updated_at' => $agora]
                    );
                }
            }

            // Matriculas: cada coorte ocupa a posicao (ano - entrada).
            foreach (self::TRILHAS as $key => $trilha) {
                $tamanho = count($trilha['posicoes']);
                foreach ($coortes[$key] as $coorte) {
                    $pos = $ano - $coorte['entrada'];
                    if ($pos < 0 || $pos >= $tamanho) {
                        continue;
                    }

                    $turma = $turmasAno["$key|$pos|{$coorte['letra']}"];
                    $status = $ano === self::ANO_ATUAL ? 'ativa' : 'concluida';

                    foreach ($coorte['alunos'] as $i => $alunoId) {
                        $rows[] = [
                            'empresa_id' => $empresa->id,
                            'aluno_id' => $alunoId,
                            'turma_id' => $turma->id,
                            'ano_letivo_id' => $anoLetivo->id,
                            'status' => $status,
                            'numero_chamada' => $i + 1,
                            'data_matricula' => $ano.'-02-05',
                            'data_saida' => $status === 'concluida' ? $ano.'-12-10' : null,
                            'created_at' => $agora,
                            'updated_at' => $agora,
                        ];
                    }
                }
            }

        }

        return $rows;
    }

    /** Cache simples de etapa_id por trilha dentro do tenant. */
    private function etapaId(Empresa $empresa, string $key): int
    {
        if (! isset($this->etapaCache[$key])) {
            $this->etapaCache[$key] = Etapa::query()
                ->where('empresa_id', $empresa->id)
                ->where('nome', self::TRILHAS[$key]['etapa'])
                ->value('id');
        }

        return $this->etapaCache[$key];
    }

    /**
     * Periodos letivos do ano: 4 bimestres nas unidades regulares
     * e 2 semestres de ~6 meses no Campus Sul (modelo faculdade) —
     * demonstrando que a quantidade/nome sao configuraveis.
     */
    private function criarPeriodos(Empresa $empresa, Escola $escola, \App\Models\AnoLetivo $anoLetivo, bool $semestres): void
    {
        $periodos = $semestres
            ? [
                [1, '1º Semestre', '02-01', '07-15'],
                [2, '2º Semestre', '07-20', '12-10'],
            ]
            : [
                [1, '1º Bimestre', '02-01', '04-15'],
                [2, '2º Bimestre', '04-20', '06-30'],
                [3, '3º Bimestre', '07-01', '09-15'],
                [4, '4º Bimestre', '09-20', '12-10'],
            ];

        foreach ($periodos as [$ordem, $nome, $ini, $fim]) {
            PeriodoLetivo::firstOrCreate(
                ['empresa_id' => $empresa->id, 'ano_letivo_id' => $anoLetivo->id, 'ordem' => $ordem],
                [
                    'escola_id' => $escola->id,
                    'nome' => $nome,
                    'data_inicio' => $anoLetivo->ano.'-'.$ini,
                    'data_fim' => $anoLetivo->ano.'-'.$fim,
                    'ativo' => 'S',
                ]
            );
        }
    }

    /**
     * Operacao completa do ano atual de UMA escola: atribuicoes
     * de professor, diarios, frequencias, avaliacoes e notas.
     * Anos anteriores ficam com estrutura + matriculas.
     */
    private function operacaoEscola(Empresa $empresa, Escola $escola, array $usuarios): void
    {
        $anoLetivo = \App\Models\AnoLetivo::query()
            ->where('empresa_id', $empresa->id)
            ->where('escola_id', $escola->id)
            ->where('ano', self::ANO_ATUAL)
            ->first();
        if (! $anoLetivo) {
            return;
        }

        $professores = collect([$usuarios['prof1'], $usuarios['prof2']])->filter();

        $turmas = Turma::query()
            ->where('empresa_id', $empresa->id)
            ->where('escola_id', $escola->id)
            ->where('ano_letivo_id', $anoLetivo->id)
            ->with('disciplinas')
            ->get();

        $periodosPorAno = PeriodoLetivo::query()
            ->where('ano_letivo_id', $anoLetivo->id)
            ->where('ativo', 'S')
            ->orderBy('ordem')
            ->get()
            ->keyBy('ordem');

        $matriculasPorTurma = Matricula::query()
            ->whereIn('turma_id', $turmas->pluck('id'))
            ->where('status', 'ativa')
            ->get()
            ->groupBy('turma_id');

        $periodo1 = $periodosPorAno->get(1);
        $periodo2 = $periodosPorAno->get(2) ?? $periodosPorAno->get(1);
        $i = 0;

        foreach ($turmas as $turma) {
            $matriculas = $matriculasPorTurma->get($turma->id, collect());
            if ($matriculas->isEmpty()) {
                continue;
            }

            foreach ($turma->disciplinas as $disciplina) {
                // Atribuicao titular professor (so ano atual).
                $prof = $professores->isNotEmpty()
                    ? $professores[$i++ % $professores->count()]
                    : null;

                Atribuicao::firstOrCreate(
                    [
                        'empresa_id' => $empresa->id,
                        'turma_id' => $turma->id,
                        'disciplina_id' => $disciplina->id,
                    ],
                    [
                        'user_id' => $prof?->id,
                        'papel' => 'titular',
                        'ativo' => 'S',
                    ]
                );

                // Diarios + frequencias: 3 aulas recentes do ano.
                foreach (['2026-03-10', '2026-03-12', '2026-03-17'] as $data) {
                    $diario = Diario::firstOrCreate(
                        [
                            'empresa_id' => $empresa->id,
                            'turma_id' => $turma->id,
                            'disciplina_id' => $disciplina->id,
                            'data' => $data,
                        ],
                        [
                            'user_id' => $prof?->id ?? $usuarios['prof1']->id,
                            'conteudo' => fake()->randomElement([
                                'Revisão de conteúdo', 'Exercícios práticos', 'Leitura e interpretação',
                                'Apresentação de projeto', 'Dinâmica em grupo', 'Correção de atividade',
                            ]),
                        ]
                    );

                    $freqRows = [];
                    foreach ($matriculas as $matricula) {
                        $freqRows[] = [
                            'empresa_id' => $empresa->id,
                            'diario_id' => $diario->id,
                            'matricula_id' => $matricula->id,
                            'status' => fake()->randomElement(
                                ['presente', 'presente', 'presente', 'presente', 'presente', 'falta', 'justificada']
                            ),
                            'justificativa' => null,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                    foreach ($matriculas as $j => $matricula) {
                        if ($freqRows[$j]['status'] === 'justificada') {
                            $freqRows[$j]['justificativa'] = 'Atestado médico';
                        }
                    }
                    foreach (array_chunk($freqRows, 400) as $chunk) {
                        DB::table('frequencias')->insertOrIgnore($chunk);
                    }
                }

                // Avaliacoes ligadas aos periodos letivos + notas. Um mesmo
                // periodo pode ter mais de uma (prova + trabalho, seminario...).
                $periodosSeed = collect([$periodo1, $periodo2])->filter()->unique('id')->values();
                if ($periodosSeed->isEmpty()) {
                    $periodosSeed = collect([null]);
                }

                foreach ($periodosSeed as $periodo) {
                    $nomePeriodo = $periodo?->nome ?? '1º Período';
                    $fimPeriodo = \Carbon\Carbon::parse($periodo?->data_fim ?? self::ANO_ATUAL.'-04-15');

                    foreach ([
                        ['trabalho', 'Trabalho', 15],
                        ['prova', 'Prova', 7],
                    ] as [$tipo, $rotulo, $diasAntes]) {
                        $avaliacao = Avaliacao::firstOrCreate(
                            [
                                'empresa_id' => $empresa->id,
                                'turma_id' => $turma->id,
                                'disciplina_id' => $disciplina->id,
                                'nome' => $rotulo.' '.$nomePeriodo,
                            ],
                            [
                                'user_id' => $prof?->id ?? $usuarios['prof1']->id,
                                'tipo' => $tipo,
                                'periodo' => $nomePeriodo,
                                'periodo_letivo_id' => $periodo?->id,
                                'data' => $fimPeriodo->copy()->subDays($diasAntes)->toDateString(),
                                'nota_maxima' => 10,
                            ]
                        );

                        $notaRows = [];
                        foreach ($matriculas as $matricula) {
                            $nota = fake()->boolean(75)
                                ? fake()->randomFloat(1, 5, 10)
                                : fake()->randomFloat(1, 0, 4.9);
                            $notaRows[] = [
                                'empresa_id' => $empresa->id,
                                'avaliacao_id' => $avaliacao->id,
                                'matricula_id' => $matricula->id,
                                'nota' => $nota,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        }
                        foreach (array_chunk($notaRows, 400) as $chunk) {
                            DB::table('notas')->insertOrIgnore($chunk);
                        }
                    }
                }
            }
        }
    }

    /**
     * Familia demo do portal na Unidade Central: dois irmaos com
     * 4 anos de diferenca (refletida na serie). O mais velho —
     * dono da conta aluno@ — tem matriculas em todos os anos da
     * janela em progressao de serie (3º Ano 2022 -> 7º Ano 2026,
     * cruzando Fundamental I -> II); a irma entrou em 2024 e segue
     * 1º -> 3º Ano. Ambos sao filhos do responsavel@. As turmas
     * do trajeto recebem colegas de classe, frequencia,
     * avaliacoes, notas retroativas e tarefas com entregas — o
     * historico escolar dos dois sai completo e o portal mostra
     * atividades/provas para responder e acompanhar.
     */
    private function alunosPortalDemo(Empresa $empresa, array $escolas, array $usuarios): void
    {
        $escola = $escolas['unidade-central'] ?? null;
        if (! $escola) {
            return;
        }

        $respPessoa = Pessoa::firstOrCreate(
            ['empresa_id' => $empresa->id, 'cpf' => '900.000.000-01'],
            [
                'nome' => 'Responsável Demo',
                'data_nascimento' => '1985-06-15',
                'sexo' => 'M',
                'email' => 'responsavel.demo@escolademo.test',
                'celular' => '11990000001',
            ]
        );

        $responsavel = Responsavel::firstOrCreate(
            ['empresa_id' => $empresa->id, 'pessoa_id' => $respPessoa->id],
            ['profissao' => 'Contador', 'local_trabalho' => 'Escritório próprio', 'ativo' => 'S']
        );

        $filhos = [
            [
                'cpf' => '900.000.000-02',
                'nome' => 'Aluno Demo Portal',
                'nascimento' => '2013-03-20',
                'sexo' => 'M',
                'registro' => 'RA-DEMO-01',
                'trajeto' => [
                    2022 => '3º Ano A', 2023 => '4º Ano A', 2024 => '5º Ano A',
                    2025 => '6º Ano A', 2026 => '7º Ano A',
                ],
            ],
            [
                'cpf' => '900.000.000-03',
                'nome' => 'Aluna Demo Portal',
                'nascimento' => '2017-09-08',
                'sexo' => 'F',
                'registro' => 'RA-DEMO-02',
                'trajeto' => [
                    2024 => '1º Ano A', 2025 => '2º Ano A', 2026 => '3º Ano A',
                ],
            ],
        ];

        $turmasOperadas = [];

        foreach ($filhos as $filho) {
            $pessoa = Pessoa::firstOrCreate(
                ['empresa_id' => $empresa->id, 'cpf' => $filho['cpf']],
                [
                    'nome' => $filho['nome'],
                    'data_nascimento' => $filho['nascimento'],
                    'sexo' => $filho['sexo'],
                    'email' => strtolower($filho['registro']).'@escolademo.test',
                    'telefone' => '11990000002',
                ]
            );

            $aluno = Aluno::firstOrCreate(
                ['empresa_id' => $empresa->id, 'registro_academico' => $filho['registro']],
                [
                    'pessoa_id' => $pessoa->id,
                    'escola_id' => $escola->id,
                    'data_ingresso' => min(array_keys($filho['trajeto'])).'-02-05',
                    'turno_preferencial' => 'matutino',
                    'ativo' => 'S',
                ]
            );

            $aluno->responsaveis()->syncWithoutDetaching([
                $responsavel->id => [
                    'tipo' => 'legal',
                    'principal' => true,
                    'pode_retirar' => true,
                    'autoriza_contato' => true,
                ],
            ]);

            foreach ($filho['trajeto'] as $ano => $nomeTurma) {
                // Ano letivo/turma sao criados se faltarem: a massa de
                // coortes normalmente ja cobre, mas bases populadas por
                // versao antiga do seeder podem nao ter a estrutura.
                $anoLetivo = \App\Models\AnoLetivo::firstOrCreate(
                    ['empresa_id' => $empresa->id, 'escola_id' => $escola->id, 'ano' => $ano],
                    [
                        'data_inicio' => $ano.'-02-01',
                        'data_fim' => $ano.'-12-15',
                        'status' => $ano === self::ANO_ATUAL ? 'letivo' : 'encerrado',
                        'periodicidade' => 'bimestral',
                        'ativo' => 'S',
                    ]
                );

                if (! $anoLetivo->periodos()->exists()) {
                    $this->criarPeriodos($empresa, $escola, $anoLetivo, false);
                }

                $turma = Turma::firstOrCreate(
                    ['empresa_id' => $empresa->id, 'nome' => $nomeTurma, 'ano_letivo_id' => $anoLetivo->id],
                    [
                        'escola_id' => $escola->id,
                        'etapa_id' => $this->etapaIdPorPosicao($empresa, $nomeTurma),
                        'turno' => 'matutino',
                        'sala' => 'Sala '.fake()->numberBetween(1, 30),
                        'capacidade_maxima' => 35,
                        'ativo' => 'S',
                    ]
                );

                if (! $turma->disciplinas()->exists()) {
                    foreach (Disciplina::query()->where('empresa_id', $empresa->id)->get() as $disciplina) {
                        DB::table('turma_disciplina')->updateOrInsert(
                            ['turma_id' => $turma->id, 'disciplina_id' => $disciplina->id],
                            [
                                'carga_horaria_semanal' => fake()->numberBetween(3, 6),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        );
                    }
                }

                $status = $ano === self::ANO_ATUAL ? 'ativa' : 'concluida';

                $matricula = Matricula::firstOrCreate(
                    ['aluno_id' => $aluno->id, 'ano_letivo_id' => $anoLetivo->id],
                    [
                        'empresa_id' => $empresa->id,
                        'turma_id' => $turma->id,
                        'status' => $status,
                        'numero_chamada' => (int) Matricula::query()
                            ->where('turma_id', $turma->id)->max('numero_chamada') + 1,
                        'data_matricula' => $ano.'-02-05',
                        'data_saida' => $status === 'concluida' ? $ano.'-12-10' : null,
                    ]
                );

                // Matricula do ano ja existente em outra turma (base
                // populada por versao antiga) e movida para a turma
                // do trajeto demo.
                if ($matricula->turma_id !== $turma->id
                    && ! Matricula::query()
                        ->where('aluno_id', $aluno->id)
                        ->where('turma_id', $turma->id)
                        ->exists()) {
                    $matricula->update([
                        'turma_id' => $turma->id,
                        'numero_chamada' => (int) DB::table('matriculas')
                            ->where('turma_id', $turma->id)->max('numero_chamada') + 1,
                    ]);
                }

                $turmasOperadas[$turma->id] = $turma;
            }
        }

        // Anos anteriores: cria diarios/avaliacoes retroativos.
        // Ano atual: so completa as lacunas dos dois alunos nos
        // registros ja criados pela operacao regular.
        $professores = collect([$usuarios['prof1'], $usuarios['prof2']])->filter()->values();
        foreach ($turmasOperadas as $turma) {
            $this->garantirColegas($empresa, $turma);
            $this->operacaoTurmaHistorica($empresa, $turma, $professores, $usuarios['prof1']->id);
        }
        $this->tarefasPortalDemo($empresa, $turmasOperadas, $usuarios);
    }

    /** Etapa da turma pelo nome da posicao ("7º Ano A" -> Fundamental II). */
    private function etapaIdPorPosicao(Empresa $empresa, string $nomeTurma): ?int
    {
        $posicao = trim((string) preg_replace('/\s+[A-Z]$/', '', $nomeTurma));

        foreach (self::TRILHAS as $key => $trilha) {
            if (in_array($posicao, $trilha['posicoes'], true)) {
                return $this->etapaId($empresa, $key);
            }
        }

        return Etapa::query()
            ->where('empresa_id', $empresa->id)
            ->orderBy('ordem')
            ->value('id');
    }

    /**
     * Completa a turma do trajeto demo com colegas de classe ate o
     * minimo: as coortes ja trazem 20-30 alunos, mas bases populadas
     * por versao antiga do seeder podem ter a turma quase vazia.
     * Idempotente — so cria o que falta para bater o minimo.
     */
    private function garantirColegas(Empresa $empresa, Turma $turma, int $minimo = 20): void
    {
        $total = Matricula::query()->where('turma_id', $turma->id)->count();
        if ($total >= $minimo) {
            return;
        }

        $turma->loadMissing(['escola', 'anoLetivo']);
        $escola = $turma->escola;
        if (! $escola) {
            return;
        }

        $ano = (int) ($turma->anoLetivo->ano ?? self::ANO_ATUAL);
        $status = $ano === self::ANO_ATUAL ? 'ativa' : 'concluida';
        $chamada = (int) DB::table('matriculas')->where('turma_id', $turma->id)->max('numero_chamada');

        // Sequencia de RA continua apos o maior sufixo ja usado na escola.
        $cacheKey = $empresa->id.'|'.$turma->escola_id;
        $this->seqAlunos[$cacheKey] ??= (int) Aluno::query()
            ->where('empresa_id', $empresa->id)
            ->where('registro_academico', 'like', 'RA-'.$turma->escola_id.'-%')
            ->max(DB::raw("CAST(SUBSTRING_INDEX(registro_academico, '-', -1) AS UNSIGNED)"));

        $rows = [];
        $agora = now();
        for ($i = $total; $i < $minimo; $i++) {
            [$aluno] = $this->criarAlunoComResponsavel(
                $empresa, $escola, ++$this->seqAlunos[$cacheKey], $ano
            );
            $rows[] = [
                'empresa_id' => $empresa->id,
                'escola_id' => $turma->escola_id,
                'aluno_id' => $aluno->id,
                'turma_id' => $turma->id,
                'ano_letivo_id' => $turma->ano_letivo_id,
                'status' => $status,
                'numero_chamada' => ++$chamada,
                'data_matricula' => $ano.'-02-05',
                'data_saida' => $status === 'concluida' ? $ano.'-12-10' : null,
                'created_at' => $agora,
                'updated_at' => $agora,
            ];
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('matriculas')->insertOrIgnore($chunk);
        }
    }

    /**
     * Atividades, trabalhos e provas (tarefas) das turmas do trajeto
     * demo + entregas de todos os matriculados — o portal do aluno e
     * do responsavel passa a listar tarefas pendentes e avaliadas.
     * Tambem cobre tarefas criadas antes dos alunos demo existirem
     * (backfill por insertOrIgnore).
     */
    private function tarefasPortalDemo(Empresa $empresa, array $turmasOperadas, array $usuarios): void
    {
        $autorId = $usuarios['prof1']->id ?? null;
        $agora = now();
        $descricoes = [
            'atividade' => 'Resolver os exercícios indicados em aula e enviar pelo portal.',
            'trabalho' => 'Produzir o trabalho em grupo conforme o roteiro entregue.',
            'prova' => 'Avaliação do conteúdo do período — consultar data na agenda.',
        ];

        foreach ($turmasOperadas as $turma) {
            $turma->loadMissing(['anoLetivo', 'disciplinas', 'matriculas']);
            $ano = (int) ($turma->anoLetivo->ano ?? self::ANO_ATUAL);
            $disciplinas = $turma->disciplinas->values();

            // Ano atual: datas em volta de hoje (pendente e vencida).
            // Anos anteriores: datas dentro do proprio ano letivo.
            $defs = $ano === self::ANO_ATUAL
                ? [
                    ['atividade', 'Atividade de fixação', 'texto', $agora->copy()->addDays(7)],
                    ['atividade', 'Atividade de revisão', 'leitura', $agora->copy()->subDays(6)],
                    ['trabalho', 'Trabalho em grupo', 'foto', $agora->copy()->addDays(14)],
                    ['prova', 'Prova bimestral', 'nenhuma', $agora->copy()->addDays(20)],
                ]
                : [
                    ['atividade', 'Atividade de fixação', 'texto', \Carbon\Carbon::create($ano, 5, 20)],
                    ['trabalho', 'Trabalho em grupo', 'foto', \Carbon\Carbon::create($ano, 8, 15)],
                    ['prova', 'Prova bimestral', 'nenhuma', \Carbon\Carbon::create($ano, 10, 20)],
                ];

            foreach ($defs as $idx => [$tipo, $titulo, $tipoEntrega, $dataEntrega]) {
                Tarefa::firstOrCreate(
                    ['empresa_id' => $empresa->id, 'turma_id' => $turma->id, 'titulo' => $titulo],
                    [
                        'escola_id' => $turma->escola_id,
                        'disciplina_id' => $disciplinas->isNotEmpty()
                            ? $disciplinas[$idx % $disciplinas->count()]->id
                            : null,
                        'user_id' => $autorId,
                        'tipo' => $tipo,
                        'descricao' => $descricoes[$tipo],
                        'data_entrega' => $dataEntrega->toDateString(),
                        'nota_maxima' => 10,
                        'tipo_entrega' => $tipoEntrega,
                        'ativo' => 'S',
                    ]
                );
            }

            // Entrega de cada matriculado em TODAS as tarefas da turma.
            $matriculas = $turma->matriculas->whereIn('status', ['ativa', 'concluida']);
            $tarefas = Tarefa::query()->where('turma_id', $turma->id)->get();
            $jaEntregues = EntregaTarefa::query()
                ->whereIn('tarefa_id', $tarefas->pluck('id'))
                ->get(['tarefa_id', 'matricula_id'])
                ->keyBy(fn ($e) => $e->tarefa_id.'|'.$e->matricula_id);

            $rows = [];
            foreach ($tarefas as $tarefa) {
                $vencida = $tarefa->data_entrega?->isPast() ?? false;
                foreach ($matriculas as $matricula) {
                    if (isset($jaEntregues[$tarefa->id.'|'.$matricula->id])) {
                        continue;
                    }
                    $status = $vencida
                        ? fake()->randomElement(['entregue', 'entregue', 'avaliada', 'avaliada', 'pendente'])
                        : 'pendente';
                    $rows[] = [
                        'empresa_id' => $empresa->id,
                        'escola_id' => $turma->escola_id,
                        'tarefa_id' => $tarefa->id,
                        'matricula_id' => $matricula->id,
                        'status' => $status,
                        'nota' => $status === 'avaliada'
                            ? fake()->randomFloat(1, 5, $tarefa->nota_maxima ?? 10)
                            : null,
                        'data_entrega' => in_array($status, ['entregue', 'avaliada'])
                            ? $tarefa->data_entrega->copy()->subDays(fake()->numberBetween(0, 3))->toDateString()
                            : null,
                        'observacoes' => $status === 'pendente' && $vencida ? 'Entrega em atraso' : null,
                        'created_at' => $agora,
                        'updated_at' => $agora,
                    ];
                }
            }
            foreach (array_chunk($rows, 400) as $chunk) {
                DB::table('entregas_tarefa')->insertOrIgnore($chunk);
            }
        }
    }

    /**
     * Operacao retroativa de UMA turma por onde passou um aluno
     * demo: garante atribuicao titular e um diario + prova e
     * trabalho por periodo letivo (todos nos anos encerrados; no
     * ano atual, so os periodos ja encerrados e apenas quando a
     * turma ficou sem diario/avaliacao); depois preenche
     * frequencias/notas de todos os matriculados. O insertOrIgnore
     * preserva registros existentes, entao e seguro reexecutar.
     */
    private function operacaoTurmaHistorica(Empresa $empresa, Turma $turma, $professores, int $fallbackUserId): void
    {
        $turma->loadMissing(['anoLetivo.periodos', 'disciplinas']);

        $periodos = $turma->anoLetivo?->periodos?->sortBy('ordem')->values() ?? collect();
        $matriculas = Matricula::query()->where('turma_id', $turma->id)->get();

        if ($matriculas->isEmpty() || $turma->disciplinas->isEmpty()) {
            return;
        }

        $retroativa = (int) ($turma->anoLetivo->ano ?? 0) !== self::ANO_ATUAL;
        $agora = now();
        $conteudos = [
            'Revisão de conteúdo', 'Exercícios práticos', 'Leitura e interpretação',
            'Apresentação de projeto', 'Dinâmica em grupo', 'Correção de atividade',
        ];

        // Ano atual: a operacao regular (operacaoEscola) normalmente
        // ja criou diarios/avaliacoes; so gera o que faltar quando a
        // turma ficou sem (ex.: base populada por versao antiga do
        // seeder) — limitado aos periodos ja encerrados.
        $temDiarios = Diario::query()->where('turma_id', $turma->id)->exists();
        $temAvaliacoes = Avaliacao::query()->where('turma_id', $turma->id)->exists();
        $periodosOp = $retroativa
            ? $periodos
            : $periodos->filter(fn ($p) => \Carbon\Carbon::parse($p->data_fim)->isPast())->values();

        foreach ($turma->disciplinas as $i => $disciplina) {
            $prof = $professores->isNotEmpty() ? $professores[$i % $professores->count()] : null;

            Atribuicao::firstOrCreate(
                ['empresa_id' => $empresa->id, 'turma_id' => $turma->id, 'disciplina_id' => $disciplina->id],
                ['user_id' => $prof?->id, 'papel' => 'titular', 'ativo' => 'S']
            );

            if (! $retroativa && $temDiarios && $temAvaliacoes) {
                continue;
            }

            foreach ($periodosOp as $periodo) {
                $dataAula = \Carbon\Carbon::parse($periodo->data_inicio)->addDays(15);
                $fim = \Carbon\Carbon::parse($periodo->data_fim);
                if ($dataAula->gt($fim)) {
                    $dataAula = $fim->copy();
                }

                if ($retroativa || ! $temDiarios) {
                    Diario::firstOrCreate(
                        [
                            'empresa_id' => $empresa->id,
                            'turma_id' => $turma->id,
                            'disciplina_id' => $disciplina->id,
                            'data' => $dataAula->toDateString(),
                        ],
                        [
                            'user_id' => $prof?->id ?? $fallbackUserId,
                            'conteudo' => fake()->randomElement($conteudos),
                        ]
                    );
                }

                if ($retroativa || ! $temAvaliacoes) {
                    foreach (['prova' => 'Prova', 'trabalho' => 'Trabalho'] as $tipo => $rotulo) {
                        Avaliacao::firstOrCreate(
                            [
                                'empresa_id' => $empresa->id,
                                'turma_id' => $turma->id,
                                'disciplina_id' => $disciplina->id,
                                'nome' => $rotulo.' '.$periodo->nome,
                            ],
                            [
                                'user_id' => $prof?->id ?? $fallbackUserId,
                                'tipo' => $tipo,
                                'periodo' => $periodo->nome,
                                'periodo_letivo_id' => $periodo->id,
                                'data' => $fim->copy()->subDays(7)->toDateString(),
                                'nota_maxima' => 10,
                            ]
                        );
                    }
                }
            }
        }

        $diarioIds = Diario::query()->where('turma_id', $turma->id)->pluck('id');
        $avaliacaoIds = Avaliacao::query()->where('turma_id', $turma->id)->pluck('id');

        $freqRows = [];
        foreach ($diarioIds as $diarioId) {
            foreach ($matriculas as $matricula) {
                $status = fake()->randomElement(
                    ['presente', 'presente', 'presente', 'presente', 'presente', 'falta', 'justificada']
                );
                $freqRows[] = [
                    'empresa_id' => $empresa->id,
                    'diario_id' => $diarioId,
                    'matricula_id' => $matricula->id,
                    'status' => $status,
                    'justificativa' => $status === 'justificada' ? 'Atestado médico' : null,
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ];
            }
        }
        foreach (array_chunk($freqRows, 400) as $chunk) {
            DB::table('frequencias')->insertOrIgnore($chunk);
        }

        $notaRows = [];
        foreach ($avaliacaoIds as $avaliacaoId) {
            foreach ($matriculas as $matricula) {
                $notaRows[] = [
                    'empresa_id' => $empresa->id,
                    'avaliacao_id' => $avaliacaoId,
                    'matricula_id' => $matricula->id,
                    'nota' => fake()->boolean(75)
                        ? fake()->randomFloat(1, 5, 10)
                        : fake()->randomFloat(1, 0, 4.9),
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ];
            }
        }
        foreach (array_chunk($notaRows, 400) as $chunk) {
            DB::table('notas')->insertOrIgnore($chunk);
        }
    }

    /**
     * Vincula as contas de portal demo: responsavel@ fica sendo
     * o pai dos dois irmaos demo (RA-DEMO-01/02) e aluno@ e o
     * irmao mais velho. Deterministico — limpa vinculos antigos
     * do mesmo usuario para o portal mostrar so essa familia.
     */
    private function vincularPortalContas(Empresa $empresa, array $usuarios): void
    {
        $responsavel = Responsavel::query()
            ->where('empresa_id', $empresa->id)
            ->whereHas('pessoa', fn ($q) => $q->where('cpf', '900.000.000-01'))
            ->first();

        if ($responsavel) {
            Responsavel::query()
                ->where('empresa_id', $empresa->id)
                ->where('user_id', $usuarios['responsavel']->id)
                ->where('id', '!=', $responsavel->id)
                ->update(['user_id' => null]);

            $responsavel->update(['user_id' => $usuarios['responsavel']->id]);
        }

        $aluno = Aluno::query()
            ->where('empresa_id', $empresa->id)
            ->where('registro_academico', 'RA-DEMO-01')
            ->first();

        if ($aluno) {
            Aluno::query()
                ->where('empresa_id', $empresa->id)
                ->where('user_id', $usuarios['aluno']->id)
                ->where('id', '!=', $aluno->id)
                ->update(['user_id' => null]);

            $aluno->update(['user_id' => $usuarios['aluno']->id]);
        }
    }

    /** Usuarios de acesso para testar os perfis. */
    private function usuarios(Empresa $empresa): array
    {
        $criar = fn (string $email, string $nome, string $perfil) => $this->criarUsuarioPerfil($empresa, $email, $nome, $perfil);

        return [
            'prof1' => $criar('prof1@escolademo.test', 'Professora Ana Souza', 'professor'),
            'prof2' => $criar('prof2@escolademo.test', 'Professor Carlos Lima', 'professor'),
            'secretaria' => $criar('secretaria@escolademo.test', 'Secretaria Beatriz', 'secretario'),
            'coordenador' => $criar('coordenador@escolademo.test', 'Coordenadora Paula Reis', 'coordenador_pedagogico'),
            'responsavel' => $criar('responsavel@escolademo.test', 'Responsável Demo', 'responsavel_legal'),
            'aluno' => $criar('aluno@escolademo.test', 'Aluno Demo Portal', 'aluno'),
            'financeiro' => $criar('financeiro@escolademo.test', 'Financeiro Demo', 'financeiro'),
            'bibliotecario' => $criar('bibliotecario@escolademo.test', 'Bibliotecário Demo', 'bibliotecario'),
        ];
    }

    /** Cria (ou reaproveita) um usuario com o perfil informado. */
    private function criarUsuarioPerfil(Empresa $empresa, string $email, string $nome, string $perfil): User
    {
        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $nome,
                'nome' => $nome,
                'password' => Hash::make(self::SENHA),
                'empresa_id' => $empresa->id,
                'ativo' => true,
            ]
        );

        $roleId = DB::table('roles')
            ->where('empresa_id', $empresa->id)
            ->where('name', $perfil)
            ->where('guard_name', 'web')
            ->value('id');

        DB::table('users')->where('id', $user->id)->update([
            'role_id' => $roleId,
            'email_verified_at' => now(),
        ]);

        return $user->fresh();
    }

    /**
     * Quadro de professores da escola: 2 logins demo na escola
     * sede + 22 docentes extras por unidade (3 por disciplina
     * garante carga semanal realista sem conflito de horario).
     *
     * @return array<int, User>
     */
    private function professoresPool(Empresa $empresa, Escola $escola, array $usuarios, bool $incluirLogins): array
    {
        $pool = $incluirLogins
            ? array_values(array_filter([$usuarios['prof1'] ?? null, $usuarios['prof2'] ?? null]))
            : [];

        for ($i = 1; $i <= 22; $i++) {
            $pool[] = $this->criarUsuarioPerfil(
                $empresa,
                "prof.{$escola->slug}.{$i}@escolademo.test",
                'Prof. '.fake()->firstName().' '.fake()->lastName(),
                'professor'
            );
        }

        return $pool;
    }

    /**
     * Atribui professores as disciplinas das turmas do ano atual
     * de forma equilibrada: cada disciplina tem 3 docentes e a
     * turma vai para o menos carregado naquele turno — evita o
     * mesmo professor em duas salas no mesmo horario quando a
     * grade semanal e montada. Sincroniza atribuicoes e o
     * responsavel pelos diarios/avaliacoes ja existentes.
     */
    private function sincronizarAtribuicoes(Empresa $empresa, Escola $escola, array $usuarios, bool $incluirLogins): void
    {
        $anoAtual = \App\Models\AnoLetivo::query()
            ->where('empresa_id', $empresa->id)
            ->where('escola_id', $escola->id)
            ->where('ano', self::ANO_ATUAL)
            ->first();
        if (! $anoAtual) {
            return;
        }

        $pool = $this->professoresPool($empresa, $escola, $usuarios, $incluirLogins);
        $disciplinas = Disciplina::query()->where('empresa_id', $empresa->id)->orderBy('id')->get();
        if (count($pool) < 3 || $disciplinas->isEmpty()) {
            return;
        }

        // Cada disciplina tem 3 docentes do pool; a turma vai ao
        // menos carregado no seu turno (estimativa pela carga).
        $profsDaDisciplina = $disciplinas->mapWithKeys(fn ($d, $i) => [$d->id => [
            $pool[(3 * $i) % count($pool)],
            $pool[(3 * $i + 1) % count($pool)],
            $pool[(3 * $i + 2) % count($pool)],
        ]]);

        $turmas = Turma::query()
            ->where('empresa_id', $empresa->id)
            ->where('escola_id', $escola->id)
            ->where('ano_letivo_id', $anoAtual->id)
            ->with('disciplinas')
            ->orderBy('id')
            ->get();

        $carga = [];
        $escolha = [];
        foreach ($turmas as $turma) {
            foreach ($turma->disciplinas as $disc) {
                $candidatos = $profsDaDisciplina->get($disc->id) ?? $pool;
                $escolhido = null;
                $menor = PHP_INT_MAX;
                foreach ($candidatos as $u) {
                    $atual = $carga[$u->id][$turma->turno] ?? 0;
                    if ($atual < $menor) {
                        $menor = $atual;
                        $escolhido = $u;
                    }
                }
                $carga[$escolhido->id][$turma->turno] = $menor + min(4, max(1, (int) ($disc->pivot->carga_horaria_semanal ?? 3)));
                $escolha[$turma->id.'|'.$disc->id] = $escolhido->id;
            }
        }

        $atribuicoes = Atribuicao::query()
            ->where('empresa_id', $empresa->id)
            ->whereIn('turma_id', $turmas->pluck('id'))
            ->get()
            ->keyBy(fn ($a) => $a->turma_id.'|'.$a->disciplina_id);

        foreach ($escolha as $chave => $userId) {
            [$turmaId, $disciplinaId] = explode('|', $chave);
            $atribuicao = $atribuicoes->get($chave);

            if (! $atribuicao) {
                Atribuicao::create([
                    'empresa_id' => $empresa->id,
                    'turma_id' => $turmaId,
                    'disciplina_id' => $disciplinaId,
                    'user_id' => $userId,
                    'papel' => 'titular',
                    'ativo' => 'S',
                ]);
            } elseif ($atribuicao->user_id != $userId) {
                $atribuicao->user_id = $userId;
                $atribuicao->save();
            }

            // Diarios e avaliacoes passam a pertencer ao titular,
            // mantendo a visao "so o que ele leciona" consistente.
            Diario::query()
                ->where('turma_id', $turmaId)->where('disciplina_id', $disciplinaId)
                ->update(['user_id' => $userId]);
            Avaliacao::query()
                ->where('turma_id', $turmaId)->where('disciplina_id', $disciplinaId)
                ->update(['user_id' => $userId]);
        }
    }

    /**
     * Avisos de comunicacao por unidade: gerais + um por turma.
     * Idempotente: firstOrCreate por (empresa, escola, titulo).
     */
    private function comunicacao(Empresa $empresa): void
    {
        $escolas = Escola::query()->where('empresa_id', $empresa->id)->get();
        if ($escolas->isEmpty()) {
            return;
        }

        $genericos = [
            ['titulo' => 'Reunião de pais e mestres', 'tipo' => 'evento',
                'mensagem' => 'A reunião de pais e mestres acontecerá no dia '.now()->addDays(10)->format('d/m/Y').' às 19h, no auditório da escola. A presença de todos os responsáveis é muito importante.'],
            ['titulo' => 'Calendário de avaliações', 'tipo' => 'info',
                'mensagem' => 'O calendário de avaliações foi publicado no portal. Fiquem atentos aos horários de cada disciplina e tragam os materiais solicitados.'],
            ['titulo' => 'Atualize os dados cadastrais', 'tipo' => 'urgente',
                'mensagem' => 'Responsáveis, verifiquem se seus dados de contato e dos alunos estão atualizados na secretaria. Contato desatualizado dificulta a comunicação em emergências.'],
        ];

        foreach ($escolas as $escola) {
            foreach ($genericos as $g) {
                Aviso::firstOrCreate(
                    ['empresa_id' => $empresa->id, 'escola_id' => $escola->id, 'titulo' => $g['titulo']],
                    $g + [
                        'turma_id' => null,
                        'data_publicacao' => now()->subDays(random_int(1, 5))->toDateString(),
                        'ativo' => 'S',
                    ]
                );
            }

            $turma = Turma::query()->where('escola_id', $escola->id)
                ->whereHas('anoLetivo', fn ($q) => $q->where('ano', self::ANO_ATUAL))
                ->first();
            if ($turma) {
                Aviso::firstOrCreate(
                    ['empresa_id' => $empresa->id, 'escola_id' => $escola->id, 'titulo' => 'Passeio educativo da turma '.$turma->nome],
                    [
                        'turma_id' => $turma->id,
                        'mensagem' => "A turma {$turma->nome} participará de um passeio educativo. O termo de autorização deve ser entregue na secretaria até ".now()->addDays(5)->format('d/m/Y').'.',
                        'tipo' => 'evento',
                        'data_publicacao' => now()->subDay()->toDateString(),
                        'ativo' => 'S',
                    ]
                );
            }

            // Mural interno: avisos para a equipe (nao vao ao portal)
            $internos = [
                ['titulo' => 'Reunião pedagógica interna', 'tipo' => 'info',
                    'mensagem' => 'Reunião pedagógica na sala dos professores em '.now()->addDays(4)->format('d/m/Y').' às 14h. Trazer planejamentos do bimestre.'],
                ['titulo' => 'Reciclagem em avaliação diagnóstica', 'tipo' => 'evento',
                    'mensagem' => 'Oficina de formação em correção de avaliações diagnósticas. Inscrições com a coordenação pedagógica.'],
            ];
            foreach ($internos as $avisoInterno) {
                Aviso::firstOrCreate(
                    ['empresa_id' => $empresa->id, 'escola_id' => $escola->id, 'titulo' => $avisoInterno['titulo']],
                    $avisoInterno + [
                        'turma_id' => null,
                        'destino' => 'staff',
                        'data_publicacao' => now()->subDays(random_int(1, 4))->toDateString(),
                        'ativo' => 'S',
                    ]
                );
            }
        }
    }

    /** Acervo e circulacao de emprestimos da biblioteca (Unidade Central). */
    private function biblioteca(Empresa $empresa): void
    {
        $escola = Escola::query()->where('empresa_id', $empresa->id)
            ->where('slug', 'unidade-central')->first()
            ?? Escola::query()->where('empresa_id', $empresa->id)->first();
        if (! $escola) {
            return;
        }

        $catalogo = [
            ['titulo' => 'Dom Casmurro', 'autor' => 'Machado de Assis', 'categoria' => 'literatura', 'exemplares' => 3],
            ['titulo' => 'O Pequeno Príncipe', 'autor' => 'Antoine de Saint-Exupéry', 'categoria' => 'infantil', 'exemplares' => 5],
            ['titulo' => 'Memórias Póstumas de Brás Cubas', 'autor' => 'Machado de Assis', 'categoria' => 'literatura', 'exemplares' => 2],
            ['titulo' => 'A Revolução dos Bichos', 'autor' => 'George Orwell', 'categoria' => 'juvenil', 'exemplares' => 4],
            ['titulo' => 'O Alquimista', 'autor' => 'Paulo Coelho', 'categoria' => 'literatura', 'exemplares' => 3],
            ['titulo' => 'Cem Anos de Solidão', 'autor' => 'Gabriel García Márquez', 'categoria' => 'literatura', 'exemplares' => 2],
            ['titulo' => 'Matemática para o Ensino Fundamental', 'autor' => 'Equipe Declass', 'categoria' => 'didatico', 'exemplares' => 10],
            ['titulo' => 'Gramática Reflexiva', 'autor' => 'Celso Cunha & Lindley Cintra', 'categoria' => 'didatico', 'exemplares' => 8],
            ['titulo' => 'O Problema das Pessoas', 'autor' => 'Millor Fernandes', 'categoria' => 'literatura', 'exemplares' => 2],
            ['titulo' => 'História Geral', 'autor' => 'Boris Fausto', 'categoria' => 'referencia', 'exemplares' => 4],
            ['titulo' => 'Atlas Geográfico Escolar', 'autor' => 'IBGE', 'categoria' => 'referencia', 'exemplares' => 6],
            ['titulo' => 'Diário de um Banana', 'autor' => 'Jeff Kinney', 'categoria' => 'juvenil', 'exemplares' => 5],
        ];

        $livros = [];
        foreach ($catalogo as $dados) {
            $livros[] = \App\Models\Livro::firstOrCreate(
                ['empresa_id' => $empresa->id, 'escola_id' => $escola->id, 'titulo' => $dados['titulo']],
                $dados + ['ativo' => 'S']
            );
        }

        $alunos = Aluno::query()->where('empresa_id', $empresa->id)
            ->where('escola_id', $escola->id)->orderBy('id')->limit(8)->get();
        if ($alunos->isEmpty() || $livros === []) {
            return;
        }

        if (! \App\Models\EmprestimoLivro::query()->where('empresa_id', $empresa->id)->exists()) {
            foreach (range(0, 9) as $i) {
                $aluno = $alunos[$i % $alunos->count()];
                $livro = $livros[$i % count($livros)];

                $dados = [
                    'empresa_id' => $empresa->id,
                    'livro_id' => $livro->id,
                    'aluno_id' => $aluno->id,
                    'data_emprestimo' => now()->subDays(20)->toDateString(),
                    'data_devolucao_prevista' => now()->subDays(5)->toDateString(),
                    'status' => 'ativo',
                ];

                if ($i % 3 === 0) {
                    $dados['data_devolucao'] = now()->subDays(6)->toDateString();
                    $dados['status'] = 'devolvido';
                } elseif ($i % 3 === 1) {
                    $dados['observacoes'] = 'Aluno avisado para regularizar.';
                } else {
                    $dados['data_emprestimo'] = now()->subDays(2)->toDateString();
                    $dados['data_devolucao_prevista'] = now()->addDays(13)->toDateString();
                }

                \App\Models\EmprestimoLivro::create($dados);
            }
        }

        $this->emprestimosPortalDemo($empresa, $escola, $livros);
    }

    /**
     * Historico de emprestimos dos alunos demo do portal
     * (RA-DEMO-01/02). Cobre os cenarios exibidos em
     * /portal/emprestimos e na gestao de emprestimos:
     * devolvidos em dia / no limite / com atraso ao longo dos
     * anos, um antigo nunca devolvido (atraso > 1 ano), um
     * atrasado recente, um no prazo vencendo em breve e um
     * recem-emprestado. Idempotente: o marcador e o emprestimo
     * de 2022 do RA-DEMO-01.
     */
    private function emprestimosPortalDemo(Empresa $empresa, Escola $escola, array $livros): void
    {
        $porTitulo = collect($livros)->keyBy('titulo');

        $alunosDemo = Aluno::query()
            ->where('empresa_id', $empresa->id)
            ->whereIn('registro_academico', ['RA-DEMO-01', 'RA-DEMO-02'])
            ->get()
            ->keyBy('registro_academico');

        $aluno = $alunosDemo->get('RA-DEMO-01');
        if (! $aluno) {
            return;
        }

        $jaSemeado = \App\Models\EmprestimoLivro::query()
            ->where('aluno_id', $aluno->id)
            ->whereYear('data_emprestimo', 2022)
            ->exists();
        if ($jaSemeado) {
            return;
        }

        // [livro, emprestimo, prevista, devolucao|null, status, observacao|null]
        $historicoAluno = [
            // Devolvidos ao longo da trajetoria 2022-2025.
            ['O Pequeno Príncipe', '2022-03-10', '2022-03-24', '2022-03-21', 'devolvido', null],
            ['Diário de um Banana', '2022-05-05', '2022-05-19', '2022-06-03', 'devolvido', 'Devolvido com atraso; família orientada.'],
            ['A Revolução dos Bichos', '2023-04-12', '2023-04-26', '2023-04-26', 'devolvido', null],
            ['Dom Casmurro', '2023-08-18', '2023-09-01', '2023-09-12', 'devolvido', null],
            ['O Alquimista', '2024-03-14', '2024-03-28', '2024-03-25', 'devolvido', null],
            ['História Geral', '2025-05-09', '2025-05-23', '2025-05-30', 'devolvido', null],
            ['Gramática Reflexiva', '2025-10-02', '2025-10-16', '2025-10-16', 'devolvido', null],
            // Nunca devolvido: ativo ha mais de 2 anos (extravio).
            ['Memórias Póstumas de Brás Cubas', '2024-09-10', '2024-09-24', null, 'ativo', 'Aluno relatou extravio do exemplar; caso em aberto.'],
            // Atrasado recente (~3 semanas).
            ['Atlas Geográfico Escolar', now()->subDays(35)->toDateString(), now()->subDays(21)->toDateString(), null, 'ativo', 'Família avisada do atraso.'],
            // No prazo, vencendo em breve.
            ['Cem Anos de Solidão', now()->subDays(10)->toDateString(), now()->addDays(4)->toDateString(), null, 'ativo', null],
            // Recem-emprestado (retirado hoje).
            ['Matemática para o Ensino Fundamental', now()->toDateString(), now()->addDays(15)->toDateString(), null, 'ativo', null],
        ];

        $historicoIrma = [
            ['O Pequeno Príncipe', '2025-04-10', '2025-04-24', '2025-04-22', 'devolvido', null],
            ['Diário de um Banana', now()->subDays(3)->toDateString(), now()->addDays(11)->toDateString(), null, 'ativo', null],
        ];

        foreach (['RA-DEMO-01' => $historicoAluno, 'RA-DEMO-02' => $historicoIrma] as $ra => $emprestimos) {
            $dono = $alunosDemo->get($ra);
            if (! $dono) {
                continue;
            }

            foreach ($emprestimos as [$titulo, $retirada, $prevista, $devolucao, $status, $observacao]) {
                $livro = $porTitulo->get($titulo);
                if (! $livro) {
                    continue;
                }

                \App\Models\EmprestimoLivro::create([
                    'empresa_id' => $empresa->id,
                    'escola_id' => $escola->id,
                    'livro_id' => $livro->id,
                    'aluno_id' => $dono->id,
                    'data_emprestimo' => $retirada,
                    'data_devolucao_prevista' => $prevista,
                    'data_devolucao' => $devolucao,
                    'status' => $status,
                    'observacoes' => $observacao,
                ]);
            }
        }
    }

    /**
     * Planos de mensalidade + cobrancas das competencias recentes.
     * Idempotente: compara pares (matricula, competencia) ja
     * existentes antes do insert em lote.
     */
    private function financeiro(Empresa $empresa): void
    {
        $integral = \App\Models\PlanoMensalidade::firstOrCreate(
            ['empresa_id' => $empresa->id, 'nome' => 'Mensalidade Integral'],
            ['valor' => 850.00, 'descricao' => 'Turno integral, materiais inclusos', 'ativo' => 'S']
        );
        $parcial = \App\Models\PlanoMensalidade::firstOrCreate(
            ['empresa_id' => $empresa->id, 'nome' => 'Mensalidade Parcial'],
            ['valor' => 550.00, 'descricao' => 'Meio periodo', 'ativo' => 'S']
        );

        // Apenas matriculas ativas (ano atual) recebem plano/cobranca.
        $matriculas = Matricula::query()
            ->where('empresa_id', $empresa->id)
            ->where('status', 'ativa')
            ->get();

        $agora = now();
        foreach ($matriculas as $i => $matricula) {
            if (! $matricula->plano_mensalidade_id) {
                $matricula->update(['plano_mensalidade_id' => ($i % 2 === 0 ? $integral : $parcial)->id]);
                $matricula->load('planoMensalidade');
            }
        }

        $competencias = [
            now()->subMonth()->format('Y-m') => now()->subMonth()->startOfMonth()->addDays(9)->toDateString(),
            now()->format('Y-m') => now()->addDays(5)->toDateString(),
        ];

        $existentes = DB::table('mensalidades')
            ->where('empresa_id', $empresa->id)
            ->get(['matricula_id', 'competencia'])
            ->mapWithKeys(fn ($m) => ["$m->matricula_id|$m->competencia" => true])
            ->all();

        $ehMesAnterior = now()->subMonth()->format('Y-m');
        $rows = [];

        foreach ($matriculas as $i => $matricula) {
            $plano = $matricula->planoMensalidade;
            if (! $plano) {
                continue;
            }

            foreach ($competencias as $competencia => $vencimento) {
                if (isset($existentes["$matricula->id|$competencia"])) {
                    continue;
                }

                $paga = $competencia === $ehMesAnterior && $i % 2 === 0;

                $rows[] = [
                    'empresa_id' => $empresa->id,
                    'matricula_id' => $matricula->id,
                    'plano_mensalidade_id' => $plano->id,
                    'competencia' => $competencia,
                    'valor' => $plano->valor,
                    'vencimento' => $vencimento,
                    'status' => $paga ? 'paga' : 'pendente',
                    'data_pagamento' => $paga ? \Illuminate\Support\Carbon::parse($vencimento)->addDays(2)->toDateString() : null,
                    'forma_pagamento' => $paga ? fake()->randomElement(['pix', 'boleto', 'cartao_credito']) : null,
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ];
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('mensalidades')->insert($chunk);
        }

        $this->contasReceber($empresa);
    }

    /**
     * Contas a receber (receitas nao-mensalidade): taxas, material,
     * transporte, cantina, eventos etc. Mistura de recebidas,
     * previstas e algumas canceladas, vinculadas a alunos e escolas.
     * Idempotente — sai cedo se a empresa ja tem registros.
     */
    private function contasReceber(Empresa $empresa): void
    {
        if (\App\Models\ContaReceber::query()->where('empresa_id', $empresa->id)->exists()) {
            return;
        }

        $escolas = Escola::query()->where('empresa_id', $empresa->id)->get();
        $alunos = Aluno::query()->where('empresa_id', $empresa->id)
            ->inRandomOrder()->limit(500)->pluck('id');
        $financeiroId = User::query()->where('empresa_id', $empresa->id)
            ->where('email', 'financeiro@escolademo.test')->value('id');

        if ($escolas->isEmpty() || $alunos->isEmpty()) {
            return;
        }

        // categoria => [descricoes, faixa de valor]
        $catalogo = [
            'taxas' => [['Taxa de material didático', 'Taxa de laboratório', 'Taxa de avaliação', 'Taxa de reserva de quadra'], [40, 180]],
            'material' => [['Material didático — kit', 'Uniforme completo', 'Livro paradidático'], [120, 380]],
            'transporte' => [['Transporte escolar — mensal', 'Transporte — excursão'], [90, 220]],
            'alimentacao' => [['Cantina — recarga', 'Almoço escolar'], [15, 120]],
            'eventos' => [['Formatura — taxa', 'Festa junina — barraca', 'Excursão pedagógica'], [30, 250]],
            'servicos' => [['Estacionamento — mensal', 'Aluguel de quadra'], [80, 400]],
            'doacoes' => [['Contribuição voluntária', 'Doação APAM'], [20, 200]],
            'outros' => [['Taxa de segunda via', 'Multa de atraso', 'Taxa de certificado'], [10, 90]],
        ];

        $formas = ['pix', 'pix', 'pix', 'boleto', 'cartao_credito', 'transferencia', 'dinheiro'];
        $agora = now();
        $rows = [];

        // ~40 contas por escola, vencimentos de -2 a +2 meses
        foreach ($escolas as $escola) {
            for ($i = 0; $i < 40; $i++) {
                $categoria = fake()->randomElement(array_keys($catalogo));
                [$descricoes, [$vmin, $vmax]] = $catalogo[$categoria];
                $descricao = fake()->randomElement($descricoes);

                // ~55% recebida, ~38% prevista (inclui atrasadas), ~7% cancelada
                $sorteio = fake()->randomFloat(2, 0, 1);
                $status = $sorteio < 0.55 ? 'recebida' : ($sorteio < 0.93 ? 'prevista' : 'cancelada');

                // data conforme o status: recebida sempre no passado,
                // prevista cobre atrasadas e futuras
                if ($status === 'recebida') {
                    $dataVenc = fake()->dateTimeBetween('-3 months', '-6 days')->format('Y-m-d');
                    $recebidaEm = \Illuminate\Support\Carbon::parse($dataVenc)
                        ->addDays(fake()->numberBetween(0, 5))->toDateString();
                } else {
                    $dataVenc = fake()->dateTimeBetween('-10 days', '+2 months')->format('Y-m-d');
                    $recebidaEm = null;
                }

                $rows[] = [
                    'empresa_id' => $empresa->id,
                    'escola_id' => $escola->id,
                    'aluno_id' => fake()->boolean(65) ? $alunos->random() : null,
                    'descricao' => $descricao,
                    'categoria' => $categoria,
                    'valor' => fake()->randomFloat(2, $vmin, $vmax),
                    'data_vencimento' => $dataVenc,
                    'data_recebimento' => $recebidaEm,
                    'status' => $status,
                    'forma_recebimento' => $status === 'recebida' ? fake()->randomElement($formas) : null,
                    'observacoes' => fake()->boolean(25)
                        ? fake()->randomElement(['Pago no caixa', 'PIX identificado', 'Aguardando responsável', 'Negociado em 2x', 'Isento parcialmente'])
                        : null,
                    'usuinc' => $financeiroId,
                    'datainc' => $agora,
                    'usuatu' => $financeiroId,
                    'datatu' => $agora,
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ];
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('contas_receber')->insert($chunk);
        }
    }

    /**
     * Transporte escolar por unidade: frota, rotas com paradas
     * e ~12% dos alunos ativos vinculados como passageiros.
     * Idempotente — firstOrCreate + guarda por escola.
     */
    private function transporte(Empresa $empresa, array $escolas): void
    {
        foreach ($escolas as $escola) {
            $veiculos = Veiculo::query()
                ->where('empresa_id', $empresa->id)
                ->where('escola_id', $escola->id)
                ->get();

            if ($veiculos->isEmpty()) {
                $modelos = [
                    ['ABC1D23', 'Mercedes Sprinter 2020', 2020, 20, 'Carlos Souza', '(11) 98811-2233'],
                    ['XYZ9K87', 'Volare W8 2019', 2019, 32, 'José Lima', '(11) 97722-4455'],
                    ['QWE4R56', 'Fiat Ducato 2021', 2021, 16, 'Ana Pereira', '(11) 96633-7788'],
                ];
                foreach ($modelos as [$placa, $modelo, $ano, $cap, $motorista, $tel]) {
                    $veiculos->push(Veiculo::firstOrCreate(
                        ['empresa_id' => $empresa->id, 'escola_id' => $escola->id, 'placa' => $placa],
                        [
                            'modelo' => $modelo,
                            'ano' => $ano,
                            'capacidade' => $cap,
                            'motorista_nome' => $motorista,
                            'motorista_telefone' => $tel,
                            'ativo' => 'S',
                        ]
                    ));
                }
            }

            $rotas = [];
            $rotasDef = [
                ['Rota Centro — Manhã', '06:30', '17:00'],
                ['Rota Norte — Tarde', '12:30', '18:30'],
            ];
            foreach ($rotasDef as $i => [$nome, $ida, $volta]) {
                $rota = RotaTransporte::firstOrCreate(
                    ['empresa_id' => $empresa->id, 'escola_id' => $escola->id, 'nome' => $nome],
                    [
                        'veiculo_id' => $veiculos[$i % $veiculos->count()]->id,
                        'horario_ida' => $ida,
                        'horario_volta' => $volta,
                        'ativo' => 'S',
                    ]
                );

                if ($rota->paradas()->count() === 0) {
                    $bairros = ['Jardim Paulista', 'Vila Mariana', 'Moema', 'Pinheiros', 'Santana'];
                    foreach ($bairros as $ordem => $bairro) {
                        ParadaTransporte::create([
                            'empresa_id' => $empresa->id,
                            'rota_id' => $rota->id,
                            'nome' => 'Parada '.$bairro,
                            'ordem' => $ordem + 1,
                            'horario_previsto' => $ida,
                        ]);
                    }
                }

                $rotas[] = $rota->load('paradas');
            }

            // ~12% dos alunos ativos do ano atual viram passageiros.
            $alunosIds = Matricula::query()
                ->where('empresa_id', $empresa->id)
                ->where('status', 'ativa')
                ->whereHas('turma', fn ($q) => $q->where('escola_id', $escola->id))
                ->inRandomOrder()
                ->limit(350)
                ->pluck('aluno_id');

            $jaVinculados = TransporteAluno::query()
                ->where('empresa_id', $empresa->id)
                ->where('ativo', 'S')
                ->pluck('aluno_id')
                ->all();

            $count = 0;
            foreach ($alunosIds as $alunoId) {
                if (in_array($alunoId, $jaVinculados, true)) {
                    continue;
                }
                $rota = $rotas[$count % count($rotas)];
                $parada = $rota->paradas->random();

                TransporteAluno::create([
                    'empresa_id' => $empresa->id,
                    'aluno_id' => $alunoId,
                    'rota_id' => $rota->id,
                    'parada_id' => $parada->id,
                    'ativo' => 'S',
                ]);

                if (++$count >= 180) {
                    break;
                }
            }
        }
    }

    /**
     * Cardapios das proximas 2 semanas letivas por unidade:
     * cafe da manha, almoco e lanche da tarde em dias uteis.
     * Idempotente via unique (escola, data, tipo).
     */
    private function alimentacao(Empresa $empresa, array $escolas): void
    {
        $cardapios = [
            'cafe_manha' => [
                'Leite, pão francês com manteiga e fruta da estação',
                'Achocolatado, tapioca com queijo coalho e banana',
                'Iogurte natural, bolo caseiro e maçã',
            ],
            'almoco' => [
                'Arroz, feijão, frango grelhado, salada de alface e tomate, suco de laranja',
                'Macarrão ao sugo, almôndegas, brócolis no vapor e gelatina',
                'Arroz, feijão, iscas de carne, purê de batata e salada de rúcula',
                'Strogonoff de frango com arroz, legumes salteados e fruta',
                'Feijoada completa (versão escolar), laranja e couve refogada',
            ],
            'lanche_tarde' => [
                'Biscoito maisena e suco de uva',
                'Pão de queijo (3 un.) e suco de maracujá',
                'Bolacha recheada e leite',
                'Fruta da estação e bolo de cenoura',
            ],
        ];

        $restricoes = [
            'Opção vegetariana disponível',
            'Versão sem glúten para alérgicos',
            'Opção sem lactose disponível',
            null,
        ];

        foreach ($escolas as $escola) {
            $dias = 0;
            $data = now()->startOfDay();
            while ($dias < 10) {
                if ($data->isWeekend()) {
                    $data->addDay();

                    continue;
                }

                foreach ($cardapios as $tipo => $opcoes) {
                    Cardapio::firstOrCreate(
                        [
                            'empresa_id' => $empresa->id,
                            'escola_id' => $escola->id,
                            'data' => $data->toDateString(),
                            'tipo' => $tipo,
                        ],
                        [
                            'descricao' => fake()->randomElement($opcoes),
                            'restricoes_alimentares' => fake()->randomElement($restricoes),
                            'ativo' => 'S',
                        ]
                    );
                }

                $dias++;
                $data->addDay();
            }
        }
    }

    /**
     * Ocorrencias disciplinares/pedagogicas de alunos do ano
     * atual: mistura de elogios, advertencias e ocorrencias.
     * Idempotente — pula se a escola ja tem registros.
     */
    private function ocorrencias(Empresa $empresa): void
    {
        $tipos = [
            'elogio' => ['Participou ativamente da aula', 'Desempenho excelente na avaliação', 'Ajuda colegas em atividades em grupo'],
            'advertencia' => ['Conversas durante a explicação', 'Atraso reiterado', 'Não trouxe material escolar'],
            'ocorrencia' => ['Uso de celular em sala', 'Desrespeito a colega', 'Recusa em realizar atividade'],
        ];
        $locais = ['Sala de aula', 'Pátio', 'Corredor', 'Laboratório', 'Refeitório'];

        foreach (Escola::query()->where('empresa_id', $empresa->id)->get() as $escola) {
            if (Ocorrencia::query()->where('escola_id', $escola->id)->exists()) {
                continue;
            }

            $alunosIds = Matricula::query()
                ->where('empresa_id', $empresa->id)
                ->where('status', 'ativa')
                ->whereHas('turma', fn ($q) => $q->where('escola_id', $escola->id))
                ->inRandomOrder()
                ->limit(60)
                ->pluck('aluno_id');

            foreach ($alunosIds as $i => $alunoId) {
                $tipo = $i % 5 === 0 ? 'elogio' : ($i % 3 === 0 ? 'advertencia' : 'ocorrencia');
                $gravidade = $tipo === 'elogio' ? 'leve' : fake()->randomElement(['leve', 'media', 'grave']);

                Ocorrencia::create([
                    'empresa_id' => $empresa->id,
                    'aluno_id' => $alunoId,
                    'escola_id' => $escola->id,
                    'data' => now()->subDays(fake()->numberBetween(1, 60))->toDateString(),
                    'tipo' => $tipo,
                    'gravidade' => $gravidade,
                    'local' => fake()->randomElement($locais),
                    'descricao' => fake()->randomElement($tipos[$tipo]),
                    'medida_adotada' => $tipo === 'elogio' ? null : fake()->randomElement([
                        'Advertência verbal registrada', 'Convocação dos pais', 'Orientação individual',
                    ]),
                    'notifica_responsavel' => $gravidade !== 'leve',
                    'ativo' => 'S',
                ]);
            }
        }
    }

    /**
     * Planos de atendimento especializado (PEI/PDI) para uma
     * fracao dos alunos ativos do ano atual. Idempotente por
     * escola — pula se ja existem planos.
     */
    private function planosAtendimento(Empresa $empresa): void
    {
        $necessidades = [
            'TEA — suporte em rotina e comunicacao',
            'Deficiencia visual — material em braille/ampliado',
            'TDAH — tempo estendido e reforco pedagogico',
            'Altas habilidades — atividades de aprofundamento',
            'Deficiencia auditiva — recursos visuais e intérprete',
        ];
        $objetivos = [
            'Desenvolver autonomia nas atividades cotidianas',
            'Garantir acesso ao curriculo com adaptacoes',
            'Melhorar comunicacao e interacao social',
            'Manter frequencia e participacao nas avaliacoes',
        ];

        foreach (Escola::query()->where('empresa_id', $empresa->id)->get() as $escola) {
            if (PlanoAtendimento::query()->where('escola_id', $escola->id)->exists()) {
                continue;
            }

            $alunosIds = Matricula::query()
                ->where('empresa_id', $empresa->id)
                ->where('status', 'ativa')
                ->whereHas('turma', fn ($q) => $q->where('escola_id', $escola->id))
                ->inRandomOrder()
                ->limit(30)
                ->pluck('aluno_id');

            foreach ($alunosIds as $alunoId) {
                PlanoAtendimento::create([
                    'empresa_id' => $empresa->id,
                    'aluno_id' => $alunoId,
                    'escola_id' => $escola->id,
                    'tipo' => fake()->randomElement(['pei', 'pei', 'pdi', 'paee']),
                    'status' => fake()->randomElement(['ativo', 'ativo', 'ativo', 'elaboracao', 'suspenso']),
                    'data_elaboracao' => now()->subMonths(fake()->numberBetween(1, 10))->toDateString(),
                    'proxima_revisao' => now()->addMonths(fake()->numberBetween(1, 6))->toDateString(),
                    'diagnostico' => 'Avaliacao pedagogica e laudos anexados aos documentos do aluno.',
                    'necessidades' => fake()->randomElement($necessidades),
                    'objetivos' => fake()->randomElement($objetivos),
                    'estrategias' => 'Adaptações curriculares, tempo estendido e avaliacoes alternativas.',
                    'observacoes' => 'Reuniao de acompanhamento com a familia a cada bimestre.',
                    'ativo' => 'S',
                ]);
            }
        }
    }

    /**
     * Dever de casa: tarefas por turma do ano atual com controle
     * de entregas por aluno (idempotente por escola).
     */
    private function tarefas(Empresa $empresa, array $usuarios): void
    {
        $titulos = [
            'Exercicios de fixacao da aula',
            'Leitura do capitulo indicado',
            'Pesquisa sobre o tema da semana',
            'Resolucao de problemas',
            'Redacao de texto dissertativo',
            'Atividade pratica em grupo',
            'Revisao para a prova',
            'Interpretacao de texto',
        ];
        $descricoes = [
            'Fazer os exercicios indicados no caderno.',
            'Ler o capitulo e responder as questoes.',
            'Pesquisar na internet e entregar um resumo de uma pagina.',
            'Resolver os problemas da lista de exercicios.',
        ];

        foreach (Escola::query()->where('empresa_id', $empresa->id)->get() as $escola) {
            $anoLetivo = \App\Models\AnoLetivo::query()
                ->where('empresa_id', $empresa->id)
                ->where('escola_id', $escola->id)
                ->where('ano', self::ANO_ATUAL)
                ->first();
            if (! $anoLetivo) {
                continue;
            }
            if (Tarefa::query()->where('empresa_id', $empresa->id)
                ->whereHas('turma', fn ($q) => $q->where('escola_id', $escola->id))->exists()) {
                continue;
            }

            $turmas = Turma::query()
                ->where('empresa_id', $empresa->id)
                ->where('escola_id', $escola->id)
                ->where('ano_letivo_id', $anoLetivo->id)
                ->with(['disciplinas', 'matriculas' => fn ($q) => $q->where('status', 'ativa')])
                ->inRandomOrder()
                ->limit(12)
                ->get();

            $autorId = $usuarios['prof1']->id ?? null;

            foreach ($turmas as $turma) {
                $disciplinas = $turma->disciplinas;
                foreach (range(1, 2) as $n) {
                    $dataEntrega = now()->addDays(fake()->numberBetween(-8, 12));
                    $tarefa = Tarefa::create([
                        'empresa_id' => $empresa->id,
                        'turma_id' => $turma->id,
                        'disciplina_id' => $disciplinas->isNotEmpty() ? $disciplinas->random()->id : null,
                        'user_id' => $autorId,
                        'titulo' => fake()->randomElement($titulos).' '.fake()->numberBetween(1, 30),
                        'descricao' => fake()->randomElement($descricoes),
                        'instrucoes' => fake()->optional(0.4)->sentence(),
                        'data_entrega' => $dataEntrega->toDateString(),
                        'nota_maxima' => fake()->randomElement([5, 10, 10, 10]),
                        'ativo' => 'S',
                    ]);

                    foreach ($turma->matriculas->take(28) as $matricula) {
                        $vencida = $dataEntrega->isPast();
                        $status = $vencida
                            ? fake()->randomElement(['entregue', 'entregue', 'avaliada', 'pendente', 'pendente'])
                            : 'pendente';
                        EntregaTarefa::create([
                            'empresa_id' => $empresa->id,
                            'tarefa_id' => $tarefa->id,
                            'matricula_id' => $matricula->id,
                            'status' => $status,
                            'nota' => $status === 'avaliada' ? fake()->randomFloat(1, 0, $tarefa->nota_maxima ?? 10) : null,
                            'data_entrega' => in_array($status, ['entregue', 'avaliada']) ? $dataEntrega->copy()->subDays(fake()->numberBetween(0, 3))->toDateString() : null,
                            'observacoes' => $status === 'pendente' && $vencida ? 'Entrega em atraso' : null,
                        ]);
                    }
                }
            }
        }
    }

    /**
     * Agenda escolar: eventos das proximas semanas por unidade +
     * alguns eventos da rede toda. Idempotente por
     * empresa+escola+titulo+data_inicio.
     */
    private function agenda(Empresa $empresa, array $escolas, array $usuarios): void
    {
        $autorId = $usuarios['secretaria']->id ?? null;

        $modelos = [
            ['tipo' => 'reuniao', 'titulo' => 'Reunião de pais e mestres', 'publico' => 'todos', 'hora' => '19:00'],
            ['tipo' => 'evento', 'titulo' => 'Semana da Leitura', 'publico' => 'todos', 'hora' => '08:00'],
            ['tipo' => 'evento', 'titulo' => 'Feira de Ciências', 'publico' => 'todos', 'hora' => '09:00'],
            ['tipo' => 'avaliacao', 'titulo' => 'Provas do bimestre', 'publico' => 'todos', 'hora' => null],
            ['tipo' => 'feriado', 'titulo' => 'Ponto facultativo', 'publico' => 'todos', 'hora' => null],
            ['tipo' => 'prazo', 'titulo' => 'Entrega de documentos de matrícula', 'publico' => 'interno', 'hora' => null],
            ['tipo' => 'evento', 'titulo' => 'Reunião pedagógica interna', 'publico' => 'interno', 'hora' => '14:00'],
            ['tipo' => 'formatura', 'titulo' => 'Ensaios de formatura', 'publico' => 'todos', 'hora' => '18:00'],
        ];

        foreach ($escolas as $escola) {
            foreach (range(0, 11) as $i) {
                $modelo = $modelos[$i % count($modelos)];
                // Datas deterministicos (sem random) para idempotencia
                $data = now()->addDays($i * 4);
                if ($data->isWeekend()) {
                    $data->addDays(2);
                }

                \App\Models\Evento::firstOrCreate(
                    [
                        'empresa_id' => $empresa->id,
                        'escola_id' => $escola->id,
                        'titulo' => $modelo['titulo'],
                        'data_inicio' => $data->toDateString(),
                    ],
                    [
                        'user_id' => $autorId,
                        'descricao' => fake()->optional(0.5)->sentence(12),
                        'tipo' => $modelo['tipo'],
                        'data_fim' => $modelo['tipo'] === 'formatura' ? $data->copy()->addDay()->toDateString() : null,
                        'hora_inicio' => $modelo['hora'],
                        'hora_fim' => $modelo['hora'] ? \Carbon\Carbon::parse($modelo['hora'])->addHours(2)->format('H:i') : null,
                        'local' => fake()->randomElement(['Auditório', 'Quadra poliesportiva', 'Sala dos Professores', null]),
                        'publico' => $modelo['publico'],
                        'status' => 'agendado',
                    ]
                );
            }
        }

        // Eventos da rede toda (sem escola)
        foreach ([
            ['Congresso de Inovação Educacional', 'evento', 'todos', 20],
            ['Início do ano letivo', 'evento', 'todos', 5],
            ['Reunião de diretores', 'reuniao', 'interno', 12],
        ] as [$titulo, $tipo, $publico, $dias]) {
            \App\Models\Evento::firstOrCreate(
                [
                    'empresa_id' => $empresa->id,
                    'escola_id' => null,
                    'titulo' => $titulo,
                    'data_inicio' => now()->addDays($dias)->toDateString(),
                ],
                [
                    'user_id' => $autorId,
                    'tipo' => $tipo,
                    'publico' => $publico,
                    'status' => 'agendado',
                ]
            );
        }
    }

    /**
     * Pesquisas de satisfacao: uma aberta por unidade (visivel no
     * portal das familias) + uma encerrada da rede com respostas
     * dos usuarios demo. Idempotente via firstOrCreate.
     */
    private function pesquisas(Empresa $empresa, array $escolas, array $usuarios): void
    {
        $perguntas = [
            ['Como você avalia o atendimento da secretaria?', 'nota', 'S'],
            ['Como você avalia a organização e a limpeza da escola?', 'nota', 'S'],
            ['Recomendaria a escola para outras famílias?', 'sim_nao', 'S'],
            ['Você sente falta de alguma informação da escola?', 'sim_nao', 'N'],
            ['Como você avalia o desempenho do seu(a) filho(a) neste semestre?', 'nota', 'S'],
            ['Sugestões ou elogios para a gestão', 'texto', 'N'],
        ];

        $criarPerguntas = function (\App\Models\Pesquisa $pesquisa) use ($perguntas) {
            foreach ($perguntas as $i => [$texto, $tipo, $obrigatoria]) {
                \App\Models\PesquisaPergunta::firstOrCreate(
                    ['pesquisa_id' => $pesquisa->id, 'pergunta' => $texto],
                    ['ordem' => $i + 1, 'tipo' => $tipo, 'obrigatoria' => $obrigatoria]
                );
            }
        };

        foreach ($escolas as $escola) {
            $pesquisa = \App\Models\Pesquisa::firstOrCreate(
                [
                    'empresa_id' => $empresa->id,
                    'escola_id' => $escola->id,
                    'titulo' => 'Pesquisa de satisfação — '.$escola->nome,
                ],
                [
                    'descricao' => 'Queremos ouvir as famílias! Responda o questionário rápido sobre a escola.',
                    'data_inicio' => now()->subDays(3)->toDateString(),
                    'data_fim' => now()->addDays(12)->toDateString(),
                    'status' => 'aberta',
                ]
            );
            $criarPerguntas($pesquisa);
        }

        // Pesquisa encerrada da rede, com respostas dos usuarios demo
        $encerrada = \App\Models\Pesquisa::firstOrCreate(
            [
                'empresa_id' => $empresa->id,
                'escola_id' => null,
                'titulo' => 'Pesquisa de satisfação — Rede (encerrada)',
            ],
            [
                'descricao' => 'Avaliação geral da rede no semestre anterior.',
                'data_inicio' => now()->subDays(40)->toDateString(),
                'data_fim' => now()->subDays(25)->toDateString(),
                'status' => 'encerrada',
            ]
        );
        $criarPerguntas($encerrada);

        // Respostas demo na pesquisa encerrada (usuarios portal)
        $perguntasIds = $encerrada->perguntas()->pluck('id')->all();
        foreach (['responsavel', 'aluno'] as $chave) {
            $user = $usuarios[$chave] ?? null;
            if (! $user || count($perguntasIds) < 6) {
                continue;
            }
            \App\Models\PesquisaResposta::firstOrCreate(
                ['pesquisa_id' => $encerrada->id, 'user_id' => $user->id],
                [
                    'empresa_id' => $empresa->id,
                    'aluno_id' => null,
                    'respostas' => [
                        (string) $perguntasIds[0] => (string) random_int(3, 5),
                        (string) $perguntasIds[1] => (string) random_int(3, 5),
                        (string) $perguntasIds[2] => random_int(0, 1) ? 'S' : 'N',
                        (string) $perguntasIds[3] => random_int(0, 1) ? 'S' : 'N',
                        (string) $perguntasIds[4] => (string) random_int(3, 5),
                    ],
                ]
            );
        }
    }

    /**
     * Fichas de saude para ~40% dos alunos ativos de cada
     * unidade: tipo sanguineo, alertas e contato de
     * emergencia. Idempotente por aluno_id (unique).
     */
    private function saude(Empresa $empresa): void
    {
        $sanguineos = array_keys(\App\Models\SaudeAluno::TIPOS_SANGUINEOS);
        $alergiasOpcoes = [
            'Amendoim', 'Lactose', 'Poeria', 'Picada de inseto',
            'Dipirona', 'Corante alimentar', null,
        ];
        $condicoesOpcoes = [
            'Asma', 'Diabetes tipo 1', 'Epilepsia controlada', 'TEA', null,
        ];
        $medicamentosOpcoes = [
            'Bombinha de asma', 'Insulina', 'Antialérgico diário', null,
        ];
        $parentescos = ['Mãe', 'Pai', 'Avó', 'Tio(a)', 'Irmão(ã) maior'];

        foreach (Escola::query()->where('empresa_id', $empresa->id)->get() as $escola) {
            $alunosIds = Matricula::query()
                ->where('empresa_id', $empresa->id)
                ->where('status', 'ativa')
                ->whereHas('turma', fn ($q) => $q->where('escola_id', $escola->id))
                ->inRandomOrder()
                ->limit(120)
                ->pluck('aluno_id');

            foreach ($alunosIds->take((int) ceil($alunosIds->count() * 0.4)) as $i => $alunoId) {
                \App\Models\SaudeAluno::firstOrCreate(
                    ['aluno_id' => $alunoId],
                    [
                        'empresa_id' => $empresa->id,
                        'tipo_sanguineo' => fake()->randomElement($sanguineos),
                        'alergias' => fake()->randomElement($alergiasOpcoes),
                        'condicoes_cronicas' => fake()->randomElement($condicoesOpcoes),
                        'medicamentos' => fake()->randomElement($medicamentosOpcoes),
                        'contato_emergencia_nome' => fake()->name(),
                        'contato_emergencia_parentesco' => fake()->randomElement($parentescos),
                        'contato_emergencia_telefone' => fake()->numerify('(11) 9####-####'),
                        'observacoes' => fake()->optional(0.3)->sentence(10),
                        'ativo' => 'S',
                    ]
                );
            }
        }
    }

    /**
     * Materiais de estoque por unidade: catalogo fixo com
     * estoque inicial e algumas movimentacoes de historico.
     * Idempotente por (empresa, escola, nome).
     */
    private function estoque(Empresa $empresa, array $escolas): void
    {
        $catalogo = [
            ['Papel sulfite A4', 'papelaria', 'pct', 240, 60, 'Almoxarifado'],
            ['Caderno universitário 96fl', 'papelaria', 'un', 500, 100, 'Almoxarifado'],
            ['Caneta esferográfica azul', 'papelaria', 'cx', 80, 20, 'Secretaria'],
            ['Lousa branca piloto', 'didatico', 'un', 12, 3, 'Sala de aula'],
            ['Jogo de xadrez', 'didatico', 'un', 15, 5, 'Biblioteca'],
            ['Detergente neutro 5L', 'limpeza', 'un', 30, 8, 'Depósito limpeza'],
            ['Papel toalha', 'limpeza', 'pct', 200, 50, 'Banheiros'],
            ['Álcool 70% 1L', 'limpeza', 'un', 40, 10, 'Laboratório'],
            ['Arroz tipo 1 5kg', 'cantina', 'un', 60, 15, 'Cantina'],
            ['Feijão carioca 1kg', 'cantina', 'pct', 90, 20, 'Cantina'],
            ['Leite integral 1L', 'cantina', 'un', 120, 30, 'Câmara fria'],
            ['Uniforme camiseta P', 'uniforme', 'un', 45, 10, 'Guarda-roupa'],
        ];

        foreach ($escolas as $escola) {
            $temMovimentacoes = \App\Models\MovimentacaoEstoque::query()
                ->whereHas('material', fn ($q) => $q->where('escola_id', $escola->id))
                ->exists();

            foreach ($catalogo as [$nome, $categoria, $unidade, $estoque, $minimo, $local]) {
                $material = \App\Models\Material::firstOrCreate(
                    [
                        'empresa_id' => $empresa->id,
                        'escola_id' => $escola->id,
                        'nome' => $nome,
                    ],
                    [
                        'categoria' => $categoria,
                        'unidade_medida' => $unidade,
                        'estoque_atual' => $estoque,
                        'estoque_minimo' => $minimo,
                        'localizacao' => $local,
                        'ativo' => 'S',
                    ]
                );

                // Historico inicial apenas na primeira execucao da unidade
                if ($temMovimentacoes) {
                    continue;
                }

                \App\Models\MovimentacaoEstoque::firstOrCreate(
                    [
                        'material_id' => $material->id,
                        'tipo' => 'entrada',
                        'data' => now()->subDays(20)->toDateString(),
                    ],
                    [
                        'empresa_id' => $empresa->id,
                        'quantidade' => $estoque,
                        'saldo_anterior' => 0,
                        'saldo_novo' => $estoque,
                        'motivo' => 'Compra inicial / reposição de estoque',
                        'user_id' => null,
                    ]
                );

                // Uma saida recente em parte dos materiais
                if ($estoque > $minimo && crc32($nome) % 2 === 0) {
                    $saida = (int) ceil(($estoque - $minimo) * 0.3);
                    \App\Models\MovimentacaoEstoque::firstOrCreate(
                        [
                            'material_id' => $material->id,
                            'tipo' => 'saida',
                            'data' => now()->subDays(3)->toDateString(),
                        ],
                        [
                            'empresa_id' => $empresa->id,
                            'quantidade' => $saida,
                            'saldo_anterior' => $estoque,
                            'saldo_novo' => $estoque - $saida,
                            'motivo' => 'Consumo interno / distribuição',
                            'user_id' => null,
                        ]
                    );
                    $material->update(['estoque_atual' => $estoque - $saida]);
                }
            }
        }
    }

    /**
     * Fila de solicitacoes de matricula: 3 por unidade (pendentes
     * e em analise) + 1 aprovada de verdade na primeira escola,
     * gerando aluno/matricula/responsavel reais. Idempotente por
     * (empresa, escola, nome_aluno).
     */
    private function solicitacoesMatricula(Empresa $empresa, array $escolas, array $usuarios): void
    {
        $secretaria = $usuarios['secretaria'] ?? null;
        $statusOpcoes = ['pendente', 'pendente', 'em_analise', 'pendente'];

        foreach ($escolas as $escola) {
            $anoLetivo = \App\Models\AnoLetivo::query()
                ->where('escola_id', $escola->id)->orderByDesc('ano')->first();
            $etapas = \App\Models\Etapa::query()->where('empresa_id', $empresa->id)->get();
            $turmas = \App\Models\Turma::query()->where('escola_id', $escola->id)->get();

            foreach ($statusOpcoes as $i => $status) {
                $nome = "Solicitante Demo {$escola->id}-{$i}";
                $existe = \App\Models\SolicitacaoMatricula::query()
                    ->where('empresa_id', $empresa->id)
                    ->where('escola_id', $escola->id)
                    ->where('nome_aluno', $nome)
                    ->exists();
                if ($existe) {
                    continue;
                }

                \App\Models\SolicitacaoMatricula::create([
                    'empresa_id' => $empresa->id,
                    'escola_id' => $escola->id,
                    'ano_letivo_id' => $anoLetivo?->id,
                    'etapa_id' => $etapas->isNotEmpty() ? $etapas->random()->id : null,
                    'nome_aluno' => $nome,
                    'data_nascimento_aluno' => fake()->dateTimeBetween('-12 years', '-5 years')->format('Y-m-d'),
                    'sexo_aluno' => fake()->randomElement(['masculino', 'feminino']),
                    'nome_responsavel' => fake()->name().' (Responsável)',
                    'parentesco' => fake()->randomElement(array_keys(\App\Models\SolicitacaoMatricula::PARENTESCOS)),
                    'telefone_responsavel' => fake()->numerify('(11) 9####-####'),
                    'email_responsavel' => 'resp.'.$escola->id.'.'.$i.'@escolademo.test',
                    'origem' => 'interno',
                    'status' => $status,
                    'observacoes' => fake()->optional(0.4)->sentence(8),
                ]);
            }
        }

        // Uma solicitacao aprovada de verdade na primeira unidade:
        // gera aluno, matricula e responsavel reais via service.
        $escola = $escolas[0] ?? null;
        $turma = $escola ? \App\Models\Turma::query()->where('escola_id', $escola->id)->first() : null;
        if (! $escola || ! $turma || ! $secretaria) {
            return;
        }

        $nome = "Aprovado Demo {$escola->id}";
        $existe = \App\Models\SolicitacaoMatricula::query()
            ->where('empresa_id', $empresa->id)
            ->where('escola_id', $escola->id)
            ->where('nome_aluno', $nome)
            ->exists();
        if ($existe) {
            return;
        }

        $solicitacao = \App\Models\SolicitacaoMatricula::create([
            'empresa_id' => $empresa->id,
            'escola_id' => $escola->id,
            'ano_letivo_id' => $turma->ano_letivo_id,
            'etapa_id' => $turma->etapa_id,
            'nome_aluno' => $nome,
            'data_nascimento_aluno' => fake()->dateTimeBetween('-10 years', '-6 years')->format('Y-m-d'),
            'sexo_aluno' => fake()->randomElement(['masculino', 'feminino']),
            'nome_responsavel' => 'Responsável do Aprovado Demo',
            'parentesco' => 'mae',
            'telefone_responsavel' => '(11) 98888-0000',
            'email_responsavel' => 'aprovado.demo@escolademo.test',
            'origem' => 'interno',
            'status' => 'pendente',
        ]);

        app(\App\Services\SolicitacaoMatriculaService::class)
            ->aprovar($solicitacao, ['turma_id' => $turma->id], $secretaria);
    }

    /**
     * Feriados nacionais para cada ano letivo da rede (escola_id
     * nulo = vale para todas as unidades). Inclui os pontos que as
     * escolas observam de costume (Carnaval e Corpus Christi).
     * Idempotente por (empresa, nome, data_inicio).
     */
    private function feriadosNacionais(Empresa $empresa): void
    {
        // Pascoa pelo algoritmo gregoriano (Meeus/Jones/Butcher).
        $pascoa = function (int $ano): \Carbon\Carbon {
            $a = $ano % 19;
            $b = intdiv($ano, 100);
            $c = $ano % 100;
            $d = intdiv($b, 4);
            $e = $b % 4;
            $f = intdiv($b + 8, 25);
            $g = intdiv($b - $f + 1, 3);
            $h = (19 * $a + $b - $d - $g + 15) % 30;
            $i = intdiv($c, 4);
            $k = $c % 4;
            $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
            $m = intdiv($a + 11 * $h + 22 * $l, 451);
            $mes = intdiv($h + $l - 7 * $m + 114, 31);
            $dia = (($h + $l - 7 * $m + 114) % 31) + 1;

            return \Carbon\Carbon::create($ano, $mes, $dia);
        };

        $fixos = [
            ['01-01', 'Confraternização Universal'],
            ['04-21', 'Tiradentes'],
            ['05-01', 'Dia do Trabalho'],
            ['09-07', 'Independência do Brasil'],
            ['10-12', 'Nossa Senhora Aparecida'],
            ['11-02', 'Finados'],
            ['11-15', 'Proclamação da República'],
            ['11-20', 'Consciência Negra'],
            ['12-25', 'Natal'],
        ];

        $anos = \App\Models\AnoLetivo::query()
            ->where('empresa_id', $empresa->id)
            ->distinct()
            ->pluck('ano');

        if ($anos->isEmpty()) {
            $anos = collect([(int) date('Y')]);
        }

        foreach ($anos as $ano) {
            $ano = (int) $ano;
            $p = $pascoa($ano);

            $lista = collect($fixos)->map(fn ($f) => [
                'nome' => $f[1],
                'inicio' => \Carbon\Carbon::createFromFormat('Y-m-d', "{$ano}-{$f[0]}"),
                'fim' => null,
            ])->push(
                ['nome' => 'Carnaval', 'inicio' => $p->copy()->subDays(48), 'fim' => $p->copy()->subDays(47)],
                ['nome' => 'Sexta-feira Santa', 'inicio' => $p->copy()->subDays(2), 'fim' => null],
                ['nome' => 'Corpus Christi', 'inicio' => $p->copy()->addDays(60), 'fim' => null],
            );

            foreach ($lista as $f) {
                \App\Models\Feriado::firstOrCreate(
                    [
                        'empresa_id' => $empresa->id,
                        'nome' => $f['nome'],
                        'data_inicio' => $f['inicio']->toDateString(),
                    ],
                    [
                        'escola_id' => null,
                        'data_fim' => $f['fim']?->toDateString(),
                        'suspende_aulas' => 'S',
                    ]
                );
            }
        }
    }
}
