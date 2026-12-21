<?php

namespace App\Actions\Tenant\SolicitacaoDocumento;

use App\Models\Tenant\SolicitacaoDocumento as PedidoDocumento;
use App\Models\Tenant\TurmaAluno;
use App\Models\Tenant\User;
use App\Services\Tenant\CertificadoService;
use App\Services\Tenant\ElegibilidadeDocumentoService;
use App\Services\Tenant\SolicitacaoDocumento\EnviarCertificadoParaTutela;
use Illuminate\Validation\ValidationException;

class SolicitarCertificadoTutela
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        private readonly ElegibilidadeDocumentoService $elegibilidade,
        private readonly CertificadoService $certificado,
        private readonly EnviarCertificadoParaTutela $enviarParaTutela,
    ) {}

    public function handle(User $user, string $turmaAlunoId, ?string $motivo): PedidoDocumento
    {
        $matricula = TurmaAluno::query()
            ->whereKey($turmaAlunoId)
            ->whereHas('aluno.user', fn ($query) => $query->where('instituicao_id', $user->instituicao_id))
            ->with([
                'aluno.user',
                'aluno.inscricao.candidato',
                'turma.anoLectivo',
                'turma.cursoClasseTurno.cursoClasse.classe',
                'turma.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso',
            ])
            ->firstOrFail();

        $aluno = $matricula->aluno;
        $turma = $matricula->turma;
        $contextoTutela = $this->elegibilidade->contextoCertificado($aluno);

        if (! $contextoTutela || ! $contextoTutela['tutela_externa']) {
            throw ValidationException::withMessages([
                'turma_aluno_id' => 'O aluno não pertence a um curso com tutela externa activa.',
            ]);
        }

        $bloqueioNotas = $this->certificado->motivoBloqueioEmissao($aluno, $turma);

        if ($bloqueioNotas !== null) {
            throw ValidationException::withMessages(['turma_aluno_id' => $bloqueioNotas]);
        }

        $pedidoExistente = $aluno->solicitacoesDocumentos()
            ->where('tipo_documento', 'certificado')
            ->whereNotIn('status', [PedidoDocumento::STATUS_ENTREGUE, PedidoDocumento::STATUS_REJEITADO])
            ->first();

        if ($pedidoExistente) {
            if (
                $pedidoExistente->estado_tutela !== 'devolvido'
                && (
                    $pedidoExistente->data_encaminhamento
                    || in_array($pedidoExistente->estado_tutela, [
                        'solicitado',
                        'emitido',
                        'recebido_colegio',
                        'disponivel',
                        'entregue',
                    ], true)
                )
            ) {
                throw ValidationException::withMessages([
                    'turma_aluno_id' => 'Este pedido já foi encaminhado para a instituição tutora.',
                ]);
            }

            $this->enviarParaTutela->handle(
                $pedidoExistente,
                exigirAprovadoEPago: false,
            );

            return $pedidoExistente->fresh();
        }

        $cursoClasse = $turma->cursoClasseTurno?->cursoClasse;
        $cursoTutelado = $cursoClasse?->cursoTutelado;

        $pedido = PedidoDocumento::query()->create([
            'aluno_id' => $aluno->getKey(),
            'curso_id' => $cursoTutelado?->instituicaoCurso?->curso_id,
            'curso_tutelado_id' => $cursoTutelado?->getKey(),
            'turma_id' => $turma->getKey(),
            'classe_id' => $cursoClasse?->classe_id,
            'ano_lectivo_id' => $turma->ano_lectivo_id,
            'instituicao_origem_id' => $user->instituicao_id,
            'instituicao_tutora_id' => $contextoTutela['instituicao_tutora_id'],
            'tenant_tutor_id' => $contextoTutela['tenant_tutor_id'],
            'curso_tutelado_shared_id' => $contextoTutela['curso_tutelado_shared_id'],
            'instituicao_aprovadora_id' => $user->instituicao_id,
            'instituicao_emissora_id' => $contextoTutela['instituicao_tutora_id'],
            'tipo_documento' => 'certificado',
            'origem_solicitacao' => 'colegio',
            'pagamento_dispensado' => true,
            'motivo' => filled($motivo) ? trim($motivo) : 'Solicitação administrativa do colégio à tutela.',
            'status' => PedidoDocumento::STATUS_PENDENTE,
            'estado_pagamento' => 'pendente',
            'data_solicitacao' => now(),
        ]);

        $this->enviarParaTutela->handle($pedido, allowPending: true);

        return $pedido->fresh();
    }
}
