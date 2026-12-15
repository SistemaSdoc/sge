<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\AvisoRequest;
use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\Aviso;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\User;
use App\Services\Tenant\TenantAuditLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class AvisoController extends Controller
{
    // GET /api/avisos — painel admin
    public function index(Request $request)
    {
        $this->authorize('viewAny', Aviso::class);

        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        $instituicaoId = $user?->instituicaoFiltro();

        $avisos = Aviso::when(
            $instituicaoId,
            fn ($q) => $q->where('instituicao_id', $instituicaoId)
        )
            ->search($request->string('search')->toString())
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        $avisos->getCollection()->transform(function ($aviso) use ($user) {
            return [
                ...$aviso->toArray(),
                'can' => [
                    'update' => $user->can('update', $aviso),
                    'delete' => $user->can('delete', $aviso),
                ],
            ];
        });

        return Inertia::render('tenant/avisos/index', [
            'avisos' => $avisos,
            'filters' => $request->only('search'),
            'can' => [
                'create' => $user->can('create', Aviso::class),
            ],
        ]);
    }

    public function create()
    {
        $this->authorize('create', Aviso::class);

        return Inertia::render('tenant/avisos/create');
    }

    // POST /api/avisos
    public function store(AvisoRequest $request, TenantAuditLogger $auditLogger)
    {
        $this->authorize('create', Aviso::class);

        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        $aviso = Aviso::create([
            'titulo' => $request->titulo,
            'descricao' => $request->descricao,
            'tipo' => $request->tipo,
            'data' => $request->data,
            'ativo' => $request->ativo ?? true,
            'instituicao_id' => $user->instituicao_id,
            'destinatario' => $request->destinatario,
        ]);

        $auditLogger->record(
            $request,
            $user,
            AuditEvent::ACTION_ANNOUNCEMENT_CREATED,
            $aviso,
            'Aviso',
            [
                'tipo' => $aviso->tipo,
                'data' => $aviso->data?->toDateString(),
                'ativo' => $aviso->ativo,
                'destinatario' => $aviso->destinatario,
            ],
        );

        return to_route('tenant.dashboard.avisos.index')->with('toast', [
            'type' => 'success',
            'message' => 'Aviso criado com sucesso!',
        ]);

    }

    // POST /api/avisos
    public function show(Aviso $aviso)
    {
        $this->authorize('view', $aviso);

        return Inertia::render('tenant/avisos.show', [
            'aviso' => $aviso,
        ]);
    }

    public function edit(Aviso $aviso)
    {
        $this->authorize('update', $aviso);

        return Inertia::render('tenant/avisos/edit', [
            'aviso' => $aviso,
        ]);
    }

    // PUT /api/avisos/{aviso}
    public function update(Request $request, Aviso $aviso, TenantAuditLogger $auditLogger)
    {
        $this->authorize('update', $aviso);

        $request->validate([
            'titulo' => 'required|string|max:255',
            'descricao' => 'nullable|string',
            'tipo' => 'required|in:aviso,evento,urgente',
            'data' => 'nullable|date',
            'ativo' => 'boolean',
            'destinatario' => 'required|in:todos,alunos,professores',
        ]);

        $before = $aviso->only(['tipo', 'data', 'ativo', 'destinatario']);
        $aviso->update($request->only('titulo', 'descricao', 'tipo', 'data', 'ativo', 'destinatario'));
        $auditLogger->record(
            $request,
            Auth::guard('tenant')->user(),
            AuditEvent::ACTION_ANNOUNCEMENT_UPDATED,
            $aviso,
            'Aviso',
            [
                'before' => $before,
                'after' => $aviso->only(['tipo', 'data', 'ativo', 'destinatario']),
            ],
        );

        return to_route('tenant.dashboard.avisos.index')->with('toast', [
            'type' => 'success',
            'message' => 'Aviso actualizado com sucesso!',
        ]);

    }

    // DELETE /api/avisos/{aviso}
    public function destroy(Request $request, Aviso $aviso, TenantAuditLogger $auditLogger)
    {
        $this->authorize('delete', $aviso);

        $aviso->delete();
        $auditLogger->record(
            $request,
            Auth::guard('tenant')->user(),
            AuditEvent::ACTION_ANNOUNCEMENT_DELETED,
            $aviso,
            'Aviso',
            [],
        );

        return to_route('tenant.dashboard.avisos.index')->with('toast', [
            'type' => 'success',
            'message' => 'Aviso removido com sucesso!',
        ]);
    }

    // GET /api/aluno/avisos — para o card do aluno
    public function indexAluno()
    {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();
        $instituicaoId = $user?->instituicaoFiltro();
        $today = Carbon::today();

        // Avisos ativos
        $avisos = Aviso::where('ativo', true)
            ->whereIn('destinatario', ['todos', 'alunos'])
            ->when(
                $instituicaoId,
                fn ($q) => $q->where('instituicao_id', $instituicaoId)
            )
            ->orderByRaw("FIELD(tipo, 'urgente', 'evento', 'aviso')")
            ->orderBy('data', 'asc')
            ->get()
            ->map(fn (Aviso $a) => [
                'id' => $a->id,
                'type' => $a->tipo,
                'titulo' => $a->titulo,
                'descricao' => $a->descricao,
                'data' => $a->data?->toISOString(),
            ]);

        // Eventos de defesa de PAP
        $eventos = GrupoPap::whereHas('turma.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso', function ($query) use ($instituicaoId) {
            if ($instituicaoId) {
                $query->where('instituicao_id', $instituicaoId);
            }
        })
            ->whereNotNull('data_defesa')
            ->whereDate('data_defesa', '>=', $today)
            ->orderBy('data_defesa')
            ->get()
            ->map(fn (GrupoPap $grupo) => [
                'id' => "pap-{$grupo->id}",
                'type' => 'evento',
                'titulo' => "Banca de Defesa - {$grupo->nome_grupo}",
                'descricao' => null,
                'data' => $grupo->data_defesa?->toISOString(),
            ]);

        // Combinar e ordenar por data
        $combined = collect($avisos)->concat($eventos)
            ->sortBy(function ($item) {
                return $item['data'] ?? now();
            })
            ->values();

        // return response()->json(['data' => $combined]);

        return Inertia::render('tenant/avisos/index', [
            'avisos' => $combined,
        ]);
    }

    // GET /api/professor/avisos — para o card do professor
    public function indexProfessor()
    {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();
        $instituicaoId = $user?->instituicaoFiltro();

        // Avisos ativos para professores
        $avisos = Aviso::where('ativo', true)
            ->whereIn('destinatario', ['todos', 'professores'])
            ->when(
                $instituicaoId,
                fn ($q) => $q->where('instituicao_id', $instituicaoId)
            )
            ->orderByRaw("FIELD(tipo, 'urgente', 'evento', 'aviso')")
            ->orderBy('data', 'asc')
            ->get()
            ->map(fn (Aviso $a) => [
                'id' => $a->id,
                'type' => $a->tipo,
                'titulo' => $a->titulo,
                'descricao' => $a->descricao,
                'data' => $a->data?->toISOString(),
            ]);

        // return response()->json(['data' => $avisos]);

        return Inertia::render('tenant/avisos/index', [
            'avisos' => $avisos,
        ]);
    }
}
