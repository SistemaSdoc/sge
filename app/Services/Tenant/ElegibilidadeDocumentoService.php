<?php

namespace App\Services\Tenant;

use App\Enums\TipoDocumentoCodigo;
use App\Enums\TutelaStatus;
use App\Models\Central\Tenant;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\Classe;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\SolicitacaoDocumento;
use App\Models\Tenant\Turma;
use App\Models\Tenant\TurmaAluno;
use App\Models\Tenant\TurmaDisciplinaProfessor;
use App\Services\Tenant\Tutela\TutelaPropriaService;
use Illuminate\Support\Collection;

class ElegibilidadeDocumentoService
{
    public function __construct(private readonly TutelaPropriaService $tutelaPropria) {}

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
            ->values();

        if ($classes->isEmpty()) {
            return [];
        }

        $matriculasNasClasses = TurmaAluno::query()
            ->where('aluno_id', $aluno->getKey())
            ->whereHas(
                'turma.cursoClasseTurno.cursoClasse',
                fn ($query) => $query->whereIn('classe_id', $classes->pluck('id')),
            )
            ->with([
                'turma.cursoClasseTurno.cursoClasse',
                'notas' => fn ($query) => $query->whereNotNull('media_final'),
            ])
            ->get();

        $turmasComNotasCompletas = $this->idsTurmasComNotasFinaisCompletas($matriculasNasClasses);
        $classesComNotasCompletas = $matriculasNasClasses
            ->filter(fn (TurmaAluno $matricula) => $turmasComNotasCompletas->contains((string) $matricula->turma_id))
            ->map(fn (TurmaAluno $matricula) => (string) $matricula->turma?->cursoClasseTurno?->cursoClasse?->classe_id)
            ->filter()
            ->unique();

