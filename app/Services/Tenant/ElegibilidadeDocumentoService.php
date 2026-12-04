<?php

namespace App\Services\Tenant;

use App\Enums\TutelaStatus;
use App\Models\Central\Tenant;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\Classe;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoTutelado;
use Illuminate\Support\Collection;

class ElegibilidadeDocumentoService
{
    /**
     * Devolve apenas as classes já concluídas que podem ser solicitadas
     * como declaração, excluindo a classe atual e as classes futuras.
     */
    public function classesDisponiveisParaDeclaracao(Aluno $aluno): array
    {
        $cursoTutelado = $this->obterCursoTutelado($aluno);

        if (! $cursoTutelado) {
            return [];
        }

        $classeAtual = $this->obterClasseAtual($aluno);

        if (! $classeAtual || ! filled($classeAtual->ordem)) {
            return [];
        }

        $classes = $this->obterClassesDoCurso($cursoTutelado)
            ->filter(fn (Classe $classe) => (int) ($classe->ordem ?? 0) < (int) $classeAtual->ordem)
            ->sortBy(fn (Classe $classe) => (int) ($classe->ordem ?? 0))
            ->values()
            ->map(fn (Classe $classe) => [
                'id' => $classe->id,
                'nome' => $classe->nome,
                'ordem' => (int) ($classe->ordem ?? 0),
            ])
            ->all();

        return $classes;
    }

    /**
     * Permite pedir certificado apenas quando o aluno estiver na última classe
     * do curso/nível e exista realmente uma etapa final configurada.
     */
    public function podeSolicitarCertificado(Aluno $aluno): bool
    {
        return $this->contextoCertificado($aluno) !== null;
    }

    /**
     * Resolve a instituição tutora; apenas o certificado exige a classe final.
     *
     * @return array{tenant_tutor_id: ?string, curso_tutelado_shared_id: ?string, instituicao_tutora_id: string, tutela_externa: bool}|null
     */
    public function contextoCertificado(Aluno $aluno, string $tipoDocumento = 'certificado'): ?array
    {
        $cursoTutelado = $this->obterCursoTutelado($aluno);

        if (! $cursoTutelado) {
            return null;
        }

        $classes = $this->obterClassesDoCurso($cursoTutelado);

        $classeAtual = $this->obterClasseAtual($aluno);
        $exigeClasseFinal = $tipoDocumento === 'certificado';

        if (! $classeAtual) {
            return null;
        }

        if ($exigeClasseFinal) {
            if ($classes->isEmpty()) {
                return null;
            }

            $ultimaOrdem = $classes->max(fn (Classe $classe) => (int) ($classe->ordem ?? 0));

            if (
                $ultimaOrdem === null
                || (int) ($classeAtual->ordem ?? 0) !== (int) $ultimaOrdem
            ) {
                return null;
            }
        }

        if ($cursoTutelado->tipo_tutela !== 'externa') {
            $instituicaoTutora = $cursoTutelado->instituicaoCurso?->instituicao
                ?? $cursoTutelado->instituicaoTutora;

            if (
                ! in_array($instituicaoTutora?->tipo, ['colegio', 'instituto'], true)
                || ($exigeClasseFinal && ! $classeAtual->emite_certificado)
            ) {
                return null;
            }

            return [
                'tenant_tutor_id' => null,
                'curso_tutelado_shared_id' => null,
                'instituicao_tutora_id' => (string) $instituicaoTutora->getKey(),
                'tutela_externa' => false,
            ];
        }

        $shared = $cursoTutelado->cursoTuteladoShared;
        $tenantOrigemId = tenancy()->tenant?->getTenantKey();

        if (
            ! $shared
            || $shared->status !== TutelaStatus::ACTIVO
            || ! $tenantOrigemId
            || (string) $shared->tenant_tutelado_id !== (string) $tenantOrigemId
            || (string) $shared->curso_tutelado_tutelado_id !== (string) $cursoTutelado->getKey()
        ) {
            return null;
        }

        $tenantTutor = Tenant::query()->find($shared->tenant_tutor_id);

        if (! $tenantTutor) {
            return null;
        }

        $destino = $tenantTutor->runSafely(function () use ($shared, $classeAtual, $exigeClasseFinal): ?array {
            $cursoTutor = CursoTutelado::query()
                ->where('tipo_tutela', 'propria')
                ->whereHas(
                    'instituicaoCurso',
                    fn ($query) => $query->where('curso_id', $shared->curso_id)
                )
                ->with(['instituicaoCurso.instituicao', 'cursoClasses.classe'])
                ->first();

            $instituicaoTutora = $cursoTutor?->instituicaoCurso?->instituicao;

            if (! $cursoTutor || $instituicaoTutora?->tipo !== 'instituto') {
                return null;
            }

            if ($exigeClasseFinal) {
                $classesTutor = $cursoTutor->cursoClasses
                    ->pluck('classe')
                    ->filter(fn (?Classe $classe): bool => $classe && filled($classe->ordem));
                $ultimaOrdemTutor = $classesTutor->max(fn (Classe $classe) => (int) $classe->ordem);
                $classeFinalTutora = $classesTutor->first(
                    fn (Classe $classe): bool => (int) $classe->ordem === (int) $classeAtual->ordem
                );

                if (
                    $ultimaOrdemTutor === null
                    || (int) $ultimaOrdemTutor !== (int) $classeAtual->ordem
                    || ! $classeFinalTutora?->emite_certificado
                ) {
                    return null;
                }
            }

            return [
                'tenant_tutor_id' => (string) $shared->tenant_tutor_id,
                'curso_tutelado_shared_id' => (string) $shared->getKey(),
                'instituicao_tutora_id' => (string) $instituicaoTutora->getKey(),
                'tutela_externa' => true,
            ];
        });

        return $destino;
    }

    protected function obterCursoTutelado(Aluno $aluno): ?CursoTutelado
    {
        $turmaAtual = $aluno->turmaActual()->first()
            ?? $aluno->turmas()->orderByDesc('created_at')->first();
        $cursoClasseTurno = $turmaAtual?->cursoClasseTurno ?? $aluno->inscricao?->cursoClasseTurno;

        return $cursoClasseTurno?->cursoClasse?->cursoTutelado;
    }

    protected function obterClasseAtual(Aluno $aluno): ?Classe
    {
        $turmaAtual = $aluno->turmaActual()->first()
            ?? $aluno->turmas()->orderByDesc('created_at')->first();
        $classeTurmaAtual = $turmaAtual?->cursoClasseTurno?->cursoClasse?->classe;

        if ($classeTurmaAtual) {
            return $classeTurmaAtual;
        }

        $inscricao = $aluno->inscricao;

        if (! $inscricao) {
            return null;
        }

        $cursoClasseTurno = $inscricao->cursoClasseTurno;

        return $cursoClasseTurno?->cursoClasse?->classe;
    }

    protected function obterClassesDoCurso(CursoTutelado $cursoTutelado): Collection
    {
        return $cursoTutelado->cursoClasses()
            ->with('classe')
            ->get()
            ->map(fn (CursoClasse $cursoClasse) => $cursoClasse->classe)
            ->filter()
            ->filter(fn (Classe $classe) => filled($classe->ordem));
    }
}
