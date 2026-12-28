<?php

namespace App\Services\Tenant;

use App\Models\Tenant\JustificativaNaoSubmissao;
use App\Models\Tenant\PrazoProva;
use App\Models\Tenant\Professor;
use App\Models\Tenant\SubmissaoProva;
use App\Models\Tenant\User;
use App\Notifications\Diretor\JustificativaEnviadaNotificacao;
use App\Notifications\Diretor\NovaSubmissaoNotificacao;
use App\Notifications\Diretor\PrazoExpiradoDiretorNotificacao;
use App\Notifications\Diretor\PrazosExpiradosRelatorioNotificacao;
use App\Notifications\Professor\PrazoProvaNotificacao;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PrazoNotificacaoService
{
    // ============================================================
    // NOVA SUBMISSÃO
    // ============================================================

    public function notificarDiretoresNovaSubmissao(SubmissaoProva $submissao): int
    {
        $prazo = $submissao->prazo;
        if (! $prazo) {
            Log::warning('Nova submissão sem prazo associado', ['submissao_id' => $submissao->id]);

            return 0;
        }

        $diretores = $this->buscarDiretores($prazo->instituicao_id);

        if ($diretores->isEmpty()) {
            Log::warning('Nenhum diretor para notificar sobre nova submissão', [
                'submissao_id' => $submissao->id,
                'instituicao_id' => $prazo->instituicao_id,
            ]);

            return 0;
        }

        $enviadas = 0;

        foreach ($diretores as $diretor) {
            try {
                $diretor->notify(new NovaSubmissaoNotificacao($submissao));
                $enviadas++;
            } catch (\Throwable $e) {
                Log::error('Erro ao notificar diretor sobre nova submissão', [
                    'diretor_id' => $diretor->id,
                    'submissao_id' => $submissao->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::info('Diretores notificados sobre nova submissão', [
            'submissao_id' => $submissao->id,
            'instituicao_id' => $prazo->instituicao_id,
            'quantidade' => $enviadas,
        ]);

        return $enviadas;
    }

    // ============================================================
    // NOTIFICAR PROFESSORES (criado, prorrogado, fechado, a_expirar, expirado)
    // ============================================================

    public function notificarProfessores(PrazoProva $prazo, string $tipo): int
    {
        $professores = $this->professoresElegiveis($prazo);

        if ($professores->isEmpty()) {
            Log::info('Nenhum professor elegível para notificar', [
                'prazo_id' => $prazo->id,
                'tipo' => $tipo,
            ]);

            return 0;
        }

        $enviadas = 0;

        foreach ($professores as $professor) {
            if (! $professor->user) {
                continue;
            }

            try {
                $professor->user->notify(new PrazoProvaNotificacao($prazo, $tipo, []));
                $enviadas++;
            } catch (\Throwable $e) {
                Log::error('Erro ao notificar professor', [
                    'prazo_id' => $prazo->id,
                    'professor_id' => $professor->id,
                    'user_id' => $professor->user->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::info('Notificações enviadas', [
            'prazo_id' => $prazo->id,
            'tipo' => $tipo,
            'quantidade' => $enviadas,
            'total' => $professores->count(),
        ]);

        return $enviadas;
    }

    // ============================================================
    // PRAZO EXPIRADO → DIRETORES
    // ============================================================

    public function notificarDiretoresPrazoExpirado(PrazoProva $prazo): int
    {
        if (! $prazo->instituicao_id) {
            return 0;
        }

        $diretores = $this->buscarDiretores($prazo->instituicao_id);

        if ($diretores->isEmpty()) {
            Log::warning('Nenhum diretor para notificar sobre prazo expirado', [
                'prazo_id' => $prazo->id,
            ]);

            return 0;
        }

        //  Calcular estatísticas (com as chaves corretas)
        $stats = $this->calcularEstatisticas($prazo);

        //  Construir atribuições uma vez (fora do loop)
        $atribuicoes = $this->construirAtribuicoes($prazo);

        $enviadas = 0;

        foreach ($diretores as $diretor) {
            try {
                $diretor->notify(new PrazoExpiradoDiretorNotificacao(
                    $prazo,
                    $stats['total'],            // totalProfessores
                    $stats['submeteram'],       // submeteram
                    $stats['nao_submeteram'],   // naoSubmeteram
                    $stats['justificaram'],     // justificaram
                    $atribuicoes
                ));
                $enviadas++;
            } catch (\Throwable $e) {
                Log::error('Erro ao notificar diretor sobre prazo expirado', [
                    'diretor_id' => $diretor->id,
                    'prazo_id' => $prazo->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::info('Diretores notificados sobre prazo expirado', [
            'prazo_id' => $prazo->id,
            'quantidade' => $enviadas,
            'stats' => $stats,
        ]);

        return $enviadas;
    }

    // ============================================================
    // JUSTIFICATIVA ENVIADA → DIRETORES
    // ============================================================

    public function notificarDiretoresJustificativa(JustificativaNaoSubmissao $justificativa): int
    {
        $justificativa->loadMissing('prazo');
        $instituicaoId = $justificativa->prazo?->instituicao_id;

        if (! $instituicaoId) {
            return 0;
        }

        $diretores = $this->buscarDiretores($instituicaoId);

        if ($diretores->isEmpty()) {
            return 0;
        }

        $enviadas = 0;

        foreach ($diretores as $diretor) {
            try {
                $diretor->notify(new JustificativaEnviadaNotificacao($justificativa));
                $enviadas++;
            } catch (\Throwable $e) {
                Log::error('Erro ao notificar diretor sobre justificativa', [
                    'diretor_id' => $diretor->id,
                    'justificativa_id' => $justificativa->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::info('Diretores notificados sobre justificativa', [
            'justificativa_id' => $justificativa->id,
            'quantidade' => $enviadas,
        ]);

        return $enviadas;
    }

    /**
     * Envia um único relatório de prazos expirados por instituição.
     *
     * Cada director recebe:
     * - Uma notificação na aplicação.
     * - Um único e-mail.
     * - O resumo de todos os prazos expirados nessa execução.
     *
     * @param  array<int, PrazoProva>  $prazos
     */
    public function notificarDiretoresPrazosExpirados(array $prazos): int
    {
        if (empty($prazos)) {
            return 0;
        }

        /*
         * Garantir que os dados são separados por instituição.
         * Nunca misturar relatórios de instituições diferentes.
         */
        $grupos = collect($prazos)->groupBy('instituicao_id');

        $totalDiretoresNotificados = 0;

        foreach ($grupos as $instituicaoId => $prazosInstituicao) {
            if (! $instituicaoId) {
                Log::warning('Relatório de prazos expirados ignorado: instituição não identificada.');

                continue;
            }

            $diretores = $this->buscarDiretores((string) $instituicaoId);

            if ($diretores->isEmpty()) {
                Log::warning('Nenhum director encontrado para o relatório de prazos expirados.', [
                    'instituicao_id' => $instituicaoId,
                    'quantidade_prazos' => $prazosInstituicao->count(),
                ]);

                continue;
            }

            $relatorio = [];
            $totais = [
                'total' => 0,
                'submeteram' => 0,
                'nao_submeteram' => 0,
                'justificaram' => 0,
            ];

            foreach ($prazosInstituicao as $prazo) {
                $prazo->loadMissing(['disciplina', 'classe']);

                /*
                 * Construir as atribuições apenas uma vez.
                 */
                $atribuicoes = $this->construirAtribuicoes($prazo);

                $total = count($atribuicoes);

                $submeteram = collect($atribuicoes)
                    ->where('submeteu', true)
                    ->count();

                $justificaram = collect($atribuicoes)
                    ->whereIn('justificativa_status', ['pendente', 'aceita'])
                    ->count();

                $naoSubmeteram = $total - $submeteram;

                $stats = [
                    'total' => $total,
                    'submeteram' => $submeteram,
                    'nao_submeteram' => $naoSubmeteram,
                    'justificaram' => $justificaram,
                ];

                /*
                 * Acumular os indicadores gerais da instituição.
                 */
                foreach ($stats as $chave => $valor) {
                    $totais[$chave] += $valor;
                }

                $relatorio[] = [
                    'prazo_id' => $prazo->id,
                    'titulo' => $prazo->titulo
                        ?? $prazo->tipo_prova
                        ?? 'Prazo de prova',

                    'disciplina' => $prazo->disciplina?->nome
                        ?? 'Todas as disciplinas',

                    'classe' => $prazo->classe?->nome
                        ?? 'Todas as classes',

                    'data_limite' => $prazo->data_limite?->format('d/m/Y H:i')
                        ?? '—',

                    'periodo' => $prazo->periodo ?? '—',

                    'stats' => $stats,

                    'taxa_cumprimento' => $total > 0
                        ? (int) round(($submeteram / $total) * 100)
                        : 0,

                    'atribuicoes' => $atribuicoes,
                ];
            }

            $url = '/dashboard/diretor/prazos';

            $falhas = [];

            foreach ($diretores as $diretor) {
                try {
                    $diretor->notify(
                        new PrazosExpiradosRelatorioNotificacao(
                            $relatorio,
                            $totais,
                            $url,
                        )
                    );

                    $totalDiretoresNotificados++;
                } catch (\Throwable $e) {
                    $falhas[] = [
                        'diretor_id' => $diretor->id,
                        'erro' => $e->getMessage(),
                    ];

                    Log::error('Falha ao enviar relatório consolidado de prazos expirados.', [
                        'diretor_id' => $diretor->id,
                        'instituicao_id' => $instituicaoId,
                        'erro' => $e->getMessage(),
                    ]);
                }
            }

            Log::info('Relatório consolidado de prazos expirados processado.', [
                'instituicao_id' => $instituicaoId,
                'quantidade_prazos' => count($relatorio),
                'diretores_encontrados' => $diretores->count(),
                'diretores_notificados' => $diretores->count() - count($falhas),
                'totais' => $totais,
            ]);

            /*
             * Se algum envio falhou, lançar erro para que o comando
             * não marque os prazos como processados sem sucesso.
             */
            if (! empty($falhas)) {
                throw new \RuntimeException(
                    'Não foi possível despachar o relatório para todos os directores da instituição '.$instituicaoId.'.'
                );
            }
        }

        return $totalDiretoresNotificados;
    }

    // ============================================================
    // MÉTODOS PRIVADOS
    // ============================================================

    /**
     * Lista utilizadores com role de diretor.
     */
    private function buscarDiretores(?string $instituicaoId = null): Collection
    {
        $query = User::whereHas('roles', function ($q) {
            $q->whereIn('name', ['Director', 'Subdirector', 'SuperAdmin']);
        });

        if ($instituicaoId) {
            $query->where('instituicao_id', $instituicaoId);
        }

        return $query->get();
    }

    /**
     * Lista professores elegíveis para um prazo.
     */
    private function professoresElegiveis(PrazoProva $prazo): Collection
    {
        // Prazo geral (sem disciplina)
        if (is_null($prazo->disciplina_id)) {
            $query = Professor::with('user')
                ->whereHas('user', fn ($q) => $q->where('instituicao_id', $prazo->instituicao_id))
                ->whereExists(function ($q) use ($prazo): void {
                    $q->select(DB::raw(1))
                        ->from('turma_disciplina_professor')
                        ->join('classe_turno_disciplina', 'turma_disciplina_professor.classe_turno_disciplina_id', '=', 'classe_turno_disciplina.id')
                        ->join('curso_classe_turno', 'classe_turno_disciplina.curso_classe_turno_id', '=', 'curso_classe_turno.id')
                        ->join('curso_classe', 'curso_classe_turno.curso_classe_id', '=', 'curso_classe.id')
                        ->join('classes', 'curso_classe.classe_id', '=', 'classes.id')
                        ->whereColumn('turma_disciplina_professor.professor_id', 'professores.id')
                        ->when($prazo->classe_id, fn ($query) => $query->where('curso_classe.classe_id', $prazo->classe_id))
                        ->when(
                            is_null($prazo->classe_id),
                            fn ($query) => $query->whereIn('classes.ordem', [10, 11, 12, 13])
                        );
                });

            return $query->get();
        }

        // Prazo com disciplina
        return Professor::with('user')
            ->whereExists(function ($q) use ($prazo) {
                $q->select(DB::raw(1))
                    ->from('turma_disciplina_professor')
                    ->join('classe_turno_disciplina', 'turma_disciplina_professor.classe_turno_disciplina_id', '=', 'classe_turno_disciplina.id')
                    ->join('curso_classe_turno', 'classe_turno_disciplina.curso_classe_turno_id', '=', 'curso_classe_turno.id')
                    ->join('curso_classe', 'curso_classe_turno.curso_classe_id', '=', 'curso_classe.id')
                    ->whereColumn('turma_disciplina_professor.professor_id', 'professores.id')
                    ->where('classe_turno_disciplina.disciplina_id', $prazo->disciplina_id)
                    ->when($prazo->classe_id, fn ($q) => $q->where('curso_classe.classe_id', $prazo->classe_id));
            })
            ->whereHas('user', fn ($q) => $q->where('instituicao_id', $prazo->instituicao_id))
            ->get();
    }

    /**
     * Calcula estatísticas de cumprimento.
     * Agora com atribuições (professor + turma) para contagem correta.
     */
    private function calcularEstatisticas(PrazoProva $prazo): array
    {
        $atribuicoes = $this->construirAtribuicoes($prazo);
        $total = count($atribuicoes);

        $submeteram = collect($atribuicoes)->where('submeteu', true)->count();

        $justificaram = collect($atribuicoes)
            ->whereIn('justificativa_status', ['pendente', 'aceita'])
            ->count();

        $naoSubmeteram = $total - $submeteram;

        return [
            'total' => $total,
            'submeteram' => $submeteram,
            'nao_submeteram' => $naoSubmeteram,
            'justificaram' => $justificaram,
        ];
    }

    /**
     * Constrói a lista de atribuições (professor + turma + estado).
     */
    private function construirAtribuicoes(PrazoProva $prazo): array
    {
        $atribuicoes = DB::table('turma_disciplina_professor as tdp')
            ->join('classe_turno_disciplina as ctd', 'tdp.classe_turno_disciplina_id', '=', 'ctd.id')
            ->join('curso_classe_turno as cct', 'ctd.curso_classe_turno_id', '=', 'cct.id')
            ->join('curso_classe as cc', 'cct.curso_classe_id', '=', 'cc.id')
            ->join('turmas as t', 't.curso_classe_turno_id', '=', 'cct.id')
            ->join('classes as c', 'cc.classe_id', '=', 'c.id')
            ->join('professores as p', 'p.id', '=', 'tdp.professor_id')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->where(function ($q) use ($prazo) {
                if ($prazo->disciplina_id) {
                    $q->where('ctd.disciplina_id', $prazo->disciplina_id);
                }
                if ($prazo->classe_id) {
                    $q->where('cc.classe_id', $prazo->classe_id);
                }
            })
            ->when(
                is_null($prazo->disciplina_id) && is_null($prazo->classe_id),
                fn ($q) => $q->whereIn('c.ordem', [10, 11, 12, 13])
            )
            ->where('u.instituicao_id', $prazo->instituicao_id)
            ->select(
                'p.id as professor_id',
                'u.nome as professor_nome',
                't.id as turma_id',
                't.nome as turma_nome'
            )
            ->distinct()
            ->orderBy('u.nome')
            ->orderBy('t.nome')
            ->get();

        // Submissões: última versão por (professor + turma)
        $submissoes = SubmissaoProva::where('prazo_prova_id', $prazo->id)
            ->where('estado', '!=', 'substituido')
            ->get()
            ->groupBy(fn ($s) => $s->professor_id.'|'.$s->turma_id)
            ->map(fn ($g) => $g->sortByDesc('versao')->first());

        // Justificativas: por (professor + turma)
        $justificativas = JustificativaNaoSubmissao::where('prazo_prova_id', $prazo->id)
            ->get()
            ->groupBy(fn ($j) => $j->professor_id.'|'.$j->turma_id)
            ->map(fn ($g) => $g->first());

        return $atribuicoes->map(function ($atr) use ($submissoes, $justificativas) {
            $key = $atr->professor_id.'|'.$atr->turma_id;

            return [
                'professor_nome' => $atr->professor_nome,
                'turma_nome' => $atr->turma_nome,
                'submeteu' => $submissoes->has($key),
                'justificativa_status' => $justificativas->get($key)?->status,
            ];
        })->toArray();
    }

    /**
     * Notifica cada professor UMA ÚNICA VEZ, agrupando todos os prazos
     * (disciplinas + turmas) que lhe dizem respeito.
     *
     * @param  PrazoProva[]  $prazos
     */
    public function notificarProfessoresConsolidado(array $prazos, string $tipo): int
    {
        if (empty($prazos)) {
            return 0;
        }

        // 1. Agrupar por utilizador (professor)
        $porProfessor = [];

        foreach ($prazos as $prazo) {
            $elegiveis = $this->professoresElegiveisComDisciplina($prazo);

            foreach ($elegiveis as $info) {
                $userId = $info['professor']->user?->id;
                if (! $userId) {
                    continue;
                }

                if (! isset($porProfessor[$userId])) {
                    $porProfessor[$userId] = [
                        'user' => $info['professor']->user,
                        'professor' => $info['professor'],
                        'prazos' => [],
                    ];
                }

                $porProfessor[$userId]['prazos'][] = [
                    'prazo_id' => $prazo->id,
                    'titulo' => $prazo->titulo_apresentacao,
                    'disciplina' => $info['disciplina'],
                    'turmas' => $info['turmas'],
                    'data_limite' => $prazo->data_limite?->format('d/m/Y H:i'),
                    'periodo' => $prazo->periodo,
                    'descricao' => $prazo->observacoes, // diretrizes do diretor
                ];
            }
        }

        // 2. Enviar 1 notificação por professor
        $enviadas = 0;

        foreach ($porProfessor as $userId => $bloco) {
            try {
                $bloco['user']->notify(
                    new PrazoProvaNotificacao(
                        prazo: null,
                        tipo: $tipo,
                        prazosConsolidados: $bloco['prazos'] ?? [],
                    )
                );

                $enviadas++;
            } catch (\Throwable $e) {
                Log::error('Erro ao notificar professor (consolidado)', [
                    'user_id' => $userId,
                    'tipo' => $tipo,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::info('Notificações consolidadas enviadas', [
            'tipo' => $tipo,
            'professores_notificados' => $enviadas,
            'prazos_agrupados' => count($prazos),
            'professores_elegiveis' => count($porProfessor),
        ]);

        return $enviadas;
    }

    /**
     * Retorna, por professor elegível, a disciplina e a lista de turmas
     * onde ele tem de submeter.
     *
     * @return array<int, array{professor: Professor, disciplina: string, turmas: string[]}>
     */
    private function professoresElegiveisComDisciplina(PrazoProva $prazo): array
    {
        $professores = $this->professoresElegiveis($prazo);

        if ($professores->isEmpty()) {
            return [];
        }

        $resultado = [];

        foreach ($professores as $professor) {
            $turmas = DB::table('turma_disciplina_professor as tdp')
                ->join('classe_turno_disciplina as ctd', 'tdp.classe_turno_disciplina_id', '=', 'ctd.id')
                ->join('curso_classe_turno as cct', 'ctd.curso_classe_turno_id', '=', 'cct.id')
                ->join('turmas as t', 't.curso_classe_turno_id', '=', 'cct.id')
                ->join('curso_classe as cc', 'cct.curso_classe_id', '=', 'cc.id')
                ->join('classes as c', 'cc.classe_id', '=', 'c.id')
                ->where('tdp.professor_id', $professor->id)
                ->when($prazo->disciplina_id, fn ($q) => $q->where('ctd.disciplina_id', $prazo->disciplina_id))
                ->when($prazo->classe_id, fn ($q) => $q->where('cc.classe_id', $prazo->classe_id))
                ->when(
                    is_null($prazo->disciplina_id) && is_null($prazo->classe_id),
                    fn ($q) => $q->whereIn('c.ordem', [10, 11, 12, 13])
                )
                ->pluck('t.nome')
                ->unique()
                ->values()
                ->all();

            $resultado[] = [
                'professor' => $professor,
                'disciplina' => $prazo->disciplina?->nome ?? 'Todas as disciplinas',
                'turmas' => $turmas,
            ];
        }

        return $resultado;
    }

    /**
     * Job diário — notifica prazos a expirar em 2 dias.
     */
    public function notificarAExpirar(): void
    {
        $prazos = PrazoProva::query()
            ->where('status', 'aberto')
            ->whereDate('data_limite', now()->addDays(2))
            ->get();

        if ($prazos->isEmpty()) {
            return;
        }

        $this->notificarProfessoresConsolidado(
            $prazos->all(),
            PrazoProvaNotificacao::TIPO_A_EXPIRAR
        );
    }
}
