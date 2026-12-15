<?php

namespace App\Http\Controllers\Tenant\Pap;

use App\Actions\Tenant\Pap\Tema\DefinirTemaPap;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\Pap\Aprovacao\ActualizarTemaPapPelaCoordenacaoRequest;
use App\Http\Requests\Tenant\Pap\Tema\DefinirTemaPapRequest;
use App\Http\Resources\Tenant\Pap\Tema\TemaPapCriacaoResource;
use App\Http\Resources\Tenant\Pap\Tema\TemaPapRevisaoResource;
use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\TemaPapRevisao;
use App\Models\Tenant\Turma;
use App\Models\Tenant\User;
use App\Services\Tenant\Pap\Consultas\PrepararFormularioTemaPapService;
use App\Services\Tenant\Pap\Consultas\PrepararGrupoPapDetalhePageService;
use App\Services\Tenant\Pap\Tema\TemaPapUnicidadeService;
use App\Services\Tenant\TenantAuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TemaPapController extends Controller
{
    /**
     * Recebe o serviço de unicidade das propostas de tema.
     */
    public function __construct(
        private readonly TemaPapUnicidadeService $temaPapUnicidadeService,
        private readonly PrepararFormularioTemaPapService $prepararFormularioTemaPapService,
        private readonly PrepararGrupoPapDetalhePageService $prepararGrupoPapDetalhePageService,
        private readonly DefinirTemaPap $definirTemaPap,
    ) {}

    /**
     * Apresenta a página de tema do grupo PAP.
     */
    public function index(Request $request, GrupoPap $grupoPap): Response
    {
        $props = $this->prepararGrupoPapDetalhePageService->preparar($grupoPap, $request);
        /** @var User|null $utilizador */
        $utilizador = Auth::guard('tenant')->user();
        $estadosVisiveis = match (true) {
            $utilizador !== null
                && $utilizador->can('solicitarMelhoria', $grupoPap) => [
                    TemaPapRevisao::ESTADO_AGUARDA_VALIDACAO,
                ],
            $utilizador !== null
                && $utilizador->can('verCorrecoesComoTutor', $grupoPap) => [
                    TemaPapRevisao::ESTADO_AGUARDA_CORRECAO,
                ],
            $utilizador !== null
                && $utilizador->hasRole('Aluno')
                && $utilizador->can('corrigirTema', $grupoPap) => [
                    TemaPapRevisao::ESTADO_AGUARDA_CORRECAO,
                ],
            default => [],
        };
        $revisaoActual = $estadosVisiveis === []
            ? null
            : $grupoPap->revisoesTema()
                ->whereIn('estado', $estadosVisiveis)
                ->with('correcoes')
                ->orderByDesc('numero')
                ->first();
        $props['correcoesTema'] = $revisaoActual
            ? [(new TemaPapRevisaoResource($revisaoActual))->resolve($request)]
            : [];

        return Inertia::render(
            'tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/index',
            $props,
        );
    }

    /**
     * Apresenta o formulário para definir a proposta de tema do grupo.
     */
    public function create(
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
    ) {
        Gate::forUser(Auth::guard('tenant')->user())->authorize('definirTema', $grupoPap);

        $cursoTuteladoDoGrupo = $grupoPap->turma?->cursoClasseTurno?->cursoClasse?->cursoTutelado;

        abort_unless($cursoTuteladoDoGrupo?->is($cursoTutelado), 404);

        $anoLectivoId = $turma->ano_lectivo_id;

        $professores = $this->prepararFormularioTemaPapService
            ->professoresParaTema((string) $cursoTutelado->getKey());

        $titulosUsados = $this->temaPapUnicidadeService->titulosUsadosNoTurno(
            (string) $cursoTuteladoDoGrupo->getKey(),
            (string) $anoLectivoId,
            (string) $cursoClasseTurno->getKey(),
            (string) $grupoPap->getKey(),
        );

        $sugestoesTemas = collect($cursoTuteladoDoGrupo->resolverSugestoesTemas())
            ->filter(fn ($sugestao) => (bool) data_get($sugestao, 'ativo', true))
            ->reject(fn ($sugestao) => $titulosUsados->contains(
                $this->temaPapUnicidadeService->normalizarTitulo((string) data_get($sugestao, 'titulo'))
            ))
            ->values();

        return Inertia::render('tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/create', [
            'instituicao' => $instituicao->only('id', 'nome'),
            'cursoTutelado' => $cursoTutelado->only('id'),
            'cursoClasse' => $cursoClasse->only('id'),
            'cursoClasseTurno' => $cursoClasseTurno->only('id'),
            'turma' => $turma->only('id', 'nome'),
            'anoLectivoId' => $anoLectivoId,
            'grupoPap' => $grupoPap->only('id'),
            'form' => new TemaPapCriacaoResource((object) [
                'professores' => $professores,
                'sugestoes_temas' => $sugestoesTemas,
            ]),
        ]);
    }

    /**
     * Guarda a proposta de tema e notifica os seus destinatários.
     */
    public function store(
        DefinirTemaPapRequest $request,
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
        TenantAuditLogger $auditLogger,
    ) {
        Gate::forUser(Auth::guard('tenant')->user())->authorize('definirTema', $grupoPap);

        $cursoTuteladoDoGrupo = $grupoPap->turma?->cursoClasseTurno?->cursoClasse?->cursoTutelado;

        abort_unless($cursoTuteladoDoGrupo?->is($cursoTutelado), 404);

        $validated = $request->validated();

        if ($validated['origem_tema'] === 'sugerido') {
            $sugestaoEscolhida = collect($cursoTuteladoDoGrupo->resolverSugestoesTemas())->first(
                fn ($sugestao) => (string) data_get($sugestao, 'id') === $validated['tema_sugerido_id']
            );
            $validated['tema_grupo'] = data_get($sugestaoEscolhida, 'titulo');
        }

        $campoTema = $validated['origem_tema'] === 'sugerido' ? 'tema_sugerido_id' : 'tema_grupo';

        unset($validated['origem_tema'], $validated['tema_sugerido_id']);

        $this->definirTemaPap->handle($grupoPap, $validated, $campoTema);
        $auditLogger->record(
            $request,
            Auth::guard('tenant')->user(),
            AuditEvent::ACTION_PAP_THEME_SUBMITTED,
            $grupoPap,
            'Tema PAP',
            ['status_aprovacao' => $grupoPap->fresh()->status_aprovacao],
        );

        return to_route('tenant.dashboard.instituicoes.cursos-tutelados.classes.turnos.turmas.pap.show', [
            'instituicao' => $instituicao->id,
            'cursoTutelado' => $cursoTutelado->id,
            'cursoClasse' => $cursoClasse->id,
            'cursoClasseTurno' => $cursoClasseTurno->id,
            'turma' => $turma->id,
            'grupoPap' => $grupoPap->id,
        ])->with('toast', [
            'type' => 'success',
            'message' => 'Proposta do grupo PAP criada com sucesso!',
        ]);
    }

    /**
     * Apresenta o formulário para corrigir um tema com melhorias pedidas.
     */
    public function edit(GrupoPap $grupoPap): Response
    {
        Gate::forUser(Auth::guard('tenant')->user())->authorize('atualizarTema', $grupoPap);

        $grupoPap->load([
            'turma.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso',
            'professor.user',
        ]);

        $turma = $grupoPap->turma;
        $cursoClasseTurno = $turma?->cursoClasseTurno;
        $cursoClasse = $cursoClasseTurno?->cursoClasse;
        $cursoTutelado = $cursoClasse?->cursoTutelado;
        $instituicao = $cursoTutelado?->instituicaoCurso?->instituicao_id;

        abort_unless(
            $turma && $cursoClasseTurno && $cursoClasse && $cursoTutelado && $instituicao,
            404,
        );

        return Inertia::render('tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/edit', [
            'grupoPap' => $grupoPap,
            'routeContext' => 'instituicao',
            'routeParams' => [
                'instituicao' => $instituicao,
                'cursoTutelado' => $cursoTutelado->id,
                'cursoClasse' => $cursoClasse->id,
                'cursoClasseTurno' => $cursoClasseTurno->id,
                'turma' => $turma->id,
                'grupoPap' => $grupoPap->id,
            ],
        ]);
    }

    /**
     * Actualiza o tema depois de uma melhoria solicitada.
     */
    public function update(
        ActualizarTemaPapPelaCoordenacaoRequest $request,
        GrupoPap $grupoPap,
        TenantAuditLogger $auditLogger,
    ): RedirectResponse {
        Gate::forUser(Auth::guard('tenant')->user())->authorize('atualizarTema', $grupoPap);

        $validated = $request->validated();

        $grupoPap->loadMissing(
            'turma.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso',
        );

        $turma = $grupoPap->turma;
        $cursoClasseTurno = $turma?->cursoClasseTurno;
        $cursoClasse = $cursoClasseTurno?->cursoClasse;
        $cursoTutelado = $cursoClasse?->cursoTutelado;
        $instituicao = $cursoTutelado?->instituicaoCurso?->instituicao_id;

        abort_unless(
            $turma && $cursoClasseTurno && $cursoClasse && $cursoTutelado && $instituicao,
            404,
        );

        $this->temaPapUnicidadeService->validarUnicidade(
            $validated,
            (string) $cursoTutelado->getKey(),
            (string) $turma?->ano_lectivo_id,
            (string) $turma?->curso_classe_turno_id,
            (string) $grupoPap->getKey(),
        );

        $grupoPap->update($validated);
        $auditLogger->record(
            $request,
            Auth::guard('tenant')->user(),
            AuditEvent::ACTION_PAP_THEME_UPDATED,
            $grupoPap,
            'Tema PAP',
            ['status_aprovacao' => $grupoPap->status_aprovacao],
        );

        return to_route('tenant.dashboard.instituicoes.cursos-tutelados.classes.turnos.turmas.pap.show', [
            'instituicao' => $instituicao,
            'cursoTutelado' => $cursoTutelado->id,
            'cursoClasse' => $cursoClasse->id,
            'cursoClasseTurno' => $cursoClasseTurno->id,
            'turma' => $turma->id,
            'grupoPap' => $grupoPap->id,
        ])->with('success', 'Tema atualizado com sucesso.');
    }
}
