<?php

declare(strict_types=1);

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Services\Central\RelatorioNacionalService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RelatorioNacionalController extends Controller
{
    public function index(Request $request, RelatorioNacionalService $service): Response
    {
        $anos = $service->anos();

        $filtros = [
            'ano'       => (string) $request->input('ano', $anos[0] ?? ''),
            'provincia' => $request->input('provincia', 'todas'),
            'municipio' => $request->input('municipio', 'todos'),
            'tipo'      => $request->input('tipo', 'todos'),
        ];

        return Inertia::render('central/ministerio/index', [
            'filtros' => $filtros,
            'opcoes'  => $service->opcoes($filtros),
            'dados'   => $service->gerar($filtros),
        ]);
    }
}