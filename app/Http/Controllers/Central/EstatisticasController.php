<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Services\Central\EstatisticasService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Inertia;

class EstatisticasController extends Controller
{
    private const POR_PAGINA = 10;

    public function index(Request $request, EstatisticasService $service)
    {
        $dados = $service->gerar();

        $pagina = LengthAwarePaginator::resolveCurrentPage();

        $instituicoes = new LengthAwarePaginator(
            $dados['instituicoes']->forPage($pagina, self::POR_PAGINA)->values(),
            $dados['instituicoes']->count(),
            self::POR_PAGINA,
            $pagina,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return Inertia::render('central/estatisticas/index', [
            'totais'       => $dados['totais'],
            'por_ano'      => $dados['por_ano'],
            'instituicoes' => $instituicoes,
        ]);
    }
}