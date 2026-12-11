<?php

namespace App\Actions\Tenant\User;

use App\Models\Tenant\User;
use App\Notifications\PasswordAlteradaNotification;
use App\Services\Tenant\Users\UserRoleProfileService;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\Candidato;
use Illuminate\Support\Arr;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class UpdateUser
{
    public function __construct(private readonly UserRoleProfileService $userProfileService)
    {
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function handle(User $user, array $validated, User $actor): User
    {
        $plainPassword = filled($validated['password'] ?? null)
            ? $validated['password']
            : null;

        $user = DB::transaction(function () use ($user, $validated, $actor): User {
            if ($user->hasRole('Aluno')) {
                unset($validated['roles']);
            }

            $shouldSyncRoles = array_key_exists('roles', $validated);
            $roles = $validated['roles'] ?? [];
            unset($validated['roles']);

            if (
                $shouldSyncRoles
                && $actor->is($user)
                && $user->isDirector()
                && !in_array('Director', $roles, true)
            ) {
                throw new AuthorizationException('Não pode remover o papel Director da própria conta.');
            }

            if (blank($validated['password'] ?? null)) {
                unset($validated['password']);
            }
            unset($validated['password_confirmation']);

            $user->update($validated);

            $this->syncCandidato($user, Arr::only($validated, ['nome', 'email', 'telefone']));

            if ($shouldSyncRoles) {
                $user->syncRoles($roles);
                $this->userProfileService->syncRoleProfiles($user, $roles);
            }

            return $user->refresh()->load('roles:id,name');
        });

        if ($plainPassword !== null) {
            $user->notify(new PasswordAlteradaNotification(
                nomeUser: $user->nome,
                email: $user->email,
                alteradoPor: $actor->is($user) ? 'si próprio' : $actor->nome,
                password: $plainPassword,
            ));
        }

        return $user;
    }

    /**
     * Mantém candidatos alinhado com users (nome, email, telefone).
     *
     * @param  array<string, mixed>  $campos
     */
    private function syncCandidato(User $user, array $campos): void
    {
        if ($campos === []) {
            return;
        }

        $candidatoIds = Aluno::query()
            ->where('alunos.user_id', $user->id)
            ->join('inscricoes', 'inscricoes.id', '=', 'alunos.inscricao_id')
            ->pluck('inscricoes.candidato_id');

        Candidato::query()
            ->where('user_id', $user->id)
            ->orWhereIn('id', $candidatoIds)
            ->update($campos);
    }
}
