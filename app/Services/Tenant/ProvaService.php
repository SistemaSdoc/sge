<?php

namespace App\Services\Tenant;

use App\Models\Tenant\Disciplina;
use App\Models\Tenant\PrazoProva;
use App\Models\Tenant\SubmissaoProva;
use App\Models\Tenant\Turma;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProvaService
{
    public function __construct(
        private readonly ProvaStorageService $storage,
    ) {}

    /**
     * Submete uma prova (cria nova versão ou substitui).
     *
     * Compressão + encriptação dos 2 ficheiros (prova + chave) são feitas
     * no ProvaStorageService antes de gravar na BD.
     *
     * @param  bool  $permitirPrazoExtra  Autoriza submissão fora do prazo
     *                                    (justificativa aceite ou reenvio pós-rejeição)
     *
     * @throws Exception
     */
    public function submeterProva(
        PrazoProva $prazo,
        string $professorId,
        string $turmaId,
        $arquivoProva,
        $arquivoChave,
        ?string $comentario = null,
        bool $permitirPrazoExtra = false,
    ): SubmissaoProva {
        Log::info('SERVICE - Iniciando submeterProva', [
            'prazo_id' => $prazo->id,
            'professor_id' => $professorId,
            'turma_id' => $turmaId,
            'comentario' => $comentario,
            'permitir_prazo_extra' => $permitirPrazoExtra,
        ]);

        // ── 1. Validar prazo ──
        if (! $permitirPrazoExtra && ! $prazo->isAberto()) {
            Log::warning('SERVICE - Prazo não está aberto', [
                'prazo_id' => $prazo->id,
                'status' => $prazo->status,
            ]);
            throw new Exception('Este prazo não está aberto para submissões.');
        }

        // ── 2. Verificar última submissão ──
        $ultimaSubmissao = SubmissaoProva::where('prazo_prova_id', $prazo->id)
            ->where('professor_id', $professorId)
            ->where('turma_id', $turmaId)
            ->latest('versao')
            ->first();

        $novaVersao = $ultimaSubmissao ? $ultimaSubmissao->versao + 1 : 1;

        Log::info('SERVICE - Versão calculada', [
            'versao' => $novaVersao,
            'submissao_anterior' => $ultimaSubmissao?->id,
        ]);

        // ── 3. Verificar se reenvio é permitido ──
        if ($ultimaSubmissao) {
            $reenvioPermitido = $prazo->permite_reenvio || $ultimaSubmissao->estado === 'rejeitado';

            if (! $reenvioPermitido) {
                Log::warning('SERVICE - Reenvio bloqueado', ['prazo_id' => $prazo->id]);
                throw new Exception('Reenvio não autorizado para este prazo.');
            }
        }

        // ── 4. Compressão + encriptação (2 ficheiros) ──
        $resultado = $this->storage->guardarParDeFicheiros(
            $prazo,
            $professorId,
            $turmaId,
            $novaVersao,
            $arquivoProva,
            $arquivoChave
        );

        // ── 5. Montar dados para a BD ──
        $turma = Turma::with('cursoClasseTurno.cursoClasse')->find($turmaId);

        $dados = [
            'prazo_prova_id' => $prazo->id,
            'professor_id' => $professorId,
            'disciplina_id' => $prazo->disciplina_id,
            'classe_id' => $prazo->classe_id ?? $turma?->cursoClasseTurno?->cursoClasse?->classe_id,
            'turma_id' => $turmaId,
            'caminho_prova' => $resultado['caminho_prova'],
            'caminho_chave' => $resultado['caminho_chave'],
            'versao' => $novaVersao,
            'comentario_professor' => $comentario,
            'estado' => 'pendente',
            'data_submissao' => now(),

            // Metadata de compressão/encriptação
            'tamanho_original_bytes' => $resultado['tamanho_original_bytes'],
            'tamanho_bytes' => $resultado['tamanho_bytes'],
            'comprimido' => $resultado['comprimido'],
            'encriptado' => $resultado['encriptado'],
            'algoritmo_encriptacao' => $resultado['algoritmo_encriptacao'],
        ];

        Log::info('SERVICE - Tentando criar SubmissaoProva', $dados);

        // ── 6. Persistir em transação ──
        try {
            $submissao = DB::transaction(function () use ($dados, $ultimaSubmissao): SubmissaoProva {
                $submissao = SubmissaoProva::create($dados);

                if ($ultimaSubmissao) {
                    $ultimaSubmissao->update(['estado' => 'substituido']);
                }

                return $submissao;
            });

            Log::info('SERVICE - Submissão criada', [
                'id' => $submissao->id,
                'versao' => $submissao->versao,
                'encriptado' => $submissao->encriptado,
                'comprimido' => $submissao->comprimido,
                'tamanho_original' => $submissao->tamanho_original_bytes,
                'tamanho_final' => $submissao->tamanho_bytes,
            ]);
        } catch (Exception $e) {
            // Rollback dos ficheiros físicos
            $this->storage->apagar($resultado['caminho_prova']);
            $this->storage->apagar($resultado['caminho_chave']);

            Log::error('SERVICE - Falha ao criar SubmissaoProva', [
                'error' => $e->getMessage(),
                'dados' => $dados,
            ]);

            throw $e;
        }

        return $submissao;
    }

    /**
     * Avalia (aprova/rejeita) uma submissão.
     *
     * Ao rejeitar, concede automaticamente uma janela pessoal de reenvio
     * (prazo_reenvio_ate), limitada pela data_limite global do prazo caso
     * esta ainda esteja no futuro.
     *
     * @param  int|null  $diasReenvio  Sobrescreve config('provas.dias_reenvio_rejeicao')
     */
    public function avaliarSubmissao(
        SubmissaoProva $submissao,
        string $acao,
        ?string $parecer = null,
        ?int $diasReenvio = null,
    ): SubmissaoProva {
        if (! in_array($acao, ['aprovar', 'rejeitar'])) {
            throw new Exception('Ação inválida. Use "aprovar" ou "rejeitar".');
        }

        $dados = [
            'estado' => $acao === 'aprovar' ? 'aprovado' : 'rejeitado',
            'parecer_diretor' => $parecer,
        ];

        if ($acao === 'rejeitar') {
            $dias = $diasReenvio ?? (int) config('provas.dias_reenvio_rejeicao', 7);

            $limiteGlobal = $submissao->prazo?->data_limite;
            $limiteReenvio = now()->addDays($dias);

            $dados['prazo_reenvio_ate'] = $limiteGlobal && $limiteGlobal->isAfter($limiteReenvio)
                ? $limiteGlobal
                : $limiteReenvio;

            Log::info('SERVICE - Rejeição com janela de reenvio', [
                'submissao_id' => $submissao->id,
                'prazo_id' => $submissao->prazo_prova_id,
                'prazo_global' => $limiteGlobal?->toDateTimeString(),
                'prazo_reenvio_ate' => $dados['prazo_reenvio_ate']->toDateTimeString(),
                'dias_concedidos' => $dias,
            ]);
        } else {
            // Ao aprovar, limpa qualquer janela de reenvio pendente
            $dados['prazo_reenvio_ate'] = null;
        }

        $submissao->update($dados);

        return $submissao;
    }

    /**
     * Prorroga um prazo (altera data_limite).
     */
    public function prorrogarPrazo(PrazoProva $prazo, \DateTimeInterface $novaDataLimite): PrazoProva
    {
        if ($novaDataLimite <= $prazo->data_limite) {
            throw new Exception('A nova data deve ser posterior à data limite atual.');
        }

        $prazo->update([
            'data_limite' => $novaDataLimite,
            'status' => 'aberto',
        ]);

        return $prazo;
    }

    /**
     * Fecha um prazo manualmente.
     */
    public function fecharPrazo(PrazoProva $prazo): PrazoProva
    {
        $prazo->update(['status' => 'fechado']);

        return $prazo;
    }

    /**
     * Obtém as submissões de um prazo com dados formatados para Inertia.
     */
    public function getSubmissoesParaIndex(PrazoProva $prazo, $user)
    {
        $submissoes = $prazo->submissoes()
            ->with(['professor.user', 'disciplina', 'classe', 'turma.cursoClasseTurno.cursoClasse.classe'])
            ->where('estado', '!=', 'substituido')
            ->get();

        $disciplinasPorSubmissao = $this->mapearDisciplinasPorSubmissao($submissoes);

        return $submissoes->map(function ($sub) use ($user, $disciplinasPorSubmissao) {
            return [
                'id' => $sub->id,
                'professor' => [
                    'id' => $sub->professor_id,
                    'nome' => $sub->professor?->user?->nome ?? 'N/A',
                ],
                'disciplina' => $sub->disciplina ? $sub->disciplina->only(['id', 'nome', 'sigla']) : null,
                'disciplinas' => $disciplinasPorSubmissao[$sub->id] ?? [],
                'classe' => ($sub->classe ?? $sub->turma?->cursoClasseTurno?->cursoClasse?->classe)
                    ?->only(['id', 'nome']),
                'turma' => $sub->turma ? $sub->turma->only(['id', 'nome']) : null,
                'versao' => $sub->versao,
                'comentario' => $sub->comentario_professor,
                'estado' => $sub->estado,
                'estado_label' => $sub->estado_label,
                'badge_class' => $sub->estado_badge_class,
                'data_submissao' => $sub->data_submissao?->format('d/m/Y H:i'),
                'url_prova' => $sub->url_prova,
                'url_chave' => $sub->url_chave,
                'parecer' => $sub->parecer_diretor,

                // Metadata de compressão/encriptação
                'tamanho' => $sub->tamanho_formatado,
                'tamanho_original' => $sub->tamanho_original_formatado,
                'reducao_percentual' => $sub->reducao_percentual,
                'encriptado' => (bool) $sub->encriptado,
                'comprimido' => (bool) $sub->comprimido,

                'can' => [
                    'avaliar' => $user->can('avaliar', $sub),
                ],
            ];
        });
    }

    /** @return array<string, array<int, string>> */
    public function mapearDisciplinasPorSubmissao(Collection $submissoes): array
    {
        $submissoesSemDisciplina = $submissoes->filter(
            fn (SubmissaoProva $submissao): bool => is_null($submissao->disciplina_id)
        );

        if ($submissoesSemDisciplina->isEmpty()) {
            return $submissoes->mapWithKeys(fn (SubmissaoProva $submissao): array => [
                $submissao->id => $submissao->disciplina?->nome ? [$submissao->disciplina->nome] : [],
            ])->all();
        }

        $atribuicoes = DB::table('turma_disciplina_professor as tdp')
            ->join('classe_turno_disciplina as ctd', 'tdp.classe_turno_disciplina_id', '=', 'ctd.id')
            ->whereIn('tdp.professor_id', $submissoesSemDisciplina->pluck('professor_id')->unique())
            ->whereIn('tdp.turma_id', $submissoesSemDisciplina->pluck('turma_id')->unique())
            ->select('tdp.professor_id', 'tdp.turma_id', 'ctd.disciplina_id')
            ->distinct()
            ->get();

        $nomesDisciplinas = Disciplina::query()
            ->whereIn('id', $atribuicoes->pluck('disciplina_id')->unique())
            ->pluck('nome', 'id');

        $atribuicoesPorProfessorTurma = $atribuicoes->groupBy(
            fn ($atribuicao): string => $atribuicao->professor_id.'|'.$atribuicao->turma_id
        );

        return $submissoes->mapWithKeys(function (SubmissaoProva $submissao) use (
            $atribuicoesPorProfessorTurma,
            $nomesDisciplinas
        ): array {
            if ($submissao->disciplina_id) {
                return [$submissao->id => [$submissao->disciplina?->nome ?? 'Disciplina']];
            }

            $chaveProfessorTurma = $submissao->professor_id.'|'.$submissao->turma_id;

            return [$submissao->id => $atribuicoesPorProfessorTurma
                ->get($chaveProfessorTurma, collect())
                ->map(fn ($atribuicao) => $nomesDisciplinas->get($atribuicao->disciplina_id))
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->all()];
        })->all();
    }
}
