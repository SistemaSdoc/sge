<?php

namespace App\Services\Tenant\Pap\Consultas;

use App\Enums\TemaPapStatus;
use App\Enums\TrabalhoPapStatus;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ListarItensFilaPapService
{
    public function __construct(
        private readonly ListarGruposPapService $listarGruposPapService,
    ) {}

    /**
     * @return array{
     *     items: Collection<int, array<string, mixed>>,
     *     totalDisponivel: int,
     *     totalPesquisa: int,
     *     turmasFiltro: Collection<int, array{id: string, nome: string}>,
     *     tutoresFiltro: Collection<int, array{id: string, nome: string}>
     * }
     */
    public function listar(
        User $user,
        string $tipo,
        string $fila,
        ?string $status,
        ?string $search,
        ?string $anoLectivoId,
        ?string $instituicaoId,
        ?string $cursoId,
        ?string $turmaId,
        ?string $tutorId,
    ): array {
        $grupos = $this->listarGruposPapService->listar(
            user: $user,
            anoLectivoId: $anoLectivoId,
            instituicaoIdFiltro: $instituicaoId,
            cursoIdFiltro: $cursoId,
            incluirDetalhesPap: true,
        );

        $gruposDisponiveis = $grupos->filter(
            fn (GrupoPap $grupoPap): bool => $user->can('view', $grupoPap)
                && $this->estado($grupoPap, $tipo) !== null,
        );
        $gruposVisiveis = $gruposDisponiveis->filter(
            fn (GrupoPap $grupoPap): bool => $this->correspondePesquisa($grupoPap, $tipo, $search),
        );

        $turmasFiltro = $gruposDisponiveis
            ->map(fn (GrupoPap $grupoPap): ?array => $grupoPap->turma ? [
                'id' => (string) $grupoPap->turma->getKey(),
                'nome' => $grupoPap->turma->nome,
            ] : null)
            ->filter()
            ->unique('id')
            ->sortBy('nome')
            ->values();

        $tutoresFiltro = $gruposDisponiveis
            ->map(fn (GrupoPap $grupoPap): ?array => $grupoPap->professor?->user?->nome ? [
                'id' => (string) $grupoPap->professor->getKey(),
                'nome' => $grupoPap->professor->user->nome,
            ] : null)
            ->filter()
            ->unique('id')
            ->sortBy('nome')
            ->values();

        $itens = $gruposVisiveis->filter(function (GrupoPap $grupoPap) use (
            $user,
            $tipo,
            $fila,
            $status,
            $turmaId,
            $tutorId,
        ): bool {
            $estado = $this->estado($grupoPap, $tipo);

            if ($estado === null) {
                return false;
            }

            if ($status !== null && $estado !== $status) {
                return false;
            }

            if ($turmaId !== null && (string) $grupoPap->turma_id !== $turmaId) {
                return false;
            }

            if ($tutorId !== null && (string) $grupoPap->professor_tutor_id !== $tutorId) {
                return false;
            }

            return $this->pertenceAFila($user, $grupoPap, $tipo, $fila, $estado);
        });

        $orderedItems = $fila === 'a-tratar'
            ? $itens->sortBy(fn (GrupoPap $grupoPap): int => $this->timestampActualizacao($grupoPap, $tipo))
            : $itens->sortByDesc(fn (GrupoPap $grupoPap): int => $this->timestampActualizacao($grupoPap, $tipo));

        return [
            'items' => $orderedItems
                ->values()
                ->map(fn (GrupoPap $grupoPap): array => $this->toArray($grupoPap, $tipo)),
            'totalDisponivel' => $gruposDisponiveis->count(),
            'totalPesquisa' => $gruposVisiveis->count(),
            'turmasFiltro' => $turmasFiltro,
            'tutoresFiltro' => $tutoresFiltro,
        ];
    }

    private function estado(GrupoPap $grupoPap, string $tipo): ?string
    {
        return match ($tipo) {
            'temas' => $grupoPap->status_aprovacao instanceof TemaPapStatus
                ? $grupoPap->status_aprovacao->value
                : null,
            'trabalhos' => $grupoPap->trabalhoPap?->status instanceof TrabalhoPapStatus
                ? $grupoPap->trabalhoPap->status->value
                : null,
            default => throw new InvalidArgumentException("Tipo de fila PAP inválido: {$tipo}"),
        };
    }

    private function pertenceAFila(
        User $user,
        GrupoPap $grupoPap,
        string $tipo,
        string $fila,
        string $estado,
    ): bool {
        return match ($fila) {
            'a-tratar' => $this->podeTratar($user, $grupoPap, $tipo, $estado),
            'aguarda-aluno' => $this->aguardaAluno($tipo, $estado),
            'concluidos' => $this->estaConcluido($tipo, $estado),
            'todos' => true,
            default => throw new InvalidArgumentException("Fila PAP inválida: {$fila}"),
        };
    }

    private function podeTratar(User $user, GrupoPap $grupoPap, string $tipo, string $estado): bool
    {
        if ($tipo === 'temas') {
            return match ($estado) {
                TemaPapStatus::SUBMETIDO->value => $user->can('aprovarComoTutor', $grupoPap),
                TemaPapStatus::PENDENTE->value => $user->can('aprovar', $grupoPap),
                default => false,
            };
        }

        return match ($estado) {
            TrabalhoPapStatus::EM_ANALISE_TUTOR->value => $user->can('aprovarTrabalhoComoTutor', $grupoPap),
            TrabalhoPapStatus::EM_ANALISE_COORDENACAO->value => $user->can('aprovarTrabalhoComoCoordenacao', $grupoPap),
            default => false,
        };
    }

    private function aguardaAluno(string $tipo, string $estado): bool
    {
        if ($tipo === 'temas') {
            return in_array($estado, [
                TemaPapStatus::MELHORIA_SOLICITADA->value,
                TemaPapStatus::MELHORIA_SOLICITADA_TUTOR->value,
                TemaPapStatus::MELHORIA_SOLICITADA_COORDENACAO->value,
            ], true);
        }

        return in_array($estado, [
            TrabalhoPapStatus::PENDENTE_ENTREGA->value,
            TrabalhoPapStatus::CORRECAO_TUTOR->value,
            TrabalhoPapStatus::CORRECAO_COORDENACAO->value,
        ], true);
    }

    private function estaConcluido(string $tipo, string $estado): bool
    {
        if ($tipo === 'temas') {
            return in_array($estado, [
                TemaPapStatus::APROVADO->value,
                TemaPapStatus::REPROVADO->value,
                TemaPapStatus::ARQUIVADO->value,
            ], true);
        }

        return in_array($estado, [
            TrabalhoPapStatus::APROVADO->value,
            TrabalhoPapStatus::REPROVADO->value,
        ], true);
    }

    private function correspondePesquisa(GrupoPap $grupoPap, string $tipo, ?string $search): bool
    {
        if (blank($search)) {
            return true;
        }

        $termo = Str::lower($search);
        $valores = [$grupoPap->nome_grupo, $grupoPap->tema_grupo];

        if ($tipo === 'trabalhos') {
            $valores[] = $grupoPap->trabalhoPap?->versaoAtual?->nome_original;
        }

        foreach ($valores as $valor) {
            if (filled($valor) && Str::contains(Str::lower($valor), $termo)) {
                return true;
            }
        }

        return false;
    }

    private function timestampActualizacao(GrupoPap $grupoPap, string $tipo): int
    {
        $updatedAt = $tipo === 'trabalhos'
            ? $grupoPap->trabalhoPap?->updated_at
            : $grupoPap->updated_at;

        return $updatedAt?->getTimestamp() ?? 0;
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(GrupoPap $grupoPap, string $tipo): array
    {
        $turma = $grupoPap->turma;
        $turno = $turma?->cursoClasseTurno;
        $cursoClasse = $turno?->cursoClasse;
        $cursoTutelado = $cursoClasse?->cursoTutelado;
        $instituicaoCurso = $cursoTutelado?->instituicaoCurso;
        $trabalhoPap = $grupoPap->trabalhoPap;
        $estado = $tipo === 'temas' ? $grupoPap->status_aprovacao : $trabalhoPap?->status;

        return [
            'id' => (string) $grupoPap->getKey(),
            'nome_grupo' => $grupoPap->nome_grupo,
            'tema' => $grupoPap->tema_grupo,
            'curso' => $instituicaoCurso?->curso?->nome,
            'instituicao' => $instituicaoCurso?->instituicao?->nome,
            'classe' => $cursoClasse?->classe?->nome,
            'turno' => $turno?->turno?->nome,
            'turma' => $turma?->nome,
            'tutor' => $grupoPap->professor?->user?->nome,
            'status' => $estado?->label() ?? 'Estado não definido',
            'status_value' => $estado?->value,
            'actualizado_em' => ($tipo === 'trabalhos' ? $trabalhoPap?->updated_at : $grupoPap->updated_at)?->toIso8601String(),
            'versao' => $trabalhoPap?->versaoAtual?->nome_original,
            'numero_versao' => $trabalhoPap?->versaoAtual?->numero_versao,
            'routeContext' => (bool) $grupoPap->getAttribute('cross_tenant') ? 'colegio' : 'instituicao',
            'routeParams' => $this->routeParameters($grupoPap),
        ];
    }

    /**
     * @return array<string, int|string>
     */
    private function routeParameters(GrupoPap $grupoPap): array
    {
        if (! $grupoPap->getAttribute('cross_tenant')) {
            return ['grupoPap' => (string) $grupoPap->getKey()];
        }

        $turma = $grupoPap->turma;
        $turno = $turma?->cursoClasseTurno;
        $cursoClasse = $turno?->cursoClasse;
        $cursoTutelado = $cursoClasse?->cursoTutelado;

        return [
            'colegio' => (string) $cursoTutelado?->instituicaoCurso?->instituicao_id,
            'cursoTutelado' => (string) $cursoTutelado?->getKey(),
            'cursoClasse' => (string) $cursoClasse?->getKey(),
            'cursoClasseTurno' => (string) $turno?->getKey(),
            'turma' => (string) $turma?->getKey(),
            'grupoPap' => (string) $grupoPap->getKey(),
        ];
    }
}
