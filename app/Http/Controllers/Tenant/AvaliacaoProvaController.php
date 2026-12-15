<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\SubmissaoProva;
use App\Models\Tenant\User;
use App\Notifications\Professor\SubmissaoAvaliadaNotificacao;
use App\Services\Tenant\ProvaService;
use App\Services\Tenant\TenantAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AvaliacaoProvaController extends Controller
{
    protected ProvaService $provaService;

    public function __construct(ProvaService $provaService)
    {
        $this->provaService = $provaService;
    }

    /**
     * Avalia uma submissão (aprova/rejeita).
     */
    public function update(Request $request, SubmissaoProva $submissao, TenantAuditLogger $auditLogger)
    {
        Log::info('Pedido de avaliação recebido', [
            'submissao_id' => $submissao->id,
            'estado_atual' => $submissao->estado,
            'avaliador_id' => auth()->id(),
            'instituicao_id' => auth()->user()->instituicao_id,
        ]);

        $this->authorize('avaliar', $submissao);

        // Verificação de instituição
        $instituicaoId = auth()->user()->instituicao_id;
        if ($submissao->prazo?->instituicao_id !== $instituicaoId) {
            Log::warning('Avaliação recusada: submissão de outra instituição', [
                'submissao_id' => $submissao->id,
                'avaliador_id' => auth()->id(),
                'instituicao_id_avaliador' => $instituicaoId,
                'instituicao_id_prazo' => $submissao->prazo?->instituicao_id,
            ]);

            abort(403, 'Esta submissão não pertence à sua instituição.');
        }

        $dadosValidados = $request->validate([
            'acao' => 'required|in:aprovar,rejeitar',
            'parecer' => 'required_if:acao,rejeitar|nullable|string|max:500',
        ]);

        Log::info('Avaliação validada', [
            'submissao_id' => $submissao->id,
            'estado_atual' => $submissao->estado,
            'acao' => $dadosValidados['acao'],
            'avaliador_id' => auth()->id(),
        ]);

        try {
            /** @var User $actor */
            $actor = $request->user();
            $estadoAnterior = $submissao->estado;
            $prazoReenvioAnterior = $submissao->prazo_reenvio_ate;
            $submissao = DB::transaction(function () use (
                $request,
                $actor,
                $submissao,
                $dadosValidados,
                $estadoAnterior,
                $prazoReenvioAnterior,
                $auditLogger,
            ): SubmissaoProva {
                $submissao = $this->provaService->avaliarSubmissao(
                    $submissao,
                    $dadosValidados['acao'],
                    $dadosValidados['parecer'] ?? null
                );
                $auditLogger->record(
                    $request,
                    $actor,
                    AuditEvent::ACTION_EXAM_SUBMISSION_EVALUATED,
                    $submissao,
                    "Submissão de prova v{$submissao->versao}",
                    [
                        'estado' => ['before' => $estadoAnterior, 'after' => $submissao->estado],
                        'prazo_reenvio_ate' => [
                            'before' => $prazoReenvioAnterior?->toIso8601String(),
                            'after' => $submissao->prazo_reenvio_ate?->toIso8601String(),
                        ],
                    ],
                );

                return $submissao;
            });

            // 🔥 Notificar o professor
            $professor = $submissao->professor?->user;
            if ($professor) {
                // Carregar relações necessárias para o payload
                $submissao->load([
                    'disciplina',
                    'classe',
                    'prazo.disciplina',
                    'prazo.classe',
                    'turma.cursoClasseTurno.cursoClasse.classe',
                ]);
                $disciplinas = $this->provaService->mapearDisciplinasPorSubmissao(
                    collect([$submissao]),
                )[$submissao->id] ?? [];

                $professor->notify(new SubmissaoAvaliadaNotificacao($submissao, $disciplinas));

                Log::info('📧 Notificação de avaliação enviada ao professor', [
                    'submissao_id' => $submissao->id,
                    'professor_id' => $submissao->professor_id,
                    'professor_user' => $professor->email,
                    'estado' => $submissao->estado,
                ]);
            } else {
                Log::warning('⚠️ Submissão avaliada, mas professor/user não encontrado', [
                    'submissao_id' => $submissao->id,
                ]);
            }

            Log::info('Submissão avaliada', [
                'submissao_id' => $submissao->id,
                'acao' => $dadosValidados['acao'],
                'avaliado_por' => auth()->id(),
                'instituicao_id' => $instituicaoId,
            ]);

            return back()->with('success', "Submissão {$dadosValidados['acao']}da com sucesso.");
        } catch (\Exception $e) {
            Log::error('Erro ao avaliar submissão', [
                'submissao_id' => $submissao->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', $e->getMessage());
        }
    }
}
