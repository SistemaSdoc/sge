<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\Tenant\User\CreateUser;
use App\Actions\Tenant\User\DeleteUser;
use App\Actions\Tenant\User\UpdateUser;
use App\Exceptions\UserRemovalBlockedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\User\StoreUserRequest;
use App\Http\Requests\Tenant\User\UpdateUserRequest;
use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\User;
use App\Services\Tenant\RoleManagementService;
use App\Services\Tenant\TenantAuditLogger;
use App\Services\Tenant\Users\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class UserController extends Controller
{
    public function __construct(
        private readonly UserManagementService $userManagementService,
        private readonly RoleManagementService $roleManagementService,
        private readonly CreateUser $createUser,
        private readonly UpdateUser $updateUser,
        private readonly DeleteUser $deleteUser,
    ) {}

    public function index(Request $request)
    {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        Gate::forUser($user)->authorize('viewAny', User::class);

        return Inertia::render('tenant/users/index', [
            'users' => $this->userManagementService->index($user, $request->string('search')->toString()),
            'filters' => $request->only('search'),
            'roles' => $this->userManagementService->roles(),
            'allPermissions' => $this->roleManagementService->permissions(),
            'groupedPermissions' => $this->roleManagementService->groupedPermissions(),
        ]);
    }

    public function create()
    {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        Gate::forUser($user)->authorize('create', User::class);

        return Inertia::render('tenant/users/create', [
            'roles' => $this->userManagementService->roles($user),
            'currentUser' => [
                'id' => $user?->id,
                'isSubdirector' => $user?->isSubdirector(),
                'isSuperAdmin' => $user?->isSuperAdmin(),
            ],
        ]);
    }

    public function store(StoreUserRequest $request, TenantAuditLogger $auditLogger): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        Gate::forUser($user)->authorize('create', User::class);

        $data = $request->validated();

        $data['instituicao_id'] = $user->instituicao_id;

        DB::transaction(function () use ($request, $user, $data, $auditLogger): void {
            $createdUser = $this->createUser->handle($data);

            $auditLogger->record(
                $request,
                $user,
                AuditEvent::ACTION_USER_CREATED,
                $createdUser,
                $createdUser->nome,
                [
                    'roles' => [
                        'before' => [],
                        'after' => $createdUser->getRoleNames()->sort()->values()->all(),
                    ],
                ],
            );
        });

        return to_route('tenant.dashboard.users.index')->with('success', 'Usuário criado com sucesso.');
    }

    public function show()
    {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        Gate::forUser($user)->authorize('view', User::class);

        return Inertia::render('tenant/users/show', [
            'users' => $this->userManagementService->index($user),
            'roles' => $this->userManagementService->roles(),
            'allPermissions' => $this->roleManagementService->permissions(),
            'groupedPermissions' => $this->roleManagementService->groupedPermissions(),
        ]);
    }

    public function edit(User $user)
    {
        /** @var User $currentUser */
        $currentUser = Auth::guard('tenant')->user();

        Gate::forUser($currentUser)->authorize('update', $user);

        return Inertia::render('tenant/users/edit', [
            'user' => [
                ...$user->load('roles:id,name')->only('id', 'nome', 'email', 'telefone', 'roles'),
                'isDirector' => $user->isDirector(),
            ],
            'roles' => $this->userManagementService->roles($currentUser, $user),
            'currentUser' => [
                'id' => $currentUser?->id,
                'isSubdirector' => $currentUser?->isSubdirector(),
                'isDirector' => $currentUser?->isDirector(),
                'isSuperAdmin' => $currentUser?->isSuperAdmin(),
            ],
        ]);
    }

    public function update(
        UpdateUserRequest $request,
        User $user,
        TenantAuditLogger $auditLogger,
    ): RedirectResponse {
        /** @var User $currentUser */
        $currentUser = Auth::guard('tenant')->user();

        Gate::forUser($currentUser)->authorize('update', $user);

        if ($currentUser?->isSubdirector() && $currentUser->is($user)) {
            abort(403, 'Não pode alterar o seu próprio perfil de funções.');
        }

        $data = $request->validated();
        $before = [
            'nome' => $user->nome,
            'email' => $user->email,
            'telefone' => $user->telefone,
            'roles' => $user->getRoleNames()->sort()->values()->all(),
        ];

        DB::transaction(function () use ($request, $currentUser, $user, $data, $before, $auditLogger): void {
            $updatedUser = $this->updateUser->handle($user, $data, $currentUser);
            $after = [
                'nome' => $updatedUser->nome,
                'email' => $updatedUser->email,
                'telefone' => $updatedUser->telefone,
                'roles' => $updatedUser->getRoleNames()->sort()->values()->all(),
            ];
            $changes = [];

            foreach (['nome', 'email', 'telefone', 'roles'] as $field) {
                if ($before[$field] !== $after[$field]) {
                    $changes[$field] = [
                        'before' => $before[$field],
                        'after' => $after[$field],
                    ];
                }
            }

            if (filled($data['password'] ?? null)) {
                $changes['password'] = ['alterada' => true];
            }

            if ($changes !== []) {
                $auditLogger->record(
                    $request,
                    $currentUser,
                    AuditEvent::ACTION_USER_UPDATED,
                    $updatedUser,
                    $updatedUser->nome,
                    $changes,
                );
            }
        });

        return to_route('tenant.dashboard.users.index')->with('success', 'Usuário actualizado com sucesso.');
    }

    public function destroy(Request $request, User $user, TenantAuditLogger $auditLogger): RedirectResponse
    {
        /** @var User $currentUser */
        $currentUser = Auth::guard('tenant')->user();

        Gate::forUser($currentUser)->authorize('delete', $user);

        try {
            DB::transaction(function () use ($request, $currentUser, $user, $auditLogger): void {
                $roles = $user->getRoleNames()->sort()->values()->all();
                $name = $user->nome;

                $this->deleteUser->handle($user);

                $auditLogger->record(
                    $request,
                    $currentUser,
                    AuditEvent::ACTION_USER_DELETED,
                    $user,
                    $name,
                    ['roles' => ['before' => $roles, 'after' => []]],
                );
            });
        } catch (UserRemovalBlockedException $e) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => $e->getMessage(),
            ]);

            return back();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Usuário removido com sucesso.',
        ]);

        return to_route('tenant.dashboard.users.index');
    }
}
