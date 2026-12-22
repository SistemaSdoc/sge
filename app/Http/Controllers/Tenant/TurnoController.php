<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\Tenant\Turno\CreateTurno;
use App\Actions\Tenant\Turno\DeleteTurno;
use App\Actions\Tenant\Turno\UpdateTurno;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\Turno\StoreTurnoRequest;
use App\Http\Requests\Tenant\Turno\UpdateTurnoRequest;
use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\Turno;
use App\Models\Tenant\User;
use App\Services\Tenant\TenantAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class TurnoController extends Controller
{
    public function __construct(
        private readonly CreateTurno $createTurno,
        private readonly UpdateTurno $updateTurno,
        private readonly DeleteTurno $deleteTurno,
    ) {
        $this->authorizeResource(Turno::class, 'turno');
    }

    /**
     * Mostra a lista de turnos.
     */
    public function index(Request $request)
    {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        $turnos = Turno::select(['id', 'nome', 'created_at'])
            ->search($request->string('search')->toString())
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString()
            ->through(function (Turno $turno) use ($user) {
                return [
                    'id' => $turno->id,
                    'nome' => $turno->nome,
                    'can' => [
                        'view' => $user->can('view', $turno),
                        'edit' => $user->can('update', $turno),
                        'delete' => $user->can('delete', $turno),
                    ],
                ];
            });

        return Inertia::render('tenant/turnos/index', [
            'turnos' => $turnos,
            'filters' => $request->only('search'),
            'can' => [
                'create' => $user->can('create', Turno::class),
            ],
        ]);
    }

    /**
     * Mostra o formulário para criar um novo turno.
     */
    public function create()
    {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        return Inertia::render('tenant/turnos/create', [
            'can' => [
                'create' => $user->can('create', Turno::class),
            ],
        ]);
    }

    /**
     * Guarda um novo turno no tenant actual.
     */
    public function store(StoreTurnoRequest $request, TenantAuditLogger $auditLogger)
    {
        $turno = $this->createTurno->handle($request->validated());
        $auditLogger->record(
            $request,
            Auth::guard('tenant')->user(),
            AuditEvent::ACTION_STRUCTURE_CREATED,
            $turno,
            $turno->nome,
            [],
        );

        return to_route('tenant.dashboard.turnos.index')->with('toast', [
            'type' => 'success',
            'message' => 'Turno criado com sucesso!',
        ]);
    }

    /**
     * Mostra os dados de um turno específico.
     */
    public function show(Turno $turno)
    {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        return Inertia::render('tenant/turnos/show', [
            'turno' => $turno,
            'can' => [
                'view' => $user->can('view', $turno),
                'edit' => $user->can('update', $turno),
                'delete' => $user->can('delete', $turno),
            ],
        ]);
    }

    /**
     * Mostra o formulário para editar um turno específico.
     */
    public function edit(Turno $turno)
    {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        return Inertia::render('tenant/turnos/edit', [
            'turno' => $turno,
            'can' => [
                'edit' => $user->can('update', $turno),
            ],
        ]);
    }

    /**
     * Actualiza um turno específico.
     */
    public function update(
        UpdateTurnoRequest $request,
        Turno $turno,
        TenantAuditLogger $auditLogger,
    ) {
        $before = $turno->nome;
        $this->updateTurno->handle($turno, $request->validated());
        $auditLogger->record(
            $request,
            Auth::guard('tenant')->user(),
            AuditEvent::ACTION_STRUCTURE_UPDATED,
            $turno,
            $turno->nome,
            ['nome' => ['before' => $before, 'after' => $turno->nome]],
        );

        return to_route('tenant.dashboard.turnos.index')->with('toast', [
            'type' => 'success',
            'message' => 'Turno atualizado com sucesso!',
        ]);
    }

    /**
     * Remove um turno específico.
     */
    public function destroy(Request $request, Turno $turno, TenantAuditLogger $auditLogger)
    {
        $this->deleteTurno->handle($turno);
        $auditLogger->record(
            $request,
            Auth::guard('tenant')->user(),
            AuditEvent::ACTION_STRUCTURE_DELETED,
            $turno,
            $turno->nome,
            [],
        );

        return to_route('tenant.dashboard.turnos.index')->with('toast', [
            'type' => 'success',
            'message' => 'Turno excluído com sucesso!',
        ]);
    }
}
