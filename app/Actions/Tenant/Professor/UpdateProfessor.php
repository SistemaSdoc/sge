<?php

namespace App\Actions\Tenant\Professor;

use App\Models\Tenant\Professor;
use App\Traits\NotificaProfessor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class UpdateProfessor
{
    use NotificaProfessor;

    private const ROTULOS = [
        'nome' => 'Nome',
        'email' => 'Email',
        'telefone' => 'Telefone',
        'bi' => 'Nº do BI',
        'especialidade' => 'Especialidade',
        'nivel_academico' => 'Nível académico',
    ];

    /**
     * Actualiza os dados pessoais e académicos de um professor.
     *
     * @param  array<string, mixed>  $validated
     */
    public function handle(Professor $professor, array $validated): void
    {
        $user = $professor->user;
        $alteracoes = [];

        DB::transaction(function () use ($professor, $user, $validated, &$alteracoes): void {
            $user->fill([
                'nome' => $validated['nome'] ?? null,
                'email' => $validated['email'] ?? null,
                'bi' => $validated['bi'] ?? null,
                'telefone' => $validated['telefone'] ?? null,
            ]);
            $alteracoes += $this->recolherAlteracoes($user);
            $user->save();

            $professor->fill([
                'especialidade' => $validated['especialidade'] ?? null,
                'nivel_academico' => $validated['nivel_academico'] ?? null,
            ]);
            $alteracoes += $this->recolherAlteracoes($professor);
            $professor->save();
        });

        // Fora da transacção: só notifica depois do commit
        $this->notificarProfessorActualizado($user->fresh(), $alteracoes);
    }

    /**
     * Chamar depois do fill() e antes do save().
     *
     * @return array<string, array{antes: ?string, depois: ?string}>
     */
    private function recolherAlteracoes(Model $model): array
    {
        $resultado = [];

        foreach ($model->getDirty() as $campo => $novo) {
            if (! isset(self::ROTULOS[$campo])) {
                continue;
            }

            $resultado[self::ROTULOS[$campo]] = [
                'antes' => $model->getOriginal($campo),
                'depois' => $novo,
            ];
        }

        return $resultado;
    }
}
