<?php

declare(strict_types=1);

namespace App\Services\Central;

use App\Enums\TenantStatus;
use App\Models\Central\AnoLectivo;
use App\Models\Central\Tenant;
use App\Models\Tenant\Professor;
use App\Models\Tenant\TurmaAluno;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class RelatorioNacionalService
{
    private const SEM_LOCAL = 'Não definido';

    // Tempo em segundos que os dados consolidados ficam na cache
    private const VALIDADE_SEGUNDOS = 600;

    private const CHAVE_CACHE = 'relatorio-nacional';

    public function gerar(array $filtros): array
    {
        $base = $this->base();
        $tenants = collect($base['tenants']);
        $anoNome = (string) $filtros['ano'];

        $inst = $this->filtrar($tenants, $filtros);
        $doAno = fn (array $t): array => $t['anos'][$anoNome] ?? ['total' => 0, 'F' => 0, 'M' => 0];

        $porProvincia = $filtros['provincia'] === 'todas';

        return [
            'totais' => [
                'colegios' => $inst->where('tipo', 'colegio')->count(),
                'institutos' => $inst->where('tipo', 'instituto')->count(),
                'alunos' => $inst->sum(fn ($t) => $doAno($t)['total']),
                'professores' => $inst->sum('professores'),
            ],
            'genero' => [
                'feminino' => $inst->sum(fn ($t) => $doAno($t)['F']),
                'masculino' => $inst->sum(fn ($t) => $doAno($t)['M']),
            ],
            'evolucao' => $inst
                ->flatMap(fn ($t) => collect($t['anos'])->map(fn ($a, $ano) => ['ano' => (string) $ano, 'total' => $a['total']]))
                ->groupBy('ano')
                ->map(fn ($g, $ano) => ['ano' => $ano, 'alunos' => $g->sum('total')])
                ->sortBy('ano')
                ->values()
                ->take(-5)
                ->values(),
            'agrupamento' => $porProvincia ? 'Província' : 'Município',
            'provincias' => $inst
                ->groupBy(fn ($t) => ($porProvincia ? $t['provincia'] : $t['municipio']) ?: self::SEM_LOCAL)
                ->map(fn ($g, $nome) => [
                    'nome' => $nome,
                    'colegios' => $g->where('tipo', 'colegio')->sum(fn ($t) => $doAno($t)['total']),
                    'institutos' => $g->where('tipo', 'instituto')->sum(fn ($t) => $doAno($t)['total']),
                ])
                ->sortByDesc(fn ($p) => $p['colegios'] + $p['institutos'])
                ->values(),
            'classes' => $this->classes($inst, $anoNome),
            'reportaram' => $inst->where('lido', true)->count(),
            'actualizado_em' => $base['gerado_em'],
            'ilustrativo' => false,
        ];
    }

    public function opcoes(array $filtros): array
    {
        $tenants = collect($this->base()['tenants']);

        $municipios = $tenants
            ->when($filtros['provincia'] !== 'todas', fn ($c) => $c->filter(
                fn ($t) => $this->local($t['provincia']) === $filtros['provincia']
            ))
            ->map(fn ($t) => $this->local($t['municipio']))
            ->unique()
            ->sort()
            ->values();

        $opcao = fn ($v) => ['value' => (string) $v, 'label' => (string) $v];

        return [
            'anos' => collect($this->anos())->map($opcao)->values()->all(),
            'provincias' => collect([['value' => 'todas', 'label' => 'Todas']])
                ->concat(collect(config('angola.provincias'))->push(self::SEM_LOCAL)->map($opcao))
                ->all(),
            'municipios' => collect([['value' => 'todos', 'label' => 'Todos']])
                ->concat($municipios->map($opcao))
                ->all(),
            'tipos' => [
                ['value' => 'todos', 'label' => 'Todos'],
                ['value' => 'colegio', 'label' => 'Colégios'],
                ['value' => 'instituto', 'label' => 'Institutos'],
            ],
        ];
    }

    /** Anos lectivos existentes nos tenants, do mais recente para o mais antigo. */
    public function anos(): array
    {
        $anos = collect($this->base()['tenants'])
            ->flatMap(fn ($t) => array_keys($t['anos']))
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        if ($anos === []) {
            $anos = AnoLectivo::orderByDesc('nome')->pluck('nome')->all();
        }

        return $anos;
    }

    private function filtrar(Collection $tenants, array $f): Collection
    {
        return $tenants
            ->when($f['provincia'] !== 'todas', fn ($c) => $c->filter(
                fn ($t) => $this->local($t['provincia']) === $f['provincia']
            ))
            ->when($f['municipio'] !== 'todos', fn ($c) => $c->filter(
                fn ($t) => $this->local($t['municipio']) === $f['municipio']
            ))
            ->when($f['tipo'] !== 'todos', fn ($c) => $c->where('tipo', $f['tipo']))
            ->values();
    }

    private function classes(Collection $inst, string $anoNome): array
    {
        $soma = [];

        foreach ($inst as $t) {
            foreach ($t['classes'][$anoNome] ?? [] as $classe => $n) {
                $soma[$classe] = ($soma[$classe] ?? 0) + $n;
            }
        }

        uksort($soma, 'strnatcmp');

        return collect($soma)
            ->map(fn ($n, $c) => ['classe' => (string) $c, 'alunos' => $n])
            ->values()
            ->all();
    }

    private function local(?string $valor): string
    {
        return $valor ?: self::SEM_LOCAL;
    }

    /**
     * Dados consolidados de todos os tenants, guardados na cache partilhada do Laravel.
     * Só guarda se pelo menos um tenant tiver sido lido, para não fixar uma leitura vazia.
     */
    private function base(): array
    {
        $guardado = Cache::get(self::CHAVE_CACHE);

        if (is_array($guardado) && collect($guardado['tenants'] ?? [])->contains('lido', true)) {
            return $guardado;
        }

        $dados = $this->lerTodos();

        if (collect($dados['tenants'])->contains('lido', true)) {
            Cache::put(self::CHAVE_CACHE, $dados, self::VALIDADE_SEGUNDOS);
        }

        return $dados;
    }

    /** Lê todos os tenants. Corre sem cache. */
    private function lerTodos(): array
    {
        // Os anos lectivos estão só na base central: lê-se o mapa id => nome antes de entrar em cada tenant
        $nomesAnos = AnoLectivo::pluck('nome', 'id')->all();

        $tenants = Tenant::query()
            ->whereIn('status', [TenantStatus::ACTIVE, TenantStatus::TRIAL, TenantStatus::SUSPENDED])
            ->get()
            ->map(function (Tenant $tenant) use ($nomesAnos): array {
                $linha = [
                    'provincia' => null,
                    'municipio' => null,
                    'tipo' => null,
                    'lido' => false,
                    'professores' => 0,
                    'anos' => [],
                    'classes' => [],
                ];

                try {
                    return $tenant->run(fn () => array_merge(
                        $linha,
                        $this->lerTenant($nomesAnos),
                        ['lido' => true],
                    ));
                } catch (Throwable $exception) {
                    Log::warning('Relatório nacional: não foi possível ler o tenant.', [
                        'tenant_id' => $tenant->getTenantKey(),
                        'exception' => $exception,
                    ]);

                    return $linha;
                }
            })
            ->values()
            ->all();

        return ['tenants' => $tenants, 'gerado_em' => now()->format('d/m/Y H:i')];
    }

    /** Corre dentro do contexto do tenant. Agrupa pelo ano_lectivo_id e converte para o nome. */
    private function lerTenant(array $nomesAnos): array
    {
        $instituicao = DB::table('instituicoes')->whereNull('deleted_at')->first();
        $temMunicipio = Schema::hasColumn('instituicoes', 'municipio');

        $anos = [];

        $this->turmaAlunoBase()
            ->leftJoin('inscricoes', 'inscricoes.id', '=', 'alunos.inscricao_id')
            ->leftJoin('candidatos', 'candidatos.id', '=', 'inscricoes.candidato_id')
            ->selectRaw('turma_aluno.ano_lectivo_id as ano_id, UPPER(LEFT(candidatos.genero, 1)) as sexo, COUNT(DISTINCT turma_aluno.aluno_id) as total')
            ->groupBy('ano_id', 'sexo')
            ->get()
            ->each(function ($r) use (&$anos, $nomesAnos) {
                $nome = $nomesAnos[$r->ano_id] ?? null;

                if ($nome === null) {
                    return;
                }

                $anos[$nome] ??= ['total' => 0, 'F' => 0, 'M' => 0];
                $anos[$nome]['total'] += $r->total;

                if (in_array($r->sexo, ['F', 'M'], true)) {
                    $anos[$nome][$r->sexo] += $r->total;
                }
            });

        $classes = [];

        $this->turmaAlunoBase()
            ->join('turmas', 'turmas.id', '=', 'turma_aluno.turma_id')
            ->join('curso_classe_turno', 'curso_classe_turno.id', '=', 'turmas.curso_classe_turno_id')
            ->join('curso_classe', 'curso_classe.id', '=', 'curso_classe_turno.curso_classe_id')
            ->join('classes', 'classes.id', '=', 'curso_classe.classe_id')
            ->selectRaw('turma_aluno.ano_lectivo_id as ano_id, classes.nome as classe, COUNT(DISTINCT turma_aluno.aluno_id) as total')
            ->groupBy('ano_id', 'classe')
            ->get()
            ->each(function ($r) use (&$classes, $nomesAnos) {
                $nome = $nomesAnos[$r->ano_id] ?? null;

                if ($nome !== null) {
                    $classes[$nome][$r->classe] = $r->total;
                }
            });

        return [
            'tipo' => $instituicao?->tipo,
            'provincia' => $instituicao?->provincia,
            'municipio' => $temMunicipio ? $instituicao?->municipio : null,
            'professores' => Professor::count(),
            'anos' => $anos,
            'classes' => $classes,
        ];
    }

    private function turmaAlunoBase()
    {
        return TurmaAluno::query()
            ->join('alunos', 'alunos.id', '=', 'turma_aluno.aluno_id')
            ->whereNull('alunos.deleted_at')
            ->whereNotNull('turma_aluno.ano_lectivo_id');
    }
}