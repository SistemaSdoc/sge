<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\PautaStatus;
use App\Models\Tenant\PeriodoLancamentoNotas;
use App\Models\Tenant\SolicitacaoEdicaoPauta;
use App\Models\Tenant\User;
use App\Services\Tenant\TenantAuditLogger;
use App\Traits\NotificaProfessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class SolicitacaoEdicaoPautaController extends Controller
{
    use NotificaProfessor;

    /**
     * Display a listing of the resource.
     */
    // App/Http/Controllers/SolicitacaoEdicaoPautaController.php
    public function index(Request $request)
    {

        $this->authorize('viewAny', SolicitacaoEdicaoPauta::class);

        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        abort_unless($request->user()->hasAnyRole(['Director', 'Subdirector']), 403);

        $solicitacoes = SolicitacaoEdicaoPauta::with([
            'turmaDisciplinaProfessor.turma.cursoClasseTurno.cursoClasse.cursoTutelado',
            'turmaDisciplinaProfessor.classeTurnoDisciplina.disciplina',
            'professor',
        ])
            ->where('status', 'pendente')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'tipo' => $s->tipo,
                'periodo' => $s->periodo,
                'motivo' => $s->motivo,
                'created_at' => $s->created_at->format('d/m/Y H:i'),
                'professor' => $s->professor->nome ?? '—',
                'disciplina' => $s->turmaDisciplinaProfessor->classeTurnoDisciplina->disciplina->nome ?? '—',
                'turma' => $s->turmaDisciplinaProfessor->turma->nome ?? '—',
                'link_prazos' => route('tenant.dashboard.instituicoes.prazos-lancamento-notas.edit', [
                    'instituicao' => $s->turmaDisciplinaProfessor->turma->cursoClasseTurno->cursoClasse->cursoTutelado->instituicaoCurso?->instituicao_id
                        ?? $s->turmaDisciplinaProfessor->turma->cursoClasseTurno->cursoClasse->cursoTutelado->instituicao_tutora_id,
                ]),
            ]);

        return Inertia::render('tenant/pautas/solicitacoes/index', [
            'solicitacoes' => $solicitacoes,
            'instituicao' => [
                'id' => $user->instituicao->id,
            ],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, TenantAuditLogger $auditLogger): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        abort_if($user->hasAnyRole(['Director', 'Subdirector']), 403);
        abort_unless($user->can('pautas.solicitarEdicao'), 403);

        $validated = $request->validate([
            'tdp_id' => 'required|exists:turma_disciplina_professor,id',
            'periodo' => 'required|integer|in:1,2,3,4',
            'motivo' => 'required|string|max:500',
            'tipo' => 'required|in:reabertura_edicao,extensao_prazo',
        ]);

        // Verificar se o estado da pauta justifica o tipo de solicitação
        $status = PautaStatus::where('turma_disciplina_professor_id', $validated['tdp_id'])
            ->where('periodo', $validated['periodo'])
            ->first();

        $estaFinalizada = $status?->status === 'finalizada';
        $estaExpirada = $status?->status === 'expirada';

        if ($validated['tipo'] === 'reabertura_edicao') {
            abort_unless($estaFinalizada || $estaExpirada, 422, 'A pauta não está finalizada nem expirada.');
        }

        // Verificar duplicado filtrando por tipo
        $jaExiste = SolicitacaoEdicaoPauta::where('turma_disciplina_professor_id', $validated['tdp_id'])
            ->where('periodo', $validated['periodo'])
            ->where('tipo', $validated['tipo'])
            ->where('status', 'pendente')
            ->exists();

        abort_if($jaExiste, 422, 'Já tens um pedido pendente deste tipo para este período.');

        $solicitacao = DB::transaction(function () use ($request, $user, $validated, $auditLogger): SolicitacaoEdicaoPauta {
            $solicitacao = SolicitacaoEdicaoPauta::create([
                'turma_disciplina_professor_id' => $validated['tdp_id'],
                'periodo' => $validated['periodo'],
                'tipo' => $validated['tipo'],
                'professor_user_id' => $user->getKey(),
                'motivo' => $validated['motivo'],
                'status' => 'pendente',
            ]);

            $solicitacao->load([
                'professor',
                'turmaDisciplinaProfessor.turma.cursoClasseTurno.cursoClasse.cursoTutelado',
                'turmaDisciplinaProfessor.classeTurnoDisciplina.disciplina',
            ]);

            $auditLogger->record(
                $request,
                $user,
                AuditEvent::ACTION_GRADE_EDIT_REQUESTED,
                $solicitacao,
                $this->auditSolicitacaoLabel($solicitacao),
                [
                    'tipo' => [
                        'before' => null,
                        'after' => $validated['tipo'] === 'extensao_prazo'
                            ? 'Extensão de prazo'
                            : 'Reabertura de edição',
                    ],
                    'periodo' => ['before' => null, 'after' => $validated['periodo']],
                    'motivo' => ['before' => null, 'after' => $validated['motivo']],
                    'status' => ['before' => null, 'after' => 'Pendente'],
                ],
            );

            return $solicitacao;
        });

        $this->notificarSolicitacaoEdicaoPauta($solicitacao);

        return back()->with('success', 'Pedido enviado ao director.');
    }

    // Decidir uma solicitação de edição de pauta (aprovada ou rejeitada)
    public function decidir(
        Request $request,
        SolicitacaoEdicaoPauta $solicitacao,
        TenantAuditLogger $auditLogger,
    ): RedirectResponse {
        abort_unless($request->user()->hasAnyRole(['Director', 'Subdirector']), 403);

        $validated = $request->validate([
            'decisao' => 'required|in:aprovada,rejeitada',
            'observacao' => 'nullable|string|max:500',
            'prazo_edicao_ate' => 'required_if:decisao,aprovada|nullable|date|after:now',
        ]);

        /** @var User $actor */
        $actor = Auth::guard('tenant')->user();
        $statusAnterior = $solicitacao->status;
        $observacaoAnterior = $solicitacao->observacao;
        $solicitacao->loadMissing([
            'turmaDisciplinaProfessor.turma.cursoClasseTurno.cursoClasse.cursoTutelado',
            'turmaDisciplinaProfessor.classeTurnoDisciplina.disciplina',
        ]);

        DB::transaction(function () use (
            $request,
            $actor,
            $solicitacao,
            $validated,
            $auditLogger,
            $statusAnterior,
            $observacaoAnterior,
        ): void {
            $estadoPautaAntes = PautaStatus::query()
                ->where('turma_disciplina_professor_id', $solicitacao->turma_disciplina_professor_id)
                ->where('periodo', $solicitacao->periodo)
                ->value('status');
            $prazoAnterior = null;
            $instituicaoId = null;

            if ($validated['decisao'] === 'aprovada' && $solicitacao->tipo === 'extensao_prazo') {
                $instituicaoId = $solicitacao->turmaDisciplinaProfessor
                    ->turma->cursoClasseTurno->cursoClasse->cursoTutelado->instituicao_tutora_id;
                $prazoAnterior = PeriodoLancamentoNotas::query()
                    ->where('instituicao_id', $instituicaoId)
                    ->where('periodo', $solicitacao->periodo)
                    ->value('data_limite');
            }

            $solicitacao->update([
                'status' => $validated['decisao'],
                'decidido_por' => $actor->getKey(),
                'decidido_em' => now(),
                'observacao' => $validated['observacao'] ?? null,
                'prazo_edicao_ate' => $validated['prazo_edicao_ate'] ?? null,
            ]);

            $changes = [
                'status' => [
                    'before' => $this->statusSolicitacaoLabel($statusAnterior),
                    'after' => $this->statusSolicitacaoLabel($validated['decisao']),
                ],
                'observacao' => [
                    'before' => $observacaoAnterior,
                    'after' => $validated['observacao'] ?? null,
                ],
            ];

            if ($validated['decisao'] === 'aprovada') {
                PautaStatus::where('turma_disciplina_professor_id', $solicitacao->turma_disciplina_professor_id)
                    ->where('periodo', $solicitacao->periodo)
                    ->whereIn('status', ['finalizada', 'expirada'])
                    ->update([
                        'status' => 'rascunho',
                        'finalizada_em' => null,
                        'finalizada_automaticamente' => false,
                    ]);

                if ($estadoPautaAntes !== null && in_array($estadoPautaAntes, ['finalizada', 'expirada'], true)) {
                    $changes['estado_pauta'] = [
                        'before' => $estadoPautaAntes === 'finalizada' ? 'Finalizada' : 'Expirada',
                        'after' => 'Rascunho',
                    ];
                }

                if ($solicitacao->tipo === 'extensao_prazo') {
                    PeriodoLancamentoNotas::where('instituicao_id', $instituicaoId)
                        ->where('periodo', $solicitacao->periodo)
                        ->update(['data_limite' => $validated['prazo_edicao_ate']]);

                    $changes['prazo_edicao_ate'] = [
                        'before' => $prazoAnterior,
                        'after' => $validated['prazo_edicao_ate'],
                    ];
                } else {
                    $changes['prazo_edicao_ate'] = [
                        'before' => null,
                        'after' => $validated['prazo_edicao_ate'],
                    ];
                }
            }

            $solicitacao->refresh();
            $auditLogger->record(
                $request,
                $actor,
                $validated['decisao'] === 'aprovada'
                    ? AuditEvent::ACTION_GRADE_EDIT_APPROVED
                    : AuditEvent::ACTION_GRADE_EDIT_REJECTED,
                $solicitacao,
                $this->auditSolicitacaoLabel($solicitacao),
                $changes,
            );
        });

        $solicitacao->loadMissing('professor');
        $this->notificarDecisaoEdicaoPauta($solicitacao);

        if ($validated['decisao'] === 'aprovada' && $solicitacao->tipo === 'extensao_prazo') {
            return back()->with('success', "Extensão aprovada até {$validated['prazo_edicao_ate']}. O professor já pode lançar.");
        }

        if ($validated['decisao'] === 'aprovada') {
            return back()->with('success', 'Reabertura aprovada. O professor pode editar até o prazo definido.');
        }

        return back()->with('success', 'Decisão registada.');
    }

    private function auditSolicitacaoLabel(SolicitacaoEdicaoPauta $solicitacao): string
    {
        $tdp = $solicitacao->turmaDisciplinaProfessor;

        return collect([
            $solicitacao->tipo === 'extensao_prazo' ? 'Extensão de prazo' : 'Reabertura de pauta',
            $tdp?->turma?->nome,
            $tdp?->classeTurnoDisciplina?->disciplina?->nome,
            "{$solicitacao->periodo}.º trimestre",
        ])->filter()->implode(' — ');
    }

    private function statusSolicitacaoLabel(string $status): string
    {
        return match ($status) {
            'pendente' => 'Pendente',
            'aprovada' => 'Aprovada',
            'rejeitada' => 'Rejeitada',
            default => $status,
        };
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create() {}

    // Director decide
    // public function decidir(Request $request, SolicitacaoEdicaoPauta $solicitacao)
    // {
    //     Gate::authorize('decidirSolicitacaoEdicao'); // permissão do director

    //     $validated = $request->validate([
    //         'decisao' => 'required|in:aprovada,rejeitada',
    //         'observacao' => 'nullable|string|max:500',
    //     ]);

    //     $solicitacao->update([
    //         'status' => $validated['decisao'],
    //         'decidido_por' => Auth::guard('tenant')->id(),
    //         'decidido_em' => now(),
    //         'observacao' => $validated['observacao'],
    //     ]);

    //     // Se aprovada: apenas a flag muda, o professor pode voltar a salvar
    //     // Notificar professor
    //     // $solicitacao->professor->notify(new DecisaoEdicaoNotification($solicitacao));

    //     return back()->with('success', 'Decisão registada.');
    // }
}
