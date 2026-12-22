<?php

namespace App\Actions\Tenant\Pap\Tema;

use App\Models\Tenant\GrupoPap;
use App\Notifications\Pap\TemaDefinidoNotification;
use App\Services\Tenant\Pap\DistribuicaoTutorPapService;
use App\Services\Tenant\Pap\Tema\TemaPapUnicidadeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class DefinirTemaPap
{
    /**
     * Recebe o serviço que valida a unicidade da proposta.
     */
    public function __construct(
        private readonly TemaPapUnicidadeService $temaPapUnicidadeService,
        private readonly DistribuicaoTutorPapService $distribuicaoTutorPapService,
    ) {}

    /**
     * Regista a proposta de tema e notifica o tutor e os elementos.
     *
     * @param  array{tema_grupo?: string|null, estudo_caso?: string|null, professor_tutor_id?: int|string|null, problema?: string|null, objectivo_geral?: string|null, objectivos_especificos?: string|null}  $dados
     */
    public function handle(GrupoPap $grupoPap, array $dados, string $campoTema = 'tema_grupo'): void
    {
        $grupoPap->loadMissing('turma.cursoClasseTurno.cursoClasse.cursoTutelado', 'alunos.user');

        DB::transaction(function () use ($grupoPap, $dados, $campoTema): void {
            $turma = $grupoPap->turma;
            $cursoTutelado = $turma?->cursoClasseTurno?->cursoClasse?->cursoTutelado;
            $professorTutorId = $dados['professor_tutor_id'] ?? null;

            if (
                filled($professorTutorId)
                && (string) $professorTutorId !== (string) $grupoPap->professor_tutor_id
            ) {
                if (! $turma || ! $cursoTutelado) {
                    throw ValidationException::withMessages([
                        'professor_tutor_id' => 'Não foi possível validar o professor tutor deste grupo PAP.',
                    ]);
                }

                $this->distribuicaoTutorPapService->validarAtribuicao(
                    $cursoTutelado,
                    $turma,
                    (string) $professorTutorId,
                    $grupoPap,
                );
            }

            $this->temaPapUnicidadeService->validarUnicidade(
                $dados,
                (string) $cursoTutelado?->getKey(),
                (string) $turma?->ano_lectivo_id,
                (string) $turma?->curso_classe_turno_id,
                (string) $grupoPap->getKey(),
                $campoTema,
            );

            $grupoPap->update([
                ...array_intersect_key($dados, array_flip([
                    'tema_grupo',
                    'professor_tutor_id',
                    'problema',
                    'objectivo_geral',
                    'objectivos_especificos',
                    'estudo_caso',
                ])),
                'status_aprovacao' => GrupoPap::APROVACAO_SUBMETIDO,
            ]);
        });

        $grupoPap->load('professor.user');
        $destinatarios = $grupoPap->alunos->map->user->filter();
        $tutorUser = $grupoPap->professor?->user;

        if ($tutorUser) {
            $destinatarios = $destinatarios->push($tutorUser)->unique('id');
        }

        Notification::send($destinatarios, new TemaDefinidoNotification($grupoPap));
    }
}
