<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\ItemPagavel\StoreItemPagavelRequest;
use App\Http\Requests\Tenant\ItemPagavel\UpdateItemPagavelRequest;
use App\Models\Central\TipoDocumento;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\Documento;
use App\Models\Tenant\ItemPagavel;
use App\Enums\TipoDocumentoCodigo;
use App\Models\Tenant\AuditEvent;
use App\Services\Tenant\TenantAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class ItemPagavelController extends Controller
{
    public function index(Request $request)
    {
        // $this->authorize('viewAny', ItemPagavel::class);

        Log::info('ItemPagavelController@index - início', [
            'user_id' => $request->user()->id,
            'instituicao_id' => $request->user()->instituicao_id,
            'query_params' => $request->query(),
        ]);

        $itens = ItemPagavel::query()
            ->where('instituicao_id', $request->user()->instituicao_id)
            ->search($request->string('search')->toString())
            ->with('cursoClasse.classe:id,nome') // <- carrega também a classe para obter o nome real
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        Log::info('ItemPagavelController@index - resultado da query', [
            'total' => $itens->total(),
            'per_page' => $itens->perPage(),
            'current_page' => $itens->currentPage(),
            'ids_pagina_atual' => $itens->pluck('id'),
        ]);

        $itens = $itens->through(function (ItemPagavel $item) use ($request) {
            $dados = [
                'id' => $item->id,
                'nome' => $item->nome,
                'descricao' => $item->descricao,
                'valor' => $item->valor,
                'frequencia' => $item->frequencia,
                'multa_dias_tolerancia' => $item->multa_dias_tolerancia,
                'multa_valor' => $item->multa_valor,
                'tipo' => $item->tipo,
                'ativo' => $item->ativo,
                'curso_classe' => $item->cursoClasse?->classe?->nome, // <- nome vem de classe, não de cursoClasse
                'can' => [
                    'update' => $request->user()->can('update', $item) ?? true,
                    'delete' => $request->user()->can('delete', $item) ?? true,
                ],
            ];

            Log::debug('ItemPagavelController@index - item transformado', $dados);

            return $dados;
        });

        Log::info('ItemPagavelController@index - a renderizar Inertia', [
            'can_create' => $request->user()->can('create', ItemPagavel::class) ?? true,
        ]);

        return Inertia::render('tenant/itens-pagaveis/index', [
            'itens' => $itens,
            'filters' => $request->only('search'),
            'can' => [
                'create' => $request->user()->can('create', ItemPagavel::class) ?? true,
            ],
        ]);
    }

    public function create()
    {
        $this->authorize('create', ItemPagavel::class);

        $instituicao = Auth::guard('tenant')->user()->instituicao_id; // ← Pega da autenticação

        return Inertia::render('tenant/itens-pagaveis/create', [
            // No create() e edit()
            'cursosClasse' => CursoClasse::query()
                ->with(['classe:id,nome', 'cursoTutelado.instituicaoCurso.curso:id,nome'])
                ->whereHas('cursoTutelado.instituicaoCurso', function ($q) use ($instituicao) {
                    $q->where('instituicao_id', $instituicao);
                })
                ->get()
                ->map(fn (CursoClasse $cc) => [
                    'id' => $cc->id,
                    'nome' => $cc->cursoTutelado->instituicaoCurso->curso->nome.' — '.$cc->classe->nome,
                ]),
            'tiposDocumento' => $this->tiposDocumento(),
            'instituicaoTipo' => auth()->user()->instituicao?->tipo, // 'colegio' ou 'instituto'
        ]);
    }

    public function store(StoreItemPagavelRequest $request, TenantAuditLogger $auditLogger)
    {
        $isInstituto = auth()->user()->instituicao?->tipo === 'instituto';

        $item = ItemPagavel::create([
            ...$request->validated(),
            'instituicao_id' => $request->user()->instituicao_id,
            'tipo' => $isInstituto ? 'documento' : $request->input('tipo'),
            'valor' => $isInstituto ? 0 : $request->input('valor'),
            'frequencia' => $isInstituto ? 'unico' : $request->input('frequencia'),
        ]);

        if ($item->tipo === 'documento' && $request->filled('subtipo')) {
            Documento::create([
                'item_pagavel_id' => $item->id,
                'instituicao_id' => $request->user()->instituicao_id,
                'subtipo' => $request->input('subtipo'),
            ]);
        }

        $auditLogger->record(
            $request,
            $request->user(),
            AuditEvent::ACTION_PAYABLE_CREATED,
            $item,
            $item->nome,
            [
                'tipo' => $item->tipo,
                'valor' => $item->valor,
                'frequencia' => $item->frequencia,
                'curso_classe_id' => $item->curso_classe_id,
                'document_subtype' => $request->input('subtipo'),
            ],
        );

        return redirect()->route('tenant.dashboard.itens-pagaveis.index')->with('success', 'Item pagável criado com sucesso.');

    }

    public function edit(ItemPagavel $itemPagavel)
    {
        $itemPagavel->load('documento');
        $instituicao = auth()->user()->instituicao_id; // ← igual ao create()

        $cursosClasse = CursoClasse::query()
            ->with(['classe:id,nome', 'cursoTutelado.instituicaoCurso.curso:id,nome'])
            ->whereHas('cursoTutelado.instituicaoCurso', function ($q) use ($instituicao) {
                $q->where('instituicao_id', $instituicao); // ← estava sem filtro
            })
            ->get()
            ->map(fn (CursoClasse $cc) => [
                'id' => $cc->id,
                'nome' => $cc->cursoTutelado->instituicaoCurso->curso->nome.' — '.$cc->classe->nome,
            ]);

        return Inertia::render('tenant/itens-pagaveis/edit', [
            'itemPagavel' => [
                'id' => $itemPagavel->id,
                'nome' => $itemPagavel->nome,
                'tipo' => $itemPagavel->tipo,
                'subtipo' => $itemPagavel->documento?->subtipo,
                'descricao' => $itemPagavel->descricao,
                'valor' => $itemPagavel->valor,
                'frequencia' => $itemPagavel->frequencia,
                'curso_classe_id' => $itemPagavel->curso_classe_id !== null
                    ? (string) $itemPagavel->curso_classe_id
                    : null,
                'multa_dias_tolerancia' => $itemPagavel->multa_dias_tolerancia,
                'multa_valor' => $itemPagavel->multa_valor,
                'ativo' => (bool) $itemPagavel->ativo,
            ],
            'cursosClasse' => $cursosClasse,
            'tiposDocumento' => $this->tiposDocumento(),
            'instituicaoTipo' => auth()->user()->instituicao?->tipo,
        ]);
    }

    public function update(
        UpdateItemPagavelRequest $request,
        ItemPagavel $itemPagavel,
        TenantAuditLogger $auditLogger,
    ) {
        $isInstituto = auth()->user()->instituicao?->tipo === 'instituto';

        $validated = $request->validated();

        // institutos: tipo/valor/frequencia são fixos, não vêm no payload
        if ($isInstituto) {
            $validated['tipo'] = 'documento';
            $validated['valor'] = 0;
            $validated['frequencia'] = 'unico';
        }

        $before = $itemPagavel->only(['nome', 'tipo', 'valor', 'frequencia', 'ativo', 'curso_classe_id']);
        $itemPagavel->update($validated);

        // subtipo: usa o tipo já persistido
        if ($itemPagavel->tipo === 'documento' && $request->filled('subtipo')) {
            $itemPagavel->documento()->updateOrCreate(
                ['item_pagavel_id' => $itemPagavel->id],
                [
                    'instituicao_id' => $request->user()->instituicao_id,
                    'subtipo' => $request->input('subtipo'),
                ]
            );
        }

        $auditLogger->record(
            $request,
            $request->user(),
            AuditEvent::ACTION_PAYABLE_UPDATED,
            $itemPagavel,
            $itemPagavel->nome,
            [
                'before' => $before,
                'after' => $itemPagavel->only(['nome', 'tipo', 'valor', 'frequencia', 'ativo', 'curso_classe_id']),
                'document_subtype' => $request->input('subtipo'),
            ],
        );

        return redirect()
            ->route('tenant.dashboard.itens-pagaveis.index')
            ->with('success', 'Item actualizado com sucesso.');
    }

    public function destroy(Request $request, ItemPagavel $itemPagavel, TenantAuditLogger $auditLogger)
    {
        // $this->authorize('delete', $itemPagavel);

        if ($itemPagavel->propinas()->exists()) {
            return back()->with('error', 'Não é possível apagar: existem propinas associadas a este item.');
        }

        $itemPagavel->delete();
        $auditLogger->record(
            $request,
            $request->user(),
            AuditEvent::ACTION_PAYABLE_DELETED,
            $itemPagavel,
            $itemPagavel->nome,
            [],
        );

        return redirect()->route('tenant.dashboard.itens-pagaveis.index')->with('success', 'Item pagável removido com sucesso.');
    }

    private function tiposDocumento(): array
    {
        return TipoDocumento::query()
            ->where('ativo', true)
            ->whereIn('codigo', TipoDocumentoCodigo::suportados())
            ->orderBy('nome')
            ->get(['codigo', 'nome', 'categoria'])
            ->map(fn ($tipo): array => [
                'value' => $tipo->codigo,
                'label' => $tipo->nome,
                'categoria' => $tipo->categoria,
            ])
            ->all();
    }
}
