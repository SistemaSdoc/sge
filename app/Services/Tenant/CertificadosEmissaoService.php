<?php

namespace App\Services\Tenant;

use App\Enums\TutelaStatus;
use App\Models\Central\CursoTuteladoShared;
use App\Models\Central\Tenant;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\DocumentoEmitido;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\TurmaAluno;
use App\Models\Tenant\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class CertificadosEmissaoService
{
    public function instituicoesCertificaveis(User $user): Collection
    {
        $tenantActual = tenancy()->tenant;
        $instituicaoActual = $user->instituicao;

        if (! $tenantActual || ! $instituicaoActual) {
            return collect();
        }

        $instituicoes = collect([[
            'tenant_id' => (string) $tenantActual->getTenantKey(),
            'instituicao_id' => (string) $instituicaoActual->getKey(),
            'nome' => $instituicaoActual->nome,
            'tipo_tutela' => 'propria',
            'curso_tutelado_ids' => null,
        ]]);

        if ($instituicaoActual->tipo !== 'instituto') {
            return $instituicoes;
        }

        CursoTuteladoShared::query()
            ->where('tenant_tutor_id', (string) $tenantActual->getTenantKey())
            ->where('status', TutelaStatus::ACTIVO)
            ->get()
            ->groupBy('tenant_tutelado_id')
            ->each(function (Collection $vinculos, string $tenantTuteladoId) use (&$instituicoes): void {
                $tenantTutelado = Tenant::query()->find($tenantTuteladoId);

                if (! $tenantTutelado?->isActive()) {
                    return;
                }

                $cursosTuteladosIds = $vinculos
                    ->pluck('curso_tutelado_tutelado_id')
                    ->map(fn ($id): string => (string) $id)
                    ->unique()
                    ->values()
                    ->all();

                $instituicao = $tenantTutelado->runSafely(function () use (
                    $tenantTutelado,
                    $cursosTuteladosIds
                ): ?array {
                    $instituicao = Instituicao::query()->find($tenantTutelado->instituicao_id);

                    if (! $instituicao) {
                        return null;
                    }

                    $cursos = $this->cursosCertificaveis(
                        (string) $instituicao->getKey(),
                        'externa',
                        $cursosTuteladosIds,
                    );

                    if ($cursos->isEmpty()) {
                        return null;
                    }

                    return [
                        'tenant_id' => (string) $tenantTutelado->getTenantKey(),
                        'instituicao_id' => (string) $instituicao->getKey(),
                        'nome' => $instituicao->nome,
                        'tipo_tutela' => 'externa',
                        'curso_tutelado_ids' => $cursos->pluck('id')->all(),
                    ];
                });

                if ($instituicao) {
                    $instituicoes->push($instituicao);
                }
            });

        return $instituicoes->sortBy('nome')->values();
    }

    /**
     * @param  list<string>|null  $cursoTuteladoIds
     */
    public function cursosCertificaveis(
        string $instituicaoId,
        string $tipoTutela = 'propria',
        ?array $cursoTuteladoIds = null,
    ): Collection {
        return CursoTutelado::query()
            ->where('tipo_tutela', $tipoTutela)
            ->when(
                $cursoTuteladoIds !== null,
                fn (Builder $query) => $query->whereIn('id', $cursoTuteladoIds),
            )
            ->whereHas('instituicaoCurso', fn (Builder $query) => $query->where('instituicao_id', $instituicaoId))
            ->with([
                'instituicaoCurso.curso:id,nome',
                'cursoClasses.classe:id,nome,ordem,emite_certificado',
            ])
            ->get()
            ->map(function (CursoTutelado $cursoTutelado): ?array {
                $cursoClasses = $cursoTutelado->cursoClasses
                    ->filter(fn ($cursoClasse): bool => $cursoClasse->classe !== null);
                $ultimaOrdem = $cursoClasses
                    ->map(fn ($cursoClasse): int => (int) $cursoClasse->classe->ordem)
                    ->max();

                if ($ultimaOrdem === null) {
                    return null;
                }

                $classeFinal = $cursoClasses->first(
                    fn ($cursoClasse): bool => (int) $cursoClasse->classe->ordem === $ultimaOrdem
                        && (bool) $cursoClasse->classe->emite_certificado
                );

                if (! $classeFinal) {
                    return null;
                }

                return [
                    'id' => (string) $cursoTutelado->getKey(),
                    'nome' => $cursoTutelado->instituicaoCurso?->curso?->nome ?? 'Curso',
                    'classe_nome' => $classeFinal->classe->nome,
                    'curso_classe_id' => (string) $classeFinal->getKey(),
                ];
            })
            ->filter()
            ->values();
    }

    public function matriculasElegiveis(
        string $instituicaoId,
        Collection $cursos,
        ?string $cursoTuteladoId = null,
        ?string $pesquisa = null,
    ): Builder {
        $cursoClasseIds = $this->cursoClasseIds($cursos, $cursoTuteladoId);

        $query = TurmaAluno::query()
            ->with($this->relacoesCertificado())
            ->whereHas(
                'aluno',
                fn (Builder $aluno) => $aluno
                    ->where('instituicao_id', $instituicaoId)
                    ->whereHas('inscricao', fn (Builder $inscricao) => $inscricao->where('status', '!=', 'cancelado'))
            )
            ->whereHas(
                'turma.cursoClasseTurno.cursoClasse',
                fn (Builder $cursoClasse) => $cursoClasse->whereIn('id', $cursoClasseIds)
            )
            ->where(function (Builder $query): void {
                $query->whereIn('situacao', ['concluido', 'pap_concluido'])
                    ->orWhereHas('notas', fn (Builder $notas) => $notas->whereNotNull('media_final'))
                    ->orWhereHas('aluno', fn (Builder $aluno) => $aluno->where('situacao', 'concluido'));
            })
            ->whereNotExists(function (QueryBuilder $query): void {
                $query->selectRaw('1')
                    ->from('documentos_emitidos')
                    ->where('tipo', 'certificado')
                    ->whereColumn('documentos_emitidos.aluno_id', 'turma_aluno.aluno_id')
                    ->whereColumn('documentos_emitidos.turma_id', 'turma_aluno.turma_id');
            });

        if ($cursoClasseIds === []) {
            $query->whereRaw('1 = 0');
        }

        if ($cursoTuteladoId !== null) {
            $query->whereHas(
                'turma.cursoClasseTurno.cursoClasse',
                fn (Builder $cursoClasse) => $cursoClasse->where('curso_tutelado_id', $cursoTuteladoId)
            );
        }

        $this->aplicarPesquisa($query, $pesquisa);

        return $query
            ->orderByDesc('turma_aluno.created_at')
            ->orderBy('turma_aluno.id');
    }

    public function documentosEmitidos(
        string $instituicaoId,
        Collection $cursos,
        ?string $cursoTuteladoId = null,
        ?string $pesquisa = null,
    ): Builder {
        $cursoClasseIds = $this->cursoClasseIds($cursos, $cursoTuteladoId);

        $relacoes = $this->relacoesCertificado();

        if (Schema::hasColumn('documentos_emitidos', 'gerado_por_uuid')) {
            $relacoes[] = 'geradoPor:id,nome';
        }

        $query = DocumentoEmitido::query()
            ->with($relacoes)
            ->where('tipo', 'certificado')
            ->whereHas('aluno', fn (Builder $aluno) => $aluno->where('instituicao_id', $instituicaoId))
            ->whereHas(
                'turma.cursoClasseTurno.cursoClasse',
                fn (Builder $cursoClasse) => $cursoClasse->whereIn('id', $cursoClasseIds)
            );

        if ($cursoClasseIds === []) {
            $query->whereRaw('1 = 0');
        }

        if ($cursoTuteladoId !== null) {
            $query->whereHas(
                'turma.cursoClasseTurno.cursoClasse',
                fn (Builder $cursoClasse) => $cursoClasse->where('curso_tutelado_id', $cursoTuteladoId)
            );
        }

        $this->aplicarPesquisa($query, $pesquisa);

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    private function cursoClasseIds(Collection $cursos, ?string $cursoTuteladoId): array
    {
        return $cursos
            ->when(
                $cursoTuteladoId !== null,
                fn (Collection $opcoes) => $opcoes->where('id', $cursoTuteladoId)
            )
            ->pluck('curso_classe_id')
            ->filter()
            ->values()
            ->all();
    }

    private function relacoesCertificado(): array
    {
        return [
            'aluno.inscricao.candidato',
            'turma.cursoClasseTurno.cursoClasse.classe',
            'turma.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso',
        ];
    }

    private function aplicarPesquisa(Builder $query, ?string $pesquisa): void
    {
        if (blank($pesquisa)) {
            return;
        }

        $termo = trim($pesquisa);

        $query->whereHas('aluno', function (Builder $aluno) use ($termo): void {
            $aluno->where('matricula', 'like', "%{$termo}%")
                ->orWhere('numero_processo', 'like', "%{$termo}%")
                ->orWhereHas(
                    'inscricao.candidato',
                    fn (Builder $candidato) => $candidato->where('nome', 'like', "%{$termo}%")
                );
        });
    }
}
