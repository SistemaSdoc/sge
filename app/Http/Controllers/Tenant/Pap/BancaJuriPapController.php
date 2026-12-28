<?php

namespace App\Http\Controllers\Tenant\Pap;

use App\Actions\Tenant\BancaJuriPap\CreateBancaJuriPap;
use App\Actions\Tenant\BancaJuriPap\DeleteBancaJuriPap;
use App\Actions\Tenant\BancaJuriPap\PrepareBancaJuriPapForm;
use App\Actions\Tenant\BancaJuriPap\UpdateBancaJuriPap;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\BancaJuriPap\StoreRequest;
use App\Http\Requests\Tenant\BancaJuriPap\UpdateRequest;
use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\BancaJuriPap;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\Turma;
use App\Services\Tenant\Pap\Consultas\PrepararGrupoPapDetalhePageService;
use App\Services\Tenant\TenantAuditLogger;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BancaJuriPapController extends Controller
{
    public function __construct(
        private readonly PrepareBancaJuriPapForm $prepareBancaJuriPapForm,
        private readonly CreateBancaJuriPap $createBancaJuriPap,
        private readonly UpdateBancaJuriPap $updateBancaJuriPap,
        private readonly DeleteBancaJuriPap $deleteBancaJuriPap,
        private readonly PrepararGrupoPapDetalhePageService $prepararGrupoPapDetalhePageService,
    ) {}

    /**
     * Mostra a lista da banca de júri para um grupo da PAP.
     */
    public function index(Request $request, GrupoPap $grupoPap): Response
    {
        $this->authorize('viewInGroup', [BancaJuriPap::class, $grupoPap]);

        return Inertia::render(
            'tenant/cursos-tutelados/classes/turnos/turmas/pap/banca/index',
            $this->prepararGrupoPapDetalhePageService->preparar($grupoPap, $request),
        );
    }

    /**
     * Mostra o formulário para adicionar um novo integrante da banca de júri a um grupo da PAP.
     */
    public function create(
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
    ) {
        $this->authorize('create', [BancaJuriPap::class, $grupoPap]);

        $formData = $this->prepareBancaJuriPapForm->handle(
            $turma,
            $cursoTutelado,
            $grupoPap
        );

        return Inertia::render('tenant/cursos-tutelados/classes/turnos/turmas/pap/banca/create', [
            'instituicao' => $instituicao->only('id'),
            'cursoTutelado' => $cursoTutelado->only('id'),
            'cursoClasse' => $cursoClasse->only('id'),
            'cursoClasseTurno' => $cursoClasseTurno->only('id'),
            'turma' => $turma->only('id'),
            'grupoPap' => $grupoPap->only('id', 'nome_grupo'),
            ...$formData,
        ]);
    }

    /**
     * Adiciona um novo integrante da banca de júri a um grupo da PAP.
     */
    public function store(
        StoreRequest $request,
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
        TenantAuditLogger $auditLogger,
    ) {
        $this->authorize('create', [BancaJuriPap::class, $grupoPap]);

        $banca = $this->createBancaJuriPap->handle($grupoPap, $request->validated());
        $auditLogger->record(
            $request,
            $request->user(),
            AuditEvent::ACTION_PAP_JURY_MEMBER_ADDED,
            $banca,
            'Membro da banca PAP',
            [
                'professor_id' => $banca->professor_id,
                'funcao' => $banca->funcao,
            ],
        );

        return to_route('tenant.dashboard.pap.grupos.banca', ['grupoPap' => $grupoPap]);
    }

    /**
     * Mostra o formulário para editar um integrante da banca de júri.
     */
    public function edit(
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
        BancaJuriPap $bancaJuriPap,
    ) {
        $this->authorize('update', $bancaJuriPap);

        $formData = $this->prepareBancaJuriPapForm->handle(
            $turma,
            $cursoTutelado,
            $grupoPap,
            $bancaJuriPap
        );

        return Inertia::render('tenant/cursos-tutelados/classes/turnos/turmas/pap/banca/edit', [
            'instituicao' => $instituicao->only('id'),
            'cursoTutelado' => $cursoTutelado->only('id'),
            'cursoClasse' => $cursoClasse->only('id'),
            'cursoClasseTurno' => $cursoClasseTurno->only('id'),
            'turma' => $turma->only('id'),
            'grupoPap' => $grupoPap->only('id', 'nome_grupo'),
            'bancaJuriPap' => $bancaJuriPap->only('id', 'professor_id', 'funcao'),
            ...$formData,
        ]);
    }

    /**
     * Actualiza um integrante da banca de júri.
     */
    public function update(
        UpdateRequest $request,
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
        BancaJuriPap $bancaJuriPap,
        TenantAuditLogger $auditLogger,
    ) {
        $this->authorize('update', $bancaJuriPap);

        $before = $bancaJuriPap->only(['professor_id', 'funcao']);
        $this->updateBancaJuriPap->handle($bancaJuriPap, $request->validated());
        $auditLogger->record(
            $request,
            $request->user(),
            AuditEvent::ACTION_PAP_JURY_MEMBER_UPDATED,
            $bancaJuriPap,
            'Membro da banca PAP',
            ['before' => $before, 'after' => $bancaJuriPap->only(['professor_id', 'funcao'])],
        );

        return to_route('tenant.dashboard.pap.grupos.banca', ['grupoPap' => $grupoPap])->with('toast', [
            'type' => 'success',
            'message' => 'Membro da banca actualizado com sucesso!',
        ]);
    }

    /**
     * Remove o elemento de um grupo da PAP.
     */
    public function destroy(
        Request $request,
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
        BancaJuriPap $bancaJuriPap,
        TenantAuditLogger $auditLogger,
    ) {
        $this->authorize('delete', $bancaJuriPap);

        $this->deleteBancaJuriPap->handle($bancaJuriPap);
        $auditLogger->record(
            $request,
            $request->user(),
            AuditEvent::ACTION_PAP_JURY_MEMBER_REMOVED,
            $bancaJuriPap,
            'Membro da banca PAP',
            [],
        );

        return to_route('tenant.dashboard.pap.grupos.banca', ['grupoPap' => $grupoPap]);
    }
}
