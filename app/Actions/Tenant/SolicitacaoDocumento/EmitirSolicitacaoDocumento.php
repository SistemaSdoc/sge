<?php

namespace App\Actions\Tenant\SolicitacaoDocumento;

use App\Models\Central\Tenant;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\SolicitacaoDocumento;
use App\Models\Tenant\Turma;
use App\Models\Tenant\TurmaAluno;
use App\Services\Tenant\DocumentoPdfService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class EmitirSolicitacaoDocumento
{
    public function __construct(
        private readonly DocumentoPdfService $documentoPdfService,
    ) {}

    public function handle(SolicitacaoDocumento $solicitacao, ?string $numeroRegistro = null): void
    {
        if ($this->gerarPdf($solicitacao) === '') {
            throw new RuntimeException('O gerador não produziu o PDF do documento.');
        }

        DB::transaction(function () use ($solicitacao, $numeroRegistro): void {
            if ($solicitacao->eEspelhoNaTutela()) {
                $solicitacao->emitirPelaTutela($numeroRegistro);

                return;
            }

            $solicitacao->emitir($numeroRegistro);
        });
    }

    public function gerarPdf(SolicitacaoDocumento $solicitacao): string
    {
        return $solicitacao->eEspelhoNaTutela()
            ? $this->gerarNoTenantDeOrigem($solicitacao)
            : $this->gerarNoTenantActual($solicitacao);
    }

    private function gerarNoTenantActual(SolicitacaoDocumento $solicitacao): string
    {
        $solicitacao->loadMissing(['aluno', 'turma', 'instituicaoTutora', 'instituicaoEmissora']);

        if (! $solicitacao->aluno) {
            throw ValidationException::withMessages([
                'documento' => 'O pedido não possui os dados do aluno necessários para emitir o documento.',
            ]);
        }

        $turma = $this->turmaSolicitada($solicitacao);
        $instituicaoEmissora = $this->dadosInstituicaoEmissora($solicitacao);

        return $this->documentoPdfService->gerar(
            $solicitacao->aluno,
            $turma,
            $solicitacao->tipo_documento,
            instituicaoEmissora: $instituicaoEmissora,
        );
    }

    private function gerarNoTenantDeOrigem(SolicitacaoDocumento $solicitacao): string
    {
        if (! $solicitacao->tenant_origem_id || ! $solicitacao->solicitacao_origem_id) {
            throw ValidationException::withMessages([
                'documento' => 'Não foi possível localizar o pedido original do colégio para gerar o documento.',
            ]);
        }

        $tenantOrigem = Tenant::query()->findOrFail($solicitacao->tenant_origem_id);
        $tenantTutorId = (string) tenancy()->tenant?->getTenantKey();
        $solicitacao->loadMissing(['instituicaoTutora', 'instituicaoEmissora']);
        $instituicaoEmissora = $this->dadosInstituicaoEmissora($solicitacao);

        if (! $instituicaoEmissora) {
            throw ValidationException::withMessages([
                'documento' => 'Não foi possível identificar a instituição tutora responsável pela emissão.',
            ]);
        }

        return $tenantOrigem->runSafely(function () use ($solicitacao, $tenantTutorId, $instituicaoEmissora): string {
            $pedidoOriginal = SolicitacaoDocumento::query()
                ->whereKey($solicitacao->solicitacao_origem_id)
                ->where('tenant_tutor_id', $tenantTutorId)
                ->where('solicitacao_tutora_id', $solicitacao->getKey())
                ->firstOrFail();
            $pedidoOriginal->loadMissing(['aluno', 'turma']);

            if (! $pedidoOriginal->aluno) {
                throw ValidationException::withMessages([
                    'documento' => 'O pedido original não possui os dados académicos necessários para gerar o documento.',
                ]);
            }

            $turma = $this->turmaSolicitada($pedidoOriginal);

            return $this->documentoPdfService->gerar(
                $pedidoOriginal->aluno,
                $turma,
                $pedidoOriginal->tipo_documento,
                instituicaoEmissora: $instituicaoEmissora,
            );
        });
    }

    private function turmaSolicitada(SolicitacaoDocumento $solicitacao): Turma
    {
        if (blank($solicitacao->classe_id)) {
            if ($solicitacao->turma) {
                return $solicitacao->turma;
            }

            throw ValidationException::withMessages([
                'documento' => 'O pedido não possui os dados da turma necessários para emitir o documento.',
            ]);
        }

        $turmaAluno = TurmaAluno::query()
            ->where('aluno_id', $solicitacao->aluno_id)
            ->whereHas(
                'turma.cursoClasseTurno.cursoClasse',
                fn ($query) => $query->where('classe_id', $solicitacao->classe_id),
            )
            ->with('turma')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();

        if (! $turmaAluno?->turma) {
            throw ValidationException::withMessages([
                'classe_id' => 'Não foi encontrada uma turma do aluno para a classe solicitada.',
            ]);
        }

        return $turmaAluno->turma;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function dadosInstituicaoEmissora(SolicitacaoDocumento $solicitacao): ?array
    {
        if (! $solicitacao->emitidoPelaTutela()) {
            return null;
        }

        $instituicao = $solicitacao->instituicaoTutora
            ?? $solicitacao->instituicaoEmissora;

        if (! $instituicao instanceof Instituicao) {
            return null;
        }

        return [
            'nome' => $instituicao->nome,
            'sigla' => $instituicao->sigla,
            'tipo' => $instituicao->tipo,
            'cidade' => $instituicao->getAttribute('cidade'),
            'provincia' => $instituicao->provincia,
            'subdirector' => $instituicao->getAttribute('subdirector'),
        ];
    }
}
