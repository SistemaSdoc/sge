<?php

namespace App\Services\Tenant;

use App\Models\Tenant\Aluno;
use App\Models\Tenant\DocumentoEmitido;
use App\Models\Tenant\Turma;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class DocumentoEmitidoService
{
    /**
     * Regista uma emissão de documento. Chama isto logo a seguir a qualquer
     * geração bem-sucedida no DocumentosController (depois das validações
     * de "sem notas lançadas", para só contar o que foi mesmo gerado).
     *
     * Exemplo:
     *   $pdf = $this->certificadoService->gerarPdf($aluno, $turma);
     *   app(DocumentoEmitidoService::class)->registar(
     *       tipo: 'certificado',
     *       aluno: $aluno,
     *       turma: $turma,
     *   );
     */
    public function registar(
        string $tipo,
        ?Aluno $aluno = null,
        ?Turma $turma = null,
        ?string $subtipo = null,
        ?string $geradoPorUuid = null,
        bool $usarUtilizadorAutenticado = true,
    ): DocumentoEmitido {
        $attributes = [
            'tipo' => $tipo,
            'subtipo' => $subtipo,
            'aluno_id' => $aluno?->id,
            'turma_id' => $turma?->id,
        ];

        if (Schema::hasColumn('documentos_emitidos', 'gerado_por_uuid')) {
            $utilizadorUuid = $geradoPorUuid ?? ($usarUtilizadorAutenticado ? auth('tenant')->id() : null);

            if ($utilizadorUuid !== null) {
                $attributes['gerado_por_uuid'] = $utilizadorUuid;
            }
        } else {
            Log::warning('A coluna documentos_emitidos.gerado_por_uuid não existe; a emissão será registada sem o emissor.', [
                'tenant_id' => tenancy()->tenant?->getTenantKey(),
            ]);
        }

        return DocumentoEmitido::create($attributes);
    }

    /**
     * Devolve [['label' => ..., 'valor' => ...], ...] pronto para o gráfico,
     * agrupado por tipo, nos últimos N dias.
     */
    public function contarTodosTipos(int $dias = 30): array
    {
        $rotulos = [
            'declaracao_sem_notas' => 'Declarações',
            'certificado' => 'Certificados',
            'pauta' => 'Pautas',
        ];

        return DocumentoEmitido::where('created_at', '>=', now()->subDays($dias))
            ->get()
            ->groupBy('tipo')
            ->map(fn ($grupo, $tipo) => [
                'label' => $rotulos[$tipo] ?? ucfirst($tipo),
                'valor' => $grupo->count(),
            ])
            ->values()
            ->all();
    }
}
