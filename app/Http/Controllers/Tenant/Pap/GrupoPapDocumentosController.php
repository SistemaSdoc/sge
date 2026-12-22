<?php

namespace App\Http\Controllers\Tenant\Pap;

use App\Http\Controllers\Controller;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\User;
use App\Services\Tenant\Pap\Consultas\PrepararGrupoPapDetalhePageService;
use App\Services\Tenant\Pap\DocumentoPapConteudoService;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Apresenta a secção de documentos de um grupo PAP. */
class GrupoPapDocumentosController extends Controller
{
    /**
     * Recebe o service que prepara os dados comuns do detalhe PAP.
     */
    public function __construct(
        private readonly PrepararGrupoPapDetalhePageService $prepararGrupoPapDetalhePageService,
        private readonly DocumentoPapConteudoService $documentoPapConteudoService,
    ) {}

    /**
     * Renderiza a página de documentos do grupo PAP.
     */
    public function __invoke(Request $request, GrupoPap $grupoPap): Response
    {
        return Inertia::render(
            'tenant/cursos-tutelados/classes/turnos/turmas/pap/documentos/index',
            $this->prepararGrupoPapDetalhePageService->preparar($grupoPap, $request),
        );
    }

    /**
     * Descarrega um documento PAP disponível para o grupo.
     */
    public function download(GrupoPap $grupoPap, string $documento): StreamedResponse
    {
        $user = Auth::guard('tenant')->user();

        abort_unless($user instanceof User, 403);

        Gate::forUser($user)->authorize('view', $grupoPap);

        [$conteudo, $nomeFicheiro] = $this->resolverDocumento($grupoPap, $documento);

        return response()->streamDownload(
            static function () use ($conteudo): void {
                echo $conteudo;
            },
            $nomeFicheiro,
            ['Content-Type' => 'application/pdf'],
        );
    }

    /**
     * Apresenta no navegador um documento PAP disponível para o grupo.
     */
    public function visualizar(GrupoPap $grupoPap, string $documento): HttpResponse
    {
        $user = Auth::guard('tenant')->user();

        abort_unless($user instanceof User, 403);

        Gate::forUser($user)->authorize('view', $grupoPap);

        [$conteudo, $nomeFicheiro] = $this->resolverDocumento($grupoPap, $documento);

        return response(
            $conteudo,
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.$nomeFicheiro.'"',
            ],
        );
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolverDocumento(GrupoPap $grupoPap, string $documento): array
    {
        $grupoPap->loadMissing('turma.cursoClasseTurno.cursoClasse.cursoTutelado');

        $cursoTutelado = $grupoPap->turma?->cursoClasseTurno?->cursoClasse?->cursoTutelado;

        abort_unless($cursoTutelado instanceof CursoTutelado, 404);

        [$campo, $nomeFicheiro] = match ($documento) {
            'criterios-pap' => ['criterios_pap_path', 'criterios-pap.pdf'],
            'manual-pt' => ['manual_pt_path', 'manual-pt.pdf'],
            'estrutura-trabalho-pap' => ['estrutura_trabalho_pap_path', 'estrutura-trabalho-pap.pdf'],
            default => abort(404),
        };

        return [
            $this->documentoPapConteudoService->obterConteudo($cursoTutelado, $campo),
            $nomeFicheiro,
        ];
    }
}