        return $classes
            ->filter(fn (Classe $classe) => $classesComNotasCompletas->contains((string) $classe->getKey()))
            ->values()
            ->map(fn (Classe $classe) => [
                'id' => $classe->id,
                'nome' => $classe->nome,
                'ordem' => (int) ($classe->ordem ?? 0),
            ])
            ->all();
    }

    public function bloqueioAprovacao(SolicitacaoDocumento $solicitacao): ?string
    {
        if ($solicitacao->eEspelhoNaTutela()) {
            $tenantOrigem = Tenant::query()->find($solicitacao->tenant_origem_id);

            if (! $tenantOrigem) {
                return 'Não foi possível localizar o colégio que originou este pedido.';
            }

            return $tenantOrigem->runSafely(function () use ($solicitacao): ?string {
                $pedidoOriginal = SolicitacaoDocumento::query()
                    ->whereKey($solicitacao->solicitacao_origem_id)
                    ->first();

                if (! $pedidoOriginal) {
                    return 'Não foi possível localizar o pedido original no colégio.';
                }

                return $this->bloqueioAprovacao($pedidoOriginal);
            });
        }

        if (! in_array($solicitacao->tipo_documento, SolicitacaoDocumento::tiposEmitidosPelaTutela(), true)) {
            return null;
        }

        $solicitacao->loadMissing([
            'aluno',
            'turma.cursoClasseTurno.cursoClasse.classe',
        ]);

        if (! $solicitacao->aluno) {
            return 'Não é possível aprovar este pedido sem os dados académicos do aluno.';
        }

        if ($solicitacao->tipo_documento === TipoDocumentoCodigo::DECLARACAO_COM_NOTAS->value) {
            if (
                blank($solicitacao->classe_id)
                || ! $this->alunoTemTurmaNaClasse($solicitacao->aluno, (string) $solicitacao->classe_id)
            ) {
                return 'Não é possível aprovar a declaração: não foi encontrada uma turma do aluno na classe solicitada.';
            }

            return null;
        }

        $turma = $solicitacao->turma
            ?? $solicitacao->aluno->turmaActual()->first()
            ?? $solicitacao->aluno->turmas()->orderByDesc('created_at')->first();

        if (! $turma) {
            return 'Não é possível aprovar o certificado: o pedido não tem turma associada para validar as notas.';
        }

        $classe = $turma->cursoClasseTurno?->cursoClasse?->classe;

        if (! $classe?->emite_certificado) {
            return 'Não é possível aprovar o certificado: a turma do aluno não está configurada para emitir certificados.';
        }

        return $this->motivoBloqueioCertificado($solicitacao->aluno, false);
    }

    /**
     * Permite pedir certificado apenas quando o aluno estiver na última classe
     * do curso/nível e exista realmente uma etapa final configurada.
     */
    public function podeSolicitarCertificado(Aluno $aluno): bool
    {
        return $this->motivoBloqueioCertificado($aluno) === null;
    }

    public function motivoBloqueioCertificado(Aluno $aluno, bool $verificarContexto = true): ?string
    {
        if ($verificarContexto && ! $this->contextoCertificado($aluno)) {
            return 'O certificado só pode ser solicitado na classe final de um curso autorizado.';
        }

        $turma = $aluno->turmaActual()->first()
            ?? $aluno->turmas()->orderByDesc('created_at')->first();

        if (! $turma) {
            return 'É necessária uma turma associada ao aluno para validar as notas do certificado.';
        }

        if (! $turma->cursoClasseTurno?->cursoClasse?->classe?->emite_certificado) {
            return 'A turma actual do aluno não está configurada para emitir certificados.';
        }

        $certificadoService = new CertificadoService;
        $bloqueioNotas = $certificadoService->motivoBloqueioEmissao($aluno, $turma);

        if ($bloqueioNotas !== null) {
            return $bloqueioNotas;
        }

        $dados = $certificadoService->calcular($aluno, $turma);
        $disciplinas = array_merge([], ...array_values($dados['notas']));

        if ($disciplinas === []) {
            return 'O certificado só pode ser solicitado depois de serem lançadas as notas finais do aluno.';
        }

        return null;
    }

    /**
     * Resolve a instituição tutora; apenas o certificado exige a classe final.
     *
     * @return array{tenant_tutor_id: ?string, curso_tutelado_shared_id: ?string, instituicao_tutora_id: string, tutela_externa: bool}|null
     */
    public function contextoCertificado(Aluno $aluno, string $tipoDocumento = TipoDocumentoCodigo::CERTIFICADO->value): ?array
    {
        $cursoTutelado = $this->obterCursoTutelado($aluno);

        if (! $cursoTutelado) {
            return null;
        }

        $classes = $this->obterClassesDoCurso($cursoTutelado);

        $classeAtual = $this->obterClasseAtual($aluno);
        $exigeClasseFinal = $tipoDocumento === TipoDocumentoCodigo::CERTIFICADO->value;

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

    public function cursoTemTutelaPropria(Aluno $aluno): bool
    {
        return $this->tutelaPropria->cursoTemTutelaPropria(
            $this->obterCursoTutelado($aluno),
        );
    }

    public function solicitacaoTemCursoComTutelaPropria(SolicitacaoDocumento $solicitacao): bool
    {
        return $this->tutelaPropria->solicitacaoTemTutelaPropria($solicitacao);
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

    private function alunoTemTurmaNaClasse(Aluno $aluno, string $classeId): bool
    {
        return TurmaAluno::query()
            ->where('aluno_id', $aluno->getKey())
            ->whereHas(
                'turma.cursoClasseTurno.cursoClasse',
                fn ($query) => $query->where('classe_id', $classeId),
            )
            ->exists();
    }

    private function alunoTemNotasFinaisCompletasNaTurma(Aluno $aluno, Turma $turma): bool
    {
        $matriculas = TurmaAluno::query()
            ->where('aluno_id', $aluno->getKey())
            ->where('turma_id', $turma->getKey())
            ->with(['notas' => fn ($query) => $query->whereNotNull('media_final')])
            ->get();

        return $this->idsTurmasComNotasFinaisCompletas($matriculas)
            ->contains((string) $turma->getKey());
    }

    private function idsTurmasComNotasFinaisCompletas(Collection $matriculas): Collection
    {
        if ($matriculas->isEmpty()) {
            return collect();
        }

        $disciplinasPorTurma = TurmaDisciplinaProfessor::query()
            ->whereIn('turma_id', $matriculas->pluck('turma_id')->unique())
            ->get(['id', 'turma_id'])
            ->groupBy('turma_id');

        return $matriculas
            ->filter(function (TurmaAluno $matricula) use ($disciplinasPorTurma): bool {
                $disciplinasObrigatorias = $disciplinasPorTurma
                    ->get($matricula->turma_id, collect())
                    ->pluck('id');

                if ($disciplinasObrigatorias->isEmpty()) {
                    return false;
                }

                $disciplinasComNotaFinal = $matricula->notas
                    ->pluck('turma_disciplina_professor_id')
                    ->unique();

                return $disciplinasObrigatorias->diff($disciplinasComNotaFinal)->isEmpty();
            })
            ->pluck('turma_id')
            ->map(fn ($turmaId) => (string) $turmaId)
            ->unique()
            ->values();
    }
}
