<?php

namespace App\Services\Central;

use App\Enums\TenantStatus;
use App\Models\Central\AnoLectivo;
use App\Models\Central\Tenant;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\TurmaAluno;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class EstatisticasService
{
    // alunos.situacao que conta como desistente
    private const SITUACOES_DESISTENTE = ['desistente', 'desistiu'];

    // turma_aluno.resultado_academico que conta como aprovado / reprovado
    private const RESULTADOS_APROVADO = ['transita', 'transita_com_deficiencia'];

    private const RESULTADOS_REPROVADO = ['reprovado'];

    public function gerar(): array
    {
        $nomesAnos = AnoLectivo::pluck('nome', 'id');

        $instituicoes = [];
        $porAno = [];

        Tenant::query()
            ->whereIn('status', [TenantStatus::ACTIVE, TenantStatus::TRIAL, TenantStatus::SUSPENDED])
            ->get()
            ->each(function (Tenant $tenant) use (&$instituicoes, &$porAno) {
                try {
                    $dados = $tenant->run(function () use ($tenant, &$porAno) {
                        // tipo da instituição: 'instituto' ou 'colegio'
                        $tipo = DB::table('instituicoes')
                            ->whereNull('deleted_at')
                            ->value('tipo');

                        $this->somarPorAno($porAno);

                        return $this->estatisticasDoTenant($tenant)
                            + ['tipo' => $tipo ?? 'sem_tipo'];
                    });

                    $instituicoes[] = $dados;
                } catch (Throwable $exception) {
                    Log::warning('Estatísticas: não foi possível ler o tenant.', [
                        'tenant_id' => $tenant->getTenantKey(),
                        'exception' => $exception,
                    ]);
                }
            });

        $col = collect($instituicoes)->sortByDesc('total')->values();
        $totalGeral = $col->sum('total');

        $col = $col->map(fn ($i) => $i + [
            'peso' => $totalGeral > 0 ? round($i['total'] / $totalGeral * 100, 1) : 0,
        ])->values();

        $desistentes = $col->sum('desistentes');

        return [
            'instituicoes' => $col,
            'por_ano' => $this->montarAnos($porAno, $nomesAnos),
            'totais' => [
                'instituicoes' => $col->count(),
                'colegios' => $col->where('tipo', 'colegio')->count(),
                'institutos' => $col->where('tipo', 'instituto')->count(),
                'total' => $totalGeral,
                'raparigas' => $col->sum('raparigas'),
                'rapazes' => $col->sum('rapazes'),
                'desistentes' => $desistentes,
                'reprovados' => $col->sum('reprovados'),
                'taxa_desistencia' => ($totalGeral + $desistentes) > 0
                    ? round($desistentes / ($totalGeral + $desistentes) * 100, 1)
                    : 0,
            ],
        ];
    }

    /** Corre dentro do contexto do tenant. */
    private function estatisticasDoTenant(Tenant $tenant): array
    {
        $activos = fn () => Aluno::query()->where(
            fn ($q) => $q->whereNull('alunos.situacao')
                ->orWhereNotIn('alunos.situacao', self::SITUACOES_DESISTENTE)
        );

        // contagem por género (candidatos.genero = 'F' ou 'M')
        $porGenero = fn (string $letra) => $activos()
            ->join('inscricoes', 'inscricoes.id', '=', 'alunos.inscricao_id')
            ->join('candidatos', 'candidatos.id', '=', 'inscricoes.candidato_id')
            ->where('candidatos.genero', $letra)
            ->count();

        $reprovados = $this->temResultado()
            ? $this->turmaAlunoBase()
                ->whereIn('turma_aluno.resultado_academico', self::RESULTADOS_REPROVADO)
                ->distinct()
                ->count('turma_aluno.aluno_id')
            : 0;

        return [
            'id' => (string) $tenant->getTenantKey(),
            'nome' => $tenant->instituicao_nome ?? (string) $tenant->getTenantKey(),
            'raparigas' => $porGenero('F'),
            'rapazes' => $porGenero('M'),
            'desistentes' => Aluno::whereIn('situacao', self::SITUACOES_DESISTENTE)->count(),
            'reprovados' => $reprovados,
            'total' => $activos()->count(),
        ];
    }

    /** Corre dentro do contexto do tenant. Soma, por ano lectivo, os dados deste tenant. */
    private function somarPorAno(array &$porAno): void
    {
        // Matriculados por género (só F e M; sem género não é contado)
        $this->turmaAlunoBase()
            ->join('inscricoes', 'inscricoes.id', '=', 'alunos.inscricao_id')
            ->join('candidatos', 'candidatos.id', '=', 'inscricoes.candidato_id')
            ->whereIn('candidatos.genero', ['F', 'M'])
            ->selectRaw('turma_aluno.ano_lectivo_id as ano_id, candidatos.genero as genero, COUNT(DISTINCT turma_aluno.aluno_id) as total')
            ->groupBy('ano_id', 'genero')
            ->get()
            ->each(function ($r) use (&$porAno) {
                $porAno[$r->ano_id][$r->genero] = ($porAno[$r->ano_id][$r->genero] ?? 0) + $r->total;
            });

        // Aprovados e reprovados (só se a coluna existir neste tenant)
        if ($this->temResultado()) {
            $this->turmaAlunoBase()
                ->whereNotNull('turma_aluno.resultado_academico')
                ->selectRaw('turma_aluno.ano_lectivo_id as ano_id, turma_aluno.resultado_academico as resultado, COUNT(DISTINCT turma_aluno.aluno_id) as total')
                ->groupBy('ano_id', 'resultado')
                ->get()
                ->each(function ($r) use (&$porAno) {
                    $campo = match (true) {
                        in_array($r->resultado, self::RESULTADOS_APROVADO, true) => 'aprovados',
                        in_array($r->resultado, self::RESULTADOS_REPROVADO, true) => 'reprovados',
                        default => null,
                    };

                    if ($campo) {
                        $porAno[$r->ano_id][$campo] = ($porAno[$r->ano_id][$campo] ?? 0) + $r->total;
                    }
                });
        }

        // Desistentes
        $this->turmaAlunoBase()
            ->whereIn('alunos.situacao', self::SITUACOES_DESISTENTE)
            ->selectRaw('turma_aluno.ano_lectivo_id as ano_id, COUNT(DISTINCT turma_aluno.aluno_id) as total')
            ->groupBy('ano_id')
            ->get()
            ->each(function ($r) use (&$porAno) {
                $porAno[$r->ano_id]['desistentes'] = ($porAno[$r->ano_id]['desistentes'] ?? 0) + $r->total;
            });
    }

    private function turmaAlunoBase()
    {
        return TurmaAluno::query()
            ->join('alunos', 'alunos.id', '=', 'turma_aluno.aluno_id')
            ->whereNull('alunos.deleted_at')
            ->whereNotNull('turma_aluno.ano_lectivo_id');
    }

    /** Corre dentro do contexto do tenant. */
    private function temResultado(): bool
    {
        return Schema::hasColumn('turma_aluno', 'resultado_academico');
    }

    private function montarAnos(array $porAno, Collection $nomesAnos): Collection
    {
        return collect($porAno)
            ->map(fn ($v, $id) => [
                // id como texto: o <select> da página devolve sempre texto
                'id' => (string) $id,
                'nome' => $nomesAnos[$id] ?? null,
                'raparigas' => $v['F'] ?? 0,
                'rapazes' => $v['M'] ?? 0,
                'total' => ($v['F'] ?? 0) + ($v['M'] ?? 0),
                'aprovados' => $v['aprovados'] ?? 0,
                'reprovados' => $v['reprovados'] ?? 0,
                'desistentes' => $v['desistentes'] ?? 0,
            ])
            ->sortBy(fn ($a) => ($a['nome'] ?? 'zzzz').$a['id'])
            ->values()
            ->map(fn ($a, $i) => ['ano' => $a['nome'] ?? 'Ano '.($i + 1)] + $a)
            ->values();
    }
}