<?php

namespace App\Http\Controllers\Tenant\Pap;

use App\Actions\Tenant\ElementoGrupoPap\AddElementosGrupoPap;
use App\Actions\Tenant\ElementoGrupoPap\AssignNotaElementoGrupoPap;
use App\Actions\Tenant\ElementoGrupoPap\DeleteElementoGrupoPap;
use App\Actions\Tenant\ElementoGrupoPap\PrepareElementoGrupoPapForm;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\ElementosGrupoPap\ActualizarNotaRequest;
use App\Http\Requests\Tenant\ElementosGrupoPap\StoreRequest;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\ElementoGrupoPap;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\Turma;
use App\Services\Tenant\Pap\Consultas\PrepararGrupoPapDetalhePageService;
use App\Traits\NotificaGrupoPap;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ElementoGrupoPapController extends Controller
{
    use NotificaGrupoPap;

    public function __construct(
        private readonly PrepareElementoGrupoPapForm $prepareElementoGrupoPapForm,
        private readonly AddElementosGrupoPap $addElementosGrupoPap,
        private readonly DeleteElementoGrupoPap $deleteElementoGrupoPap,
        private readonly AssignNotaElementoGrupoPap $assignNotaElementoGrupoPap,
        private readonly PrepararGrupoPapDetalhePageService $prepararGrupoPapDetalhePageService,
    ) {}

    /**
     * Mostra a lista de elementos para um grupo da PAP.
     */
    public function index(Request $request, GrupoPap $grupoPap): Response
    {
        return Inertia::render(
            'tenant/cursos-tutelados/classes/turnos/turmas/pap/elementos/index',
            $this->prepararGrupoPapDetalhePageService->preparar($grupoPap, $request),
        );
    }

    /**
     * Mostra o formulário para adicionar um novo elemento a um grupo da PAP.
     */
    public function create(
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap
    ) {
        $this->authorize('create', ElementoGrupoPap::class);

        $alunos = $this->prepareElementoGrupoPapForm->handle($turma, $grupoPap);

        return Inertia::render('tenant/cursos-tutelados/classes/turnos/turmas/pap/elementos/create', [
            'instituicao' => $instituicao->only('id'),
            'cursoTutelado' => $cursoTutelado->only('id'),
            'cursoClasse' => $cursoClasse->only('id'),
            'cursoClasseTurno' => $cursoClasseTurno->only('id'),
            'turma' => $turma->only('id'),
            'grupoPap' => $grupoPap->only('id', 'nome_grupo'),
            'alunos' => $alunos,
        ]);
    }

    /**
     * Adiciona um novo elemento a um grupo da PAP.
     */
    public function store(
        StoreRequest $request,
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap
    ) {
        $this->authorize('create', ElementoGrupoPap::class);

        $validated = $request->validated();

        $this->addElementosGrupoPap->handle($grupoPap, $validated);

        $this->notificarAlunosAdicionadosAoGrupo($grupoPap, $validated['alunos']);

        return to_route('tenant.dashboard.pap.grupos.integrantes', ['grupoPap' => $grupoPap]);
    }

    /**
     * Mostra o formulário para editar os dados de um elemento de um grupo da PAP.
     */
    public function edit(
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
        ElementoGrupoPap $elementoGrupoPap
    ) {
        //
    }

    /**
     * Remove o elemento de um grupo da PAP.
     */
    public function destroy(
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
        ElementoGrupoPap $elementoGrupoPap
    ) {
        $this->authorize('delete', $elementoGrupoPap);

        abort_unless($grupoPap->elementos()->whereKey($elementoGrupoPap->getKey())->exists(), 404);

        // Guardar antes de apagar — após delete o aluno já não é acessível
        $aluno = $elementoGrupoPap->aluno;

        $this->deleteElementoGrupoPap->handle($elementoGrupoPap);

        if ($aluno !== null) {
            $this->notificarAlunoRemovidoDoGrupo($grupoPap, $aluno);
        }

        return to_route('tenant.dashboard.pap.grupos.integrantes', ['grupoPap' => $grupoPap]);
    }

    /**
     * Actualiza a nota de um elemento do grupo da PAP.
     */
    public function actualizarNota(
        ActualizarNotaRequest $request,
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
        ElementoGrupoPap $elementoGrupoPap
    ) {
        $this->authorize('atualizarNota', $elementoGrupoPap);

        $this->assignNotaElementoGrupoPap->handle(
            $grupoPap,
            $elementoGrupoPap,
            $request->validated(),
        );

        return to_route('tenant.dashboard.pap.grupos.integrantes', ['grupoPap' => $grupoPap]);
    }
}
