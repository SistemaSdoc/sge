<?php

namespace App\Actions\Tenant\Aluno;

use App\Models\Tenant\Aluno;
use App\Models\Tenant\Turma;
use App\Models\Tenant\TurmaAluno;
use App\Traits\NotificaAluno;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateAluno
{
    use NotificaAluno;

    /**
     * Actualiza os dados do aluno e, quando indicado, a sua turma.
     *
     * @param  array<string, mixed>  $validated
     */
    public function handle(Aluno $aluno, array $validated): void
    {
        $candidato = $aluno->inscricao?->candidato;
        abort_if($candidato === null, 404);

        $user = $aluno->user ?? $candidato->user;
        $dadosCandidato = [
            'nome' => $validated['nome'],
            'bi' => $validated['bi'],
            'email' => $validated['email'],
        ];

        DB::transaction(function () use ($candidato, $user, $dadosCandidato): void {
            if ($user !== null) {
                $dadosCandidato['user_id'] = $user->getKey();
            }

            $candidato->update($dadosCandidato);
            $user?->update([
                'nome' => $dadosCandidato['nome'],
                'bi' => $dadosCandidato['bi'],
                'email' => $dadosCandidato['email'],
            ]);
        });

        if ($validated['turma_id'] ?? null) {
            $turmaAtual = $aluno->turmas()->wherePivot('activo', true)->first();

            if (! $turmaAtual || $turmaAtual->id !== $validated['turma_id']) {
                $turma = Turma::findOrFail($validated['turma_id']);

                if ($turmaAtual) {
                    $turmaAlunoAntiga = TurmaAluno::where('turma_id', $turmaAtual->id)
                        ->where('aluno_id', $aluno->id)
                        ->first();

                    $temHistorico = $turmaAlunoAntiga && (
                        $turmaAlunoAntiga->notas()->exists()
                        || $turmaAlunoAntiga->is_historico
                        || $turmaAlunoAntiga->resultado !== null
                    );

                    if ($temHistorico) {
                        $totalNotas = $turmaAlunoAntiga->notas()->count();

                        throw ValidationException::withMessages([
                            'turma_id' => sprintf(
                                'Este aluno já possui %d nota(s) lançada(s) na turma %s. Para transferência com histórico, contacte o administrador.',
                                $totalNotas,
                                $turmaAtual->nome,
                            ),
                        ]);
                    } else {
                        // Sem registos → matrícula errada, apagar a linha
                        $aluno->turmas()->detach($turmaAtual->id);
                    }
                }

                $aluno->turmas()->syncWithoutDetaching([
                    $validated['turma_id'] => [
                        'activo' => true,
                        'situacao' => 'activo',
                    ],
                ]);

                if ($aluno->inscricao && $aluno->inscricao->curso_classe_turno_id !== $turma->curso_classe_turno_id) {
                    $aluno->inscricao->update([
                        'curso_classe_turno_id' => $turma->curso_classe_turno_id,
                    ]);
                }

                $this->notificarAlunoTransferidoTurma($aluno, $turma);
            }
        }
    }
}
