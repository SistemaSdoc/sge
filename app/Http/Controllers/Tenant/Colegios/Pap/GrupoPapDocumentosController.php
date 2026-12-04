<?php

namespace App\Http\Controllers\Tenant\Colegios\Pap;

use App\Http\Controllers\Controller;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\User;
use App\Services\Tenant\Pap\Contexto\ExecutarAcaoNoGrupoPapTutelado;
use App\Services\Tenant\Pap\DocumentoPapConteudoService;
use Closure;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GrupoPapDocumentosController extends Controller
{
    public function __construct(
        private readonly ExecutarAcaoNoGrupoPapTutelado $executarAcaoNoGrupoPapTutelado,
        private readonly DocumentoPapConteudoService $documentoPapConteudoService,
    ) {}

    /**
     * Descarrega um documento PAP do curso acessível remotamente.
     */
    public function download(
        string $colegio,
        string $cursoTutelado,
        string $cursoClasse,
        string $cursoClasseTurno,
        string $turma,
        string $grupoPap,
        string $documento,
    ): StreamedResponse {
        $user = Auth::guard('tenant')->user();

        abort_unless($user instanceof User && $user->can('grupopap.view'), 403);

        return $this->executarComDocumento(
            $colegio,
            $cursoTutelado,
            $cursoClasse,
            $cursoClasseTurno,
            $turma,
            $grupoPap,
            $user,
            $documento,
            static fn (string $conteudo, string $nomeFicheiro): StreamedResponse => response()->streamDownload(
                static function () use ($conteudo): void {
                    echo $conteudo;
                },
                $nomeFicheiro,
                ['Content-Type' => 'application/pdf'],
            ),
        );
    }

    /**
     * Apresenta no navegador um documento PAP do curso acessível remotamente.
     */
    public function visualizar(
        string $colegio,
        string $cursoTutelado,
        string $cursoClasse,
        string $cursoClasseTurno,
        string $turma,
        string $grupoPap,
        string $documento,
    ): Response {
        $user = Auth::guard('tenant')->user();

        abort_unless($user instanceof User && $user->can('grupopap.view'), 403);

        return $this->executarComDocumento(
            $colegio,
            $cursoTutelado,
            $cursoClasse,
            $cursoClasseTurno,
            $turma,
            $grupoPap,
            $user,
            $documento,
            static fn (string $conteudo, string $nomeFicheiro): Response => response(
                $conteudo,
                200,
                [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="'.$nomeFicheiro.'"',
                ],
            ),
        );
    }

    /**
     * @param  Closure(string, string): mixed  $responder
     */
    private function executarComDocumento(
        string $colegio,
        string $cursoTutelado,
        string $cursoClasse,
        string $cursoClasseTurno,
        string $turma,
        string $grupoPap,
        User $user,
        string $documento,
        Closure $responder,
    ): mixed {
        return $this->executarAcaoNoGrupoPapTutelado->executar(
            $colegio,
            $cursoTutelado,
            $cursoClasse,
            $cursoClasseTurno,
            $turma,
            $grupoPap,
            $user,
            function (GrupoPap $grupoPap) use ($documento, $responder): mixed {
                [$campo, $nomeFicheiro] = match ($documento) {
                    'criterios-pap' => ['criterios_pap_path', 'criterios-pap.pdf'],
                    'manual-pt' => ['manual_pt_path', 'manual-pt.pdf'],
                    'estrutura-trabalho-pap' => ['estrutura_trabalho_pap_path', 'estrutura-trabalho-pap.pdf'],
                    default => abort(404),
                };

                $grupoPap->loadMissing('turma.cursoClasseTurno.cursoClasse.cursoTutelado');

                $cursoTutelado = $grupoPap->turma?->cursoClasseTurno?->cursoClasse?->cursoTutelado;

                abort_unless($cursoTutelado instanceof CursoTutelado, 404);

                $conteudo = $this->documentoPapConteudoService->obterConteudo($cursoTutelado, $campo);

                return $responder($conteudo, $nomeFicheiro);
            },
        );
    }
}
