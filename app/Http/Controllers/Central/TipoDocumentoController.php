<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Http\Requests\Central\TipoDocumentoRequest;
use App\Models\Central\TipoDocumento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TipoDocumentoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();

        return Inertia::render('central/tipos-documentos/index', [
            'tiposDocumentos' => TipoDocumento::query()
                ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                    $query->where('codigo', 'like', "%{$search}%")
                        ->orWhere('nome', 'like', "%{$search}%");
                }))
                ->orderBy('nome')
                ->paginate(15)
                ->withQueryString(),
            'filters' => $request->only('search'),
            'categorias' => TipoDocumento::CATEGORIAS,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('central/tipos-documentos/create', [
            'categorias' => TipoDocumento::CATEGORIAS,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(TipoDocumentoRequest $request): RedirectResponse
    {
        TipoDocumento::query()->create($request->validated());

        return to_route('central.dashboard.tipos-documentos.index')
            ->with('success', 'Tipo de documento criado com sucesso.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): never
    {
        abort(404);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TipoDocumento $tipoDocumento): Response
    {
        return Inertia::render('central/tipos-documentos/edit', [
            'tipoDocumento' => $tipoDocumento,
            'categorias' => TipoDocumento::CATEGORIAS,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(TipoDocumentoRequest $request, TipoDocumento $tipoDocumento): RedirectResponse
    {
        $tipoDocumento->update($request->safe()->except('codigo'));

        return to_route('central.dashboard.tipos-documentos.index')
            ->with('success', 'Tipo de documento actualizado com sucesso.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): never
    {
        abort(404);
    }
}
