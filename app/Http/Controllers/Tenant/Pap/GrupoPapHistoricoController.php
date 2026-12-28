<?php

namespace App\Http\Controllers\Tenant\Pap;

use App\Http\Controllers\Controller;
use App\Http\Resources\Tenant\Pap\Tema\TemaPapRevisaoResource;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\TemaPapRevisao;
use App\Services\Tenant\Pap\Consultas\PrepararGrupoPapDetalhePageService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Apresenta a secção de histórico de um grupo PAP. */
class GrupoPapHistoricoController extends Controller
{
    /**
     * Recebe o service que prepara os dados comuns do detalhe PAP.
     */
    public function __construct(
        private readonly PrepararGrupoPapDetalhePageService $prepararGrupoPapDetalhePageService,
    ) {}

    /**
     * Renderiza a página de histórico do grupo PAP.
     */
    public function __invoke(Request $request, GrupoPap $grupoPap): Response
    {
        $props = $this->prepararGrupoPapDetalhePageService->preparar($grupoPap, $request);
        $props['correcoesTemaHistorico'] = $grupoPap->revisoesTema()
            ->with('correcoes')
            ->orderBy('numero')
            ->get()
            ->map(fn (TemaPapRevisao $revisao): array => (new TemaPapRevisaoResource($revisao))
                ->resolve($request))
            ->values();

        return Inertia::render(
            'tenant/cursos-tutelados/classes/turnos/turmas/pap/historico/index',
            $props,
        );
    }
}
