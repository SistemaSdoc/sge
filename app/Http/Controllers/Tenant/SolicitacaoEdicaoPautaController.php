<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\PautaStatus;
use App\Models\Tenant\PeriodoLancamentoNotas;
use App\Models\Tenant\SolicitacaoEdicaoPauta;
use App\Models\Tenant\TurmaDisciplinaProfessor;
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

        if ($validated['tipo'] === 'reabertura_edicao') {
            abort_unless(in_array($status?->status, ['finalizada', 'expirada'], true), 422, 'A pauta não está finalizada nem expirada.');
        }

        $solicitacao = DB::transaction(function () use ($request, $user, $validated, $auditLogger): SolicitacaoEdicaoPauta {
            TurmaDisciplinaProfessor::whereKey($validated['tdp_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $jaExiste = SolicitacaoEdicaoPauta::where('turma_disciplina_professor_id', $validated['tdp_id'])
                ->where('periodo', $validated['periodo'])
                ->where('tipo', $validated['tipo'])
                ->where('status', 'pendente')
                ->exists();

            abort_if($jaExiste, 422, 'Já tens um pedido pendente deste tipo para este período.');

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
                        'after' => $validated['tipo'] === 'extensao_prazo' ? 'Extensão de prazo' : 'Reabertura de edição',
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

        DB::transaction(function () use ($request, $actor, $solicitacao, $validated, $auditLogger): void {
            $bloqueada = SolicitacaoEdicaoPauta::whereKey($solicitacao->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_if($bloqueada->status !== 'pendente', 422, 'Esta solicitação já foi decidida.');

            $solicitacao->loadMissing([
                'turmaDisciplinaProfessor.turma.cursoClasseTurno.cursoClasse.cursoTutelado',
                'turmaDisciplinaProfessor.classeTurnoDisciplina.disciplina',
            ]);

            $changes = [
                'status' => [
                    'before' => $this->statusSolicitacaoLabel($bloqueada->status),
                    'after' => $this->statusSolicitacaoLabel($validated['decisao']),
                ],
                'observacao' => [
                    'before' => $bloqueada->observacao,
                    'after' => $validated['observacao'] ?? null,
                ],
            ];

            $solicitacao->update([
                'status' => $validated['decisao'],
                'decidido_por' => $actor->getKey(),
                'decidido_em' => now(),
                'observacao' => $validated['observacao'] ?? null,
                'prazo_edicao_ate' => $validated['prazo_edicao_ate'] ?? null,
            ]);

            if ($validated['decisao'] === 'aprovada') {
                $pauta = PautaStatus::where('turma_disciplina_professor_id', $solicitacao->turma_disciplina_professor_id)
                    ->where('periodo', $solicitacao->periodo);

                $estadoAntes = $pauta->value('status');

                if (in_array($estadoAntes, ['finalizada', 'expirada'], true)) {
                    $pauta->update([
                        'status' => 'rascunho',
                        'finalizada_em' => null,
                        'finalizada_automaticamente' => false,
                    ]);

                    $changes['estado_pauta'] = [
                        'before' => $estadoAntes === 'finalizada' ? 'Finalizada' : 'Expirada',
                        'after' => 'Rascunho',
                    ];
                }

                $prazoAnterior = null;

                if ($solicitacao->tipo === 'extensao_prazo') {
                    $instituicaoId = $solicitacao->turmaDisciplinaProfessor
                        ->turma->cursoClasseTurno->cursoClasse->cursoTutelado->instituicao_tutora_id;

                    $prazo = PeriodoLancamentoNotas::where('instituicao_id', $instituicaoId)
                        ->where('periodo', $solicitacao->periodo);

                    $prazoAnterior = $prazo->value('data_limite');
                    $prazo->update(['data_limite' => $validated['prazo_edicao_ate']]);
                }

                $changes['prazo_edicao_ate'] = [
                    'before' => $prazoAnterior,
                    'after' => $validated['prazo_edicao_ate'],
                ];
            }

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

        if ($validated['decisao'] === 'rejeitada') {
            return back()->with('success', 'Decisão registada.');
        }

        return back()->with('success', $solicitacao->tipo === 'extensao_prazo'
            ? "Extensão aprovada até {$validated['prazo_edicao_ate']}. O professor já pode lançar."
            : 'Reabertura aprovada. O professor pode editar até o prazo definido.');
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
