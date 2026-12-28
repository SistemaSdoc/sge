<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\Tenant\Aluno\DeleteAluno;
use App\Actions\Tenant\Aluno\PrepareAlunoEdit;
use App\Actions\Tenant\Aluno\PrepareAlunoIndex;
use App\Actions\Tenant\Aluno\PrepareAlunoShow;
use App\Actions\Tenant\Aluno\UpdateAluno;
use App\Exceptions\UserRemovalBlockedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\Aluno\UpdateAlunoRequest;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\User;
use App\Services\Tenant\TenantAuditLogger;
use App\Services\Tenant\VerificadorPropinaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class AlunoController extends Controller
{
    public function __construct(
        private readonly DeleteAluno $deleteAluno,
        private readonly PrepareAlunoEdit $prepareAlunoEdit,
        private readonly PrepareAlunoIndex $prepareAlunoIndex,
        private readonly PrepareAlunoShow $prepareAlunoShow,
        private readonly UpdateAluno $updateAluno,
    ) {}

    /** Lista os alunos visíveis para o utilizador autenticado. */
    public function index(Request $request, VerificadorPropinaService $verificador)
    {
        Gate::authorize('viewAny', Aluno::class);

        /** @var User $user */
        $user = Auth::user();

        return Inertia::render('tenant/alunos/index', [
            ...$this->prepareAlunoIndex->handle(
                $request,
                $user,
                $verificador
            ),
        ]);
    }

    /** Mostra o perfil académico e pessoal do aluno. */
    public function show(Aluno $aluno, Request $request)
    {
        Gate::authorize('view', $aluno);

        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        return Inertia::render('tenant/alunos/show', [
            ...$this->prepareAlunoShow->handle($aluno, $request, $user),
        ]);
    }

    /** Mostra o formulário de edição do aluno. */
    public function edit(Aluno $aluno)
    {
        Gate::authorize('update', $aluno);

        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        return Inertia::render('tenant/alunos/edit', $this->prepareAlunoEdit->handle(
            $aluno,
            $user
        ));
    }

    /** Valida e actualiza os dados do aluno. */
    public function update(UpdateAlunoRequest $request, Aluno $aluno, TenantAuditLogger $auditLogger)
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();
        $candidato = $aluno->inscricao?->candidato;
        $dadosPessoaisAntes = $candidato?->only(['nome', 'bi', 'email']) ?? [];
        $turmaAnteriorId = $aluno->turmas()->wherePivot('activo', true)->value('turmas.id');

        DB::transaction(function () use (
            $request,
            $actor,
            $aluno,
            $validated,
            $candidato,
            $dadosPessoaisAntes,
            $turmaAnteriorId,
            $auditLogger,
        ): void {
            $this->updateAluno->handle($aluno, $validated);
            $candidato?->refresh();
            $turmaNovaId = $aluno->turmas()->wherePivot('activo', true)->value('turmas.id');
            $camposPessoaisAlterados = [];
            foreach ($dadosPessoaisAntes as $campo => $valorAnterior) {
                if ($candidato?->{$campo} !== $valorAnterior) {
                    $camposPessoaisAlterados[] = $campo;
                }
            }

            $auditLogger->record(
                $request,
                $actor,
                AuditEvent::ACTION_STUDENT_UPDATED,
                $aluno,
                "Aluno {$aluno->getKey()}",
                [
                    'campos_pessoais_alterados' => [
                        'before' => [],
                        'after' => $camposPessoaisAlterados,
                    ],
                    'turma_id' => [
                        'before' => $turmaAnteriorId,
                        'after' => $turmaNovaId,
                    ],
                ],
            );
        });

        return to_route('tenant.dashboard.alunos.index')->with('toast', [
            'type' => 'success',
            'message' => 'Aluno atualizado com sucesso!',
        ]);
    }

    /** Remove o aluno ou apresenta a razão que impede a remoção. */
    public function destroy(Request $request, Aluno $aluno, TenantAuditLogger $auditLogger): RedirectResponse
    {
        $authorization = Gate::inspect('delete', $aluno);

        if ($authorization->denied()) {
            /** @var User|null $user */
            $user = Auth::guard('tenant')->user();
            abort_unless($user?->isSuperAdmin(), 403);

            Inertia::flash('toast', [
                'type' => 'error',
                'message' => $authorization->message(),
            ]);

            return back();
        }

        try {
            /** @var User $actor */
            $actor = $request->user();
            DB::transaction(function () use ($request, $actor, $aluno, $auditLogger): void {
                $this->deleteAluno->handle($aluno);
                $auditLogger->record(
                    $request,
                    $actor,
                    AuditEvent::ACTION_STUDENT_DELETED,
                    $aluno,
                    "Aluno {$aluno->getKey()}",
                    ['deleted' => ['before' => false, 'after' => true]],
                );
            });
        } catch (UserRemovalBlockedException $exception) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => $exception->getMessage(),
            ]);

            return back();
        }

        return to_route('tenant.dashboard.alunos.index')->with('toast', [
            'type' => 'success',
            'message' => 'Aluno removido com sucesso!',
        ]);
    }
}
