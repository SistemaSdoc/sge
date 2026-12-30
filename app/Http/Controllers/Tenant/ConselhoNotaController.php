<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Central\AnoLectivo;
use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\ConselhoNotaDecisao;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\Nota;
use App\Models\Tenant\Turma;
use App\Models\Tenant\TurmaAluno;
use App\Models\Tenant\TurmaDisciplinaProfessor;
use App\Models\Tenant\User;
use App\Services\Tenant\AnoLectivo\AnoLectivoResolverService;
use App\Services\Tenant\ConselhoNotaResolverService;
use App\Services\Tenant\ConselhoNotaService;
use App\Services\Tenant\TenantAuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ConselhoNotaController extends Controller
{
    public function __construct(
        private readonly AnoLectivoResolverService $anoLectivoResolver,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('conselhoNotas.viewAny');

        $user = Auth::guard('tenant')->user();

        $isDirector = $user->hasRole('Director')
            || $user->hasRole('Subdirector');

        $isCoordinator = $user->hasRole('Coordenador');

        /*
         * Instituições e cursos disponíveis são sempre obtidos
         * a partir do âmbito autorizado do utilizador.
         */
        if ($isDirector) {
            /*
             * Director/Subdirector:
             * apenas a instituição associada à sua conta.
             */
            $instituicoes = Instituicao::query()
                ->whereKey($user->instituicao_id)
                ->get(['id', 'nome']);

            $cursosTutelados = CursoTutelado::query()
                ->whereHas(
                    'instituicaoCurso',
                    fn(Builder $query) => $query->where(
                        'instituicao_id',
                        $user->instituicao_id,
                    ),
                )
                ->with(['instituicaoCurso.curso'])
                ->get();
        } else {
            /*
             * Coordenador:
             * apenas cursos em que possui coordenação efectiva.
             */
            $professor = $user->professor;

            $cursosTutelados = $professor
                ? $professor->cursosTutelados()
                    ->wherePivot('coordenador', true)
                    ->with(['instituicaoCurso.curso'])
                    ->get()
                : collect();

            $instituicaoIds = $cursosTutelados
                ->pluck('instituicaoCurso.instituicao_id')
                ->filter()
                ->unique()
                ->values();

            $instituicoes = Instituicao::query()
                ->whereIn('id', $instituicaoIds)
                ->get(['id', 'nome']);
        }

        /*
         * A instituição seleccionada nunca pode ultrapassar
         * as instituições disponíveis no âmbito autorizado.
         */
        $instituicaoId = $isDirector
            ? $user->instituicao_id
            : $request->input('instituicao_id');

        if (! $instituicoes->contains('id', $instituicaoId)) {
            $instituicaoId = $instituicoes->first()?->id;
        }

        /*
         * Cursos disponíveis para a instituição seleccionada.
         */
        $cursos = $cursosTutelados
            ->filter(
                fn($curso) => (string) $curso->instituicaoCurso?->instituicao_id
                    === (string) $instituicaoId,
            )
            ->map(fn($curso) => [
                'id' => $curso->id,
                'nome' => $curso->instituicaoCurso?->curso?->nome ?? 'Curso',
            ])
            ->values();

        /*
         * O curso recebido do cliente só é aceite se pertencer
         * à lista de cursos autorizados.
         */
        $cursoTuteladoId = $request->input('curso_tutelado_id');

        if (! $cursos->contains('id', $cursoTuteladoId)) {
            $cursoTuteladoId = null;
        }

        /*
         * Anos lectivos disponíveis.
         */
        $anosLectivos = AnoLectivo::query()
            ->select('id', 'nome')
            ->orderByDesc('data_inicio')
            ->get();

        $anoLectivoId = $request->input('ano_lectivo_id')
            ?: $this->anoLectivoResolver->obterAnoLectivoDefault();

        if (! $anosLectivos->contains('id', $anoLectivoId)) {
            $anoLectivoId = null;
        }

        /*
         * Consulta base:
         * apenas turmas com disciplinas/professores associados.
         */
        $query = Turma::query()
            ->whereHas('turmaDisciplinaProfessor')
            ->with([
                'cursoClasseTurno.cursoClasse.classe',
                'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso',
                'cursoClasseTurno.turno',
                'anoLectivo:id,nome',
            ]);

        /*
         * Primeiro restringimos a consulta ao âmbito autorizado.
         */
        if ($isDirector) {
            $query->whereHas(
                'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso',
                fn(Builder $builder) => $builder->where(
                    'instituicao_id',
                    $user->instituicao_id,
                ),
            );
        } elseif ($isCoordinator) {
            $professorId = $user->professor?->id;

            if ($professorId) {
                $query->whereHas(
                    'cursoClasseTurno.cursoClasse.cursoTutelado.professores',
                    fn(Builder $builder) => $builder
                        ->where('professores.id', $professorId)
                        ->where('curso_tutelado_professor.coordenador', true),
                );
            } else {
                $query->whereRaw('0 = 1');
            }
        }

        /*
         * Filtro de instituição.
         */
        if ($instituicaoId) {
            $query->whereHas(
                'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso',
                fn(Builder $builder) => $builder->where(
                    'instituicao_id',
                    $instituicaoId,
                ),
            );
        }

        /*
         * Filtro de curso tutelado.
         */
        if ($cursoTuteladoId) {
            $query->whereHas(
                'cursoClasseTurno.cursoClasse.cursoTutelado',
                fn(Builder $builder) => $builder->whereKey($cursoTuteladoId),
            );
        }

        /*
         * Filtro de ano lectivo.
         */
        if ($anoLectivoId) {
            $query->where('ano_lectivo_id', $anoLectivoId);
        }

        /*
         * Pesquisa por turma, classe, turno ou curso.
         */
        $search = trim((string) $request->input('search', ''));

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search) {
                $builder
                    ->where('nome', 'like', "%{$search}%")
                    ->orWhereHas(
                        'cursoClasseTurno.cursoClasse.classe',
                        fn(Builder $relation) => $relation->where(
                            'nome',
                            'like',
                            "%{$search}%",
                        ),
                    )
                    ->orWhereHas(
                        'cursoClasseTurno.turno',
                        fn(Builder $relation) => $relation->where(
                            'nome',
                            'like',
                            "%{$search}%",
                        ),
                    )
                    ->orWhereHas(
                        'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso',
                        fn(Builder $relation) => $relation->where(
                            'nome',
                            'like',
                            "%{$search}%",
                        ),
                    );
            });
        }

        /*
         * Paginação.
         */
        $turmas = $query
            ->orderBy('nome')
            ->paginate(10)
            ->withQueryString();

        /*
         * Dados enviados à página.
         */
        $turmas->through(fn(Turma $turma) => [
            'id' => $turma->id,
            'nome' => $turma->nome,
            'classe' => $turma->cursoClasseTurno?->cursoClasse?->classe?->nome,
            'turno' => $turma->cursoClasseTurno?->turno?->nome,
            'curso' => $turma->cursoClasseTurno
                ?->cursoClasse
                ?->cursoTutelado
                ?->instituicaoCurso
                ?->curso
                ?->nome,
            'curso_tutelado_id' => $turma->cursoClasseTurno
                ?->cursoClasse
                ?->curso_tutelado_id,
        ]);

        return Inertia::render('tenant/conselho-notas/index', [
            'instituicao' => $instituicoes
                ->firstWhere('id', $instituicaoId),

            'instituicoes' => $instituicoes
                ->map(fn($instituicao) => [
                    'id' => $instituicao->id,
                    'nome' => $instituicao->nome,
                ])
                ->values(),

            'cursos' => $cursos,

            'anosLectivos' => $anosLectivos,

            'turmas' => $turmas,

            'filtros' => [
                'instituicao_id' => $instituicaoId,
                'curso_tutelado_id' => $cursoTuteladoId,
                'ano_lectivo_id' => $anoLectivoId,
                'search' => $search,
            ],
        ]);
    }

    public function show(
        Request $request,
        Turma $turma,
        ConselhoNotaResolverService $resolver,
    ): Response {
        $this->authorize('conselhoNotas.viewAny');

        $user = Auth::guard('tenant')->user();

        $isDirector = $user->hasRole('Director')
            || $user->hasRole('Subdirector');

        $isCoordinator = $user->hasRole('Coordenador');

        /*
         * A consulta começa sempre pela turma solicitada.
         * O âmbito é aplicado às associações disciplina/professor.
         */
        $tdpQuery = TurmaDisciplinaProfessor::query()
            ->where('turma_id', $turma->id)
            ->with([
                'classeTurnoDisciplina.disciplina',
                'pautaStatuses' => fn($query) => $query
                    ->whereIn('status', ['finalizada', 'expirada']),
            ])
            ->whereHas(
                'pautaStatuses',
                fn(Builder $query) => $query
                    ->whereIn('status', ['finalizada', 'expirada']),
            );

        if ($isDirector) {
            $tdpQuery->whereHas(
                'turma.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso',
                fn(Builder $query) => $query->where(
                    'instituicao_id',
                    $user->instituicao_id,
                ),
            );
        } elseif ($isCoordinator) {
            $professorId = $user->professor?->id;

            abort_unless($professorId, 404);

            $tdpQuery->whereHas(
                'turma.cursoClasseTurno.cursoClasse.cursoTutelado.professores',
                fn(Builder $query) => $query
                    ->where('professores.id', $professorId)
                    ->where('curso_tutelado_professor.coordenador', true),
            );
        }

        $tdps = $tdpQuery->get();

        // Não revela se uma turma fora do âmbito existe.
        abort_unless($tdps->isNotEmpty(), 404);

        $tdpIds = $tdps->modelKeys();

        /*
         * Guarda os períodos efectivamente publicados por disciplina.
         */
        $periodosPublicados = $tdps->mapWithKeys(
            fn(TurmaDisciplinaProfessor $tdp) => [
                (string) $tdp->id => $tdp->pautaStatuses
                    ->pluck('periodo')
                    ->map(fn($periodo) => (int) $periodo)
                    ->unique()
                    ->values()
                    ->all(),
            ],
        );

        /*
         * Apenas alunos activos e com inscrição não cancelada.
         */
        $turmaAlunos = TurmaAluno::query()
            ->where('turma_id', $turma->id)
            ->where('situacao', 'activo')
            ->where('activo', true)
            ->whereHas(
                'aluno.inscricao',
                fn(Builder $query) => $query->where('status', '!=', 'cancelado'),
            )
            ->with([
                'aluno.inscricao.candidato',
                'notas' => fn($query) => $query
                    ->whereIn('turma_disciplina_professor_id', $tdpIds)
                    ->where('is_rascunho', false)
                    ->with('turmaDisciplinaProfessor.classeTurnoDisciplina.disciplina'),
            ])
            ->get();

        $alunos = $turmaAlunos
            ->sortBy(
                fn(TurmaAluno $turmaAluno) => mb_strtolower(
                    (string) $turmaAluno->aluno?->inscricao?->candidato?->nome,
                ),
            )
            ->values()
            ->map(function (TurmaAluno $turmaAluno) use (
                $resolver,
                $periodosPublicados,
            ) {
                /*
                 * Retira notas cujo período não tenha pauta publicada.
                 */
                $notasElegiveis = $turmaAluno->notas
                    ->filter(function ($nota) use ($periodosPublicados) {
                        $periodos = $periodosPublicados->get(
                            (string) $nota->turma_disciplina_professor_id,
                            [],
                        );

                        return in_array((int) $nota->periodo, $periodos, true);
                    })
                    ->values();

                // Preserva os valores originais antes da reconstrução.
                $notasOriginais = $notasElegiveis->keyBy(
                    fn($nota) => (string) $nota->getKey(),
                );

                $turmaAluno->setRelation('notas', $notasElegiveis);

                // O resolver trabalha sobre cópias em memória.
                $alunoOficial = $resolver->resolver($turmaAluno);

                $notasOficiais = $alunoOficial->notas->keyBy(
                    fn($nota) => (string) $nota->getKey(),
                );

                $notas = $notasOriginais
                    ->map(function ($original, $id) use ($notasOficiais) {
                        $oficial = $notasOficiais->get($id);

                        $campos = [
                            'mac',
                            'nota_prova_professor',
                            'nota_prova_trimestral',
                            'media_trimestral',
                            'media_final',
                            'faltas',
                            'situacao_trimestral',
                            'situacao_anual',
                        ];

                        $valoresOriginais = [];
                        $valoresOficiais = [];

                        foreach ($campos as $campo) {
                            $valoresOriginais[$campo] = $original->getAttribute($campo);
                            $valoresOficiais[$campo] = $oficial?->getAttribute($campo);
                        }

                        return [
                            'id' => $original->getKey(),
                            'turma_disciplina_professor_id' => $original->turma_disciplina_professor_id,
                            'disciplina_id' => $original
                                ->turmaDisciplinaProfessor
                                ?->classeTurnoDisciplina
                                ?->disciplina
                                ?->id,
                            'disciplina' => $original
                                ->turmaDisciplinaProfessor
                                ?->classeTurnoDisciplina
                                ?->disciplina
                                ?->nome,
                            'periodo' => (int) $original->periodo,
                            'original' => $valoresOriginais,
                            'oficial' => $valoresOficiais,
                        ];
                    })
                    ->values();

                return [
                    'id' => $turmaAluno->getKey(),
                    'aluno_id' => $turmaAluno->aluno?->id,
                    'nome' => $turmaAluno->aluno
                        ?->inscricao
                        ?->candidato
                        ?->nome ?? 'Aluno sem nome',
                    'notas' => $notas,
                ];
            });

        $disciplinas = $tdps
            ->map(fn(TurmaDisciplinaProfessor $tdp) => [
                'id' => $tdp->id,
                'disciplina_id' => $tdp->classeTurnoDisciplina?->disciplina?->id,
                'nome' => $tdp->classeTurnoDisciplina?->disciplina?->nome
                    ?? 'Disciplina',
                'periodos' => $periodosPublicados->get((string) $tdp->id, []),
            ])
            ->values();

        return Inertia::render('tenant/conselho-notas/turmas/show', [
            'turma' => [
                'id' => $turma->id,
                'nome' => $turma->nome,
                'classe' => $turma->cursoClasseTurno?->cursoClasse?->classe?->nome,
                'turno' => $turma->cursoClasseTurno?->turno?->nome,
                'curso' => $turma->cursoClasseTurno
                    ?->cursoClasse
                    ?->cursoTutelado
                    ?->instituicaoCurso
                    ?->curso
                    ?->nome,
            ],
            'disciplinas' => $disciplinas,
            'alunos' => $alunos,
        ]);
    }

    /**
     * Apresenta a página independente de gestão das decisões.
     *
     * A consulta respeita o âmbito institucional/coordenador,
     * os alunos elegíveis e os períodos com pauta publicada.
     */
    public function gestao(Turma $turma): Response
    {
        $this->authorize('conselhoNotas.viewAny');

        $user = Auth::guard('tenant')->user();

        [$tdps, $periodosPublicados] = $this->obterDisciplinasAutorizadas(
            $turma,
            $user,
        );

        $tdpIds = $tdps->modelKeys();

        $turmaAlunos = TurmaAluno::query()
            ->where('turma_id', $turma->id)
            ->where('situacao', 'activo')
            ->where('activo', true)
            ->whereHas(
                'aluno.inscricao',
                fn(Builder $query) => $query->where('status', '!=', 'cancelado'),
            )
            ->with([
                'aluno.inscricao.candidato',
                'notas' => fn($query) => $query
                    ->whereIn('turma_disciplina_professor_id', $tdpIds)
                    ->where('is_rascunho', false)
                    ->with('turmaDisciplinaProfessor.classeTurnoDisciplina.disciplina'),
            ])
            ->get();

        $notas = $turmaAlunos
            ->flatMap(function (TurmaAluno $turmaAluno) use ($periodosPublicados) {
                return $turmaAluno->notas
                    ->filter(function ($nota) use ($periodosPublicados) {
                        $periodos = $periodosPublicados->get(
                            (string) $nota->turma_disciplina_professor_id,
                            [],
                        );

                        return in_array((int) $nota->periodo, $periodos, true);
                    })
                    ->map(fn($nota) => [
                        'id' => $nota->id,
                        'turma_aluno_id' => $turmaAluno->id,
                        'aluno' => $turmaAluno->aluno
                            ?->inscricao
                            ?->candidato
                            ?->nome ?? 'Aluno sem nome',
                        'disciplina_id' => $nota->turmaDisciplinaProfessor
                            ?->classeTurnoDisciplina
                            ?->disciplina
                            ?->id,
                        'disciplina' => $nota->turmaDisciplinaProfessor
                            ?->classeTurnoDisciplina
                            ?->disciplina
                            ?->nome,
                        'turma_disciplina_professor_id' => $nota->turma_disciplina_professor_id,
                        'periodo' => (int) $nota->periodo,
                        'valores' => [
                            'mac' => $nota->mac,
                            'nota_prova_professor' => $nota->nota_prova_professor,
                            'nota_prova_trimestral' => $nota->nota_prova_trimestral,
                            'media_trimestral' => $nota->media_trimestral,
                            'faltas' => $nota->faltas,
                        ],
                    ]);
            })
            ->values();

        /*
         * Histórico imutável de decisões da turma.
         * A autorização de visualização é aplicada a cada decisão.
         */
        $decisoesRegistadas = ConselhoNotaDecisao::query()
            ->whereIn('turma_disciplina_professor_id', $tdpIds)
            ->whereHas(
                'nota',
                fn(Builder $query) => $query
                    ->where('is_rascunho', false)
                    ->whereHas(
                        'turmaAluno',
                        fn(Builder $alunoQuery) => $alunoQuery
                            ->where('turma_id', $turma->id)
                            ->where('situacao', 'activo')
                            ->where('activo', true)
                            ->whereHas(
                                'aluno.inscricao',
                                fn(Builder $inscricaoQuery) => $inscricaoQuery
                                    ->where('status', '!=', 'cancelado'),
                            ),
                    ),
            )
            ->with([
                'user',
                'nota.turmaAluno.aluno.inscricao.candidato',
                'turmaAluno.aluno.inscricao.candidato',
                'turmaDisciplinaProfessor.classeTurnoDisciplina.disciplina',
                'decisaoOrigem',
                'reversoes',
            ])
            ->orderByDesc('sequencia')
            ->orderByDesc('created_at')
            ->get()
            ->filter(function (ConselhoNotaDecisao $decisao) use (
                $periodosPublicados,
                $user,
            ) {
                $periodos = $periodosPublicados->get(
                    (string) $decisao->turma_disciplina_professor_id,
                    [],
                );

                return in_array((int) $decisao->periodo, $periodos, true)
                    && Gate::forUser($user)->allows(
                        'conselhoNotas.view',
                        $decisao,
                    );
            })
            ->values();

        // A última decisão é determinada por nota e campo,
        // incluindo os registos de reversão.
        $ultimasDecisoesPorCampo = $decisoesRegistadas
            ->groupBy(
                fn(ConselhoNotaDecisao $decisao) =>
                    $decisao->nota_id . '|' . $decisao->campo,
            )
            ->map(
                fn($grupo) => (string) $grupo->first()->getKey(),
            );

        $decisoes = $decisoesRegistadas
            ->map(fn(ConselhoNotaDecisao $decisao) => [
                'id' => $decisao->id,
                'nota_id' => $decisao->nota_id,
                'turma_aluno_id' => $decisao->turma_aluno_id,
                'aluno' => $decisao->turmaAluno
                    ?->aluno
                    ?->inscricao
                    ?->candidato
                    ?->nome
                    ?? $decisao->nota
                        ?->turmaAluno
                        ?->aluno
                        ?->inscricao
                        ?->candidato
                        ?->nome
                        ?? 'Aluno sem nome',
                'disciplina' => $decisao->turmaDisciplinaProfessor
                    ?->classeTurnoDisciplina
                    ?->disciplina
                    ?->nome,
                'turma_disciplina_professor_id' => $decisao->turma_disciplina_professor_id,
                'periodo' => (int) $decisao->periodo,
                'campo' => $decisao->campo,
                'valor_anterior' => $decisao->valor_anterior,
                'valor_aprovado' => $decisao->valor_aprovado,
                'motivo' => $decisao->motivo,
                'tipo' => $decisao->tipo,
                'decisao_origem_id' => $decisao->decisao_origem_id,
                'foi_revertida' => $decisao->reversoes->isNotEmpty(),
                'pode_reverter' => $decisao->tipo === 'alteracao'
                    && $decisao->reversoes->isEmpty()
                    && ($ultimasDecisoesPorCampo->get(
                        $decisao->nota_id . '|' . $decisao->campo,
                    ) === (string) $decisao->getKey()),
                'responsavel' => $decisao->user?->name,
                'created_at' => $decisao->created_at,
            ])
            ->values();

        $disciplinas = $tdps
            ->map(fn(TurmaDisciplinaProfessor $tdp) => [
                'id' => $tdp->id,
                'disciplina_id' => $tdp->classeTurnoDisciplina?->disciplina?->id,
                'nome' => $tdp->classeTurnoDisciplina?->disciplina?->nome
                    ?? 'Disciplina',
                'periodos' => $periodosPublicados->get((string) $tdp->id, []),
            ])
            ->values();

        return Inertia::render('tenant/conselho-notas/turmas/gestao', [
            'turma' => [
                'id' => $turma->id,
                'nome' => $turma->nome,
                'classe' => $turma->cursoClasseTurno?->cursoClasse?->classe?->nome,
                'turno' => $turma->cursoClasseTurno?->turno?->nome,
                'curso' => $turma->cursoClasseTurno
                    ?->cursoClasse
                    ?->cursoTutelado
                    ?->instituicaoCurso
                    ?->curso
                    ?->nome,
            ],
            'disciplinas' => $disciplinas,
            'notas' => $notas,
            'decisoes' => $decisoes,
        ]);
    }

    /**
     * Regista uma alteração de nota através do serviço de domínio.
     *
     * A decisão é registada imediatamente e permanece imutável.
     */
    public function alterar(
        Request $request,
        Turma $turma,
        Nota $nota,
        ConselhoNotaService $service,
        TenantAuditLogger $auditLogger,
    ): RedirectResponse {
        $this->authorize('conselhoNotas.viewAny');

        $user = Auth::guard('tenant')->user();

        [$tdps, $periodosPublicados] = $this->obterDisciplinasAutorizadas(
            $turma,
            $user,
        );

        $this->validarNotaElegivel(
            $nota,
            $turma,
            $tdps,
            $periodosPublicados,
        );

        $dados = $request->validate([
            'alteracoes' => ['required', 'array', 'min:1'],
            'motivo' => ['required', 'string', 'min:5', 'max:5000'],
        ]);

        DB::transaction(function () use (
            $request,
            $user,
            $turma,
            $nota,
            $service,
            $auditLogger,
            $dados,
        ): void {
            $decisoes = $service->alterarNota(
                $nota,
                $dados['alteracoes'],
                $dados['motivo'],
                $user,
            );

            $primeiraDecisao = $decisoes->first();

            if (!$primeiraDecisao) {
                throw new \RuntimeException(
                    'O serviço não devolveu decisões para a alteração.'
                );
            }

            $changes = [];

            foreach ($decisoes as $decisao) {
                $changes[$decisao->campo] = [
                    'before' => $decisao->valor_anterior['valor'] ?? null,
                    'after' => $decisao->valor_aprovado['valor'] ?? null,
                ];
            }

            $changes['motivo'] = [
                'before' => null,
                'after' => $dados['motivo'],
            ];

            $changes['operacao_id'] = [
                'before' => null,
                'after' => $primeiraDecisao->operacao_id,
            ];

            $changes['decisoes_ids'] = [
                'before' => null,
                'after' => implode(', ', $decisoes->modelKeys()),
            ];

            $changes['periodo'] = [
                'before' => null,
                'after' => $primeiraDecisao->periodo,
            ];

            $changes['turma_aluno_id'] = [
                'before' => null,
                'after' => $primeiraDecisao->turma_aluno_id,
            ];

            $changes['turma_disciplina_professor_id'] = [
                'before' => null,
                'after' => $primeiraDecisao->turma_disciplina_professor_id,
            ];

            $nota->loadMissing(
                'turmaDisciplinaProfessor.classeTurnoDisciplina.disciplina'
            );

            $disciplina = $nota->turmaDisciplinaProfessor
                ?->classeTurnoDisciplina
                ?->disciplina
                ?->nome ?? 'Disciplina não identificada';

            $subjectLabel = sprintf(
                'Nota %s — Aluno #%s — Turma %s — Disciplina %s — Período %s',
                $nota->id,
                $nota->turma_aluno_id,
                $turma->nome,
                $disciplina,
                $primeiraDecisao->periodo,
            );

            $auditLogger->record(
                $request,
                $user,
                AuditEvent::ACTION_COUNCIL_NOTES_UPDATED,
                $nota,
                $subjectLabel,
                $changes,
            );
        }, 3);

        return back()->with(
            'success',
            'Alteração registada com sucesso.',
        );
    }

    /**
     * Regista uma reversão como nova decisão imutável.
     * Não altera nem elimina a decisão original.
     */
    public function reverter(
        Request $request,
        Turma $turma,
        ConselhoNotaDecisao $decisao,
        ConselhoNotaService $service,
        TenantAuditLogger $auditLogger,
    ): RedirectResponse {
        $this->authorize('conselhoNotas.viewAny');

        $user = Auth::guard('tenant')->user();

        [$tdps, $periodosPublicados] = $this->obterDisciplinasAutorizadas(
            $turma,
            $user,
        );

        abort_unless(
            $tdps->contains(
                fn(TurmaDisciplinaProfessor $tdp) => (string) $tdp->id
                    === (string) $decisao->turma_disciplina_professor_id,
            ),
            404,
        );

        $nota = $decisao->nota;

        abort_unless($nota, 404);

        $this->validarNotaElegivel(
            $nota,
            $turma,
            $tdps,
            $periodosPublicados,
        );

        Gate::forUser($user)->authorize(
            'conselhoNotas.view',
            $decisao,
        );

        $dados = $request->validate([
            'motivo' => ['required', 'string', 'min:5', 'max:5000'],
        ]);

        DB::transaction(function () use (
            $request,
            $user,
            $turma,
            $nota,
            $decisao,
            $service,
            $auditLogger,
            $dados,
        ): void {
            $reversao = $service->reverterDecisao(
                $decisao->id,
                $dados['motivo'],
                $user,
            );

            $changes = [
                $reversao->campo => [
                    'before' => $reversao->valor_anterior['valor'] ?? null,
                    'after' => $reversao->valor_aprovado['valor'] ?? null,
                ],
                'motivo' => [
                    'before' => null,
                    'after' => $dados['motivo'],
                ],
                'decisao_origem_id' => [
                    'before' => null,
                    'after' => $decisao->id,
                ],
                'decisao_reversao_id' => [
                    'before' => null,
                    'after' => $reversao->id,
                ],
                'operacao_id' => [
                    'before' => null,
                    'after' => $reversao->operacao_id,
                ],
                'periodo' => [
                    'before' => null,
                    'after' => $reversao->periodo,
                ],
                'turma_aluno_id' => [
                    'before' => null,
                    'after' => $reversao->turma_aluno_id,
                ],
                'turma_disciplina_professor_id' => [
                    'before' => null,
                    'after' => $reversao->turma_disciplina_professor_id,
                ],
            ];

            $nota->loadMissing(
                'turmaDisciplinaProfessor.classeTurnoDisciplina.disciplina'
            );

            $disciplina = $nota->turmaDisciplinaProfessor
                ?->classeTurnoDisciplina
                ?->disciplina
                ?->nome ?? 'Disciplina não identificada';

            $subjectLabel = sprintf(
                'Nota %s — Aluno #%s — Turma %s — Disciplina %s — Período %s',
                $nota->id,
                $nota->turma_aluno_id,
                $turma->nome,
                $disciplina,
                $reversao->periodo,
            );

            $auditLogger->record(
                $request,
                $user,
                AuditEvent::ACTION_COUNCIL_NOTES_REVERSED,
                $nota,
                $subjectLabel,
                $changes,
            );
        }, 3);

        return back()->with(
            'success',
            'Reversão registada com sucesso.',
        );
    }

    /**
     * Obtém as disciplinas da turma dentro do âmbito autorizado
     * e os períodos que possuem pauta finalizada ou expirada.
     *
     * @return array{0: \Illuminate\Database\Eloquent\Collection, 1: \Illuminate\Support\Collection}
     */
    private function obterDisciplinasAutorizadas(
        Turma $turma,
        User $user,
    ): array {
        $isDirector = $user->hasRole('Director')
            || $user->hasRole('Subdirector');

        $isCoordinator = $user->hasRole('Coordenador');

        $query = TurmaDisciplinaProfessor::query()
            ->where('turma_id', $turma->id)
            ->with([
                'classeTurnoDisciplina.disciplina',
                'pautaStatuses' => fn($builder) => $builder
                    ->whereIn('status', ['finalizada', 'expirada']),
            ])
            ->whereHas(
                'pautaStatuses',
                fn(Builder $builder) => $builder
                    ->whereIn('status', ['finalizada', 'expirada']),
            );

        if ($isDirector) {
            $query->whereHas(
                'turma.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso',
                fn(Builder $builder) => $builder->where(
                    'instituicao_id',
                    $user->instituicao_id,
                ),
            );
        } elseif ($isCoordinator) {
            $professorId = $user->professor?->id;

            abort_unless($professorId, 404);

            $query->whereHas(
                'turma.cursoClasseTurno.cursoClasse.cursoTutelado.professores',
                fn(Builder $builder) => $builder
                    ->where('professores.id', $professorId)
                    ->where('curso_tutelado_professor.coordenador', true),
            );
        } else {
            abort(404);
        }

        $tdps = $query->get();

        abort_unless($tdps->isNotEmpty(), 404);

        $periodosPublicados = $tdps->mapWithKeys(
            fn(TurmaDisciplinaProfessor $tdp) => [
                (string) $tdp->id => $tdp->pautaStatuses
                    ->pluck('periodo')
                    ->map(fn($periodo) => (int) $periodo)
                    ->unique()
                    ->values()
                    ->all(),
            ],
        );

        return [$tdps, $periodosPublicados];
    }

    /**
     * Confirma que a nota pertence à turma, a um aluno elegível,
     * a uma disciplina autorizada e a um período publicado.
     */
    private function validarNotaElegivel(
        Nota $nota,
        Turma $turma,
        $tdps,
        $periodosPublicados,
    ): void {
        $nota->loadMissing([
            'turmaAluno.aluno.inscricao',
            'turmaDisciplinaProfessor',
        ]);

        $turmaAluno = $nota->turmaAluno;

        abort_unless(
            $turmaAluno
                && (string) $turmaAluno->turma_id === (string) $turma->id
                && $turmaAluno->situacao === 'activo'
                && $turmaAluno->activo,
            404,
        );

        $inscricao = $turmaAluno->aluno?->inscricao;

        abort_unless(
            $inscricao && $inscricao->status !== 'cancelado',
            404,
        );

        $tdpId = (string) $nota->turma_disciplina_professor_id;

        abort_unless(
            $tdps->contains(
                fn(TurmaDisciplinaProfessor $tdp) => (string) $tdp->id === $tdpId,
            ),
            404,
        );

        abort_unless(! $nota->is_rascunho, 404);

        $periodos = $periodosPublicados->get($tdpId, []);

        abort_unless(
            in_array((int) $nota->periodo, $periodos, true),
            404,
        );
    }
}
