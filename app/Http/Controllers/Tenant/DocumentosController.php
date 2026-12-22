<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\TipoDocumentoCodigo;
use App\Http\Controllers\Controller;
use App\Models\Central\Tenant;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\DocumentoEmitido;
use App\Models\Tenant\ItemPagavel;
use App\Models\Tenant\TurmaAluno;
use App\Models\Tenant\User;
use App\Services\Tenant\CertificadosEmissaoService;
use App\Services\Tenant\DocumentoEmitidoService;
use App\Services\Tenant\DocumentoPdfService;
use App\Services\Tenant\DocumentosNavigationService;
use App\Services\Tenant\Tutela\TutelaPropriaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Throwable;
use ZipStream\ZipStream;

class DocumentosController extends Controller
{
    public function __construct(
        private readonly DocumentoPdfService $documentoPdfService,
        private readonly DocumentoEmitidoService $documentoEmitidoService,
        private readonly CertificadosEmissaoService $certificadosEmissaoService,
        private readonly DocumentosNavigationService $documentosNavigation,
        private readonly TutelaPropriaService $tutelaPropria,
    ) {}

    // ── Listagem ──────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();
        $this->garantirAcessoAoModulo($user);

        $filtros = $request->validate([
            'tenant_tutelado_id' => ['nullable', 'string', 'max:64'],
            'curso_tutelado_id' => ['nullable', 'uuid'],
            'pesquisa' => ['nullable', 'string', 'max:100'],
            'tab' => ['nullable', Rule::in(['por_emitir', 'emitidos'])],
        ]);
        $instituicoesCertificaveis = $this->certificadosEmissaoService->instituicoesCertificaveis($user);
        $tenantActualId = (string) tenancy()->tenant->getTenantKey();
        $tenantTuteladoId = $filtros['tenant_tutelado_id'] ?? $tenantActualId;
        $instituicaoSelecionada = $instituicoesCertificaveis->firstWhere('tenant_id', $tenantTuteladoId);

        abort_unless($instituicaoSelecionada, 404);

        $tenantSelecionado = Tenant::query()->findOrFail($tenantTuteladoId);
        $cursoTuteladoId = $filtros['curso_tutelado_id'] ?? null;
        $tab = $filtros['tab'] ?? 'por_emitir';
        $pesquisa = trim($filtros['pesquisa'] ?? '');

        $dadosCertificados = $tenantSelecionado->runSafely(function () use (
            $instituicaoSelecionada,
            $cursoTuteladoId,
            $pesquisa,
            $tab
        ): array {
            $cursosCertificaveis = $this->certificadosEmissaoService->cursosCertificaveis(
                $instituicaoSelecionada['instituicao_id'],
                $instituicaoSelecionada['tipo_tutela'],
                $instituicaoSelecionada['curso_tutelado_ids'],
            );

            if ($cursoTuteladoId !== null && ! $cursosCertificaveis->contains('id', $cursoTuteladoId)) {
                abort(404);
            }

            $query = $tab === 'emitidos'
                ? $this->certificadosEmissaoService->documentosEmitidos(
                    $instituicaoSelecionada['instituicao_id'],
                    $cursosCertificaveis,
                    $cursoTuteladoId,
                    $pesquisa,
                )
                : $this->certificadosEmissaoService->matriculasElegiveis(
                    $instituicaoSelecionada['instituicao_id'],
                    $cursosCertificaveis,
                    $cursoTuteladoId,
                    $pesquisa,
                );

            $certificados = $query
                ->paginate(15)
                ->withQueryString()
                ->through(fn (DocumentoEmitido|TurmaAluno $registo): array => $this->mapearCertificado(
                    $registo,
                    $registo instanceof DocumentoEmitido,
                ));

            return [
                'cursos' => $cursosCertificaveis->all(),
                'certificados' => $certificados,
            ];
        });

        $documentos = ItemPagavel::where('instituicao_id', $user->instituicao_id)
            ->where('tipo', 'documento')
            ->where('ativo', 1)
            ->whereDoesntHave('documento', fn ($query) => $query->where('subtipo', TipoDocumentoCodigo::CERTIFICADO->value))
            ->when(
                $user->instituicao?->tipo === 'colegio',
                function (Builder $query) use ($user): void {
                    $temTutelaPropria = $this->tutelaPropria
                        ->instituicaoTemTutelaPropria($user);
                    $idsCursosProprios = $this->tutelaPropria
                        ->idsCursosPropriosDaInstituicao((string) $user->instituicao_id);

                    if (! $temTutelaPropria) {
                        $query->whereDoesntHave(
                            'documento',
                            fn (Builder $documentoQuery) => $documentoQuery
                                ->where('subtipo', TipoDocumentoCodigo::DECLARACAO_COM_NOTAS->value),
                        );

                        return;
                    }

                    $query->where(function (Builder $tipoQuery) use ($idsCursosProprios): void {
                        $tipoQuery->whereDoesntHave(
                            'documento',
                            fn (Builder $documentoQuery) => $documentoQuery
                                ->where('subtipo', TipoDocumentoCodigo::DECLARACAO_COM_NOTAS->value),
                        )->orWhere(function (Builder $declaracaoQuery) use ($idsCursosProprios): void {
                            $declaracaoQuery
                                ->whereHas(
                                    'documento',
                                    fn (Builder $documentoQuery) => $documentoQuery
                                        ->where('subtipo', TipoDocumentoCodigo::DECLARACAO_COM_NOTAS->value),
                                )
                                ->where(function (Builder $cursoQuery) use ($idsCursosProprios): void {
                                    $cursoQuery->whereNull('curso_classe_id')
                                        ->orWhereHas(
                                            'cursoClasse',
                                            fn (Builder $cursoClasseQuery) => $cursoClasseQuery
                                                ->whereIn('curso_tutelado_id', $idsCursosProprios),
                                        );
                                });
                        });
                    });
                },
            )
            ->with('documento')
            ->orderBy('created_at', 'desc')
            ->get(['id', 'nome', 'curso_classe_id', 'valor'])
            ->map(fn ($item) => [
                'id' => $item->id,
                'nome' => $item->nome,
                'subtipo' => $item->documento?->subtipo,
                'valor' => $item->valor,
                'curso_classe_id' => $item->curso_classe_id,
            ]);

        return Inertia::render('tenant/documentos/index', [
            'documentos' => $documentos,
            'certificados' => $dadosCertificados['certificados'],
            'cursos_certificaveis' => $dadosCertificados['cursos'],
            'instituicoes_certificaveis' => $instituicoesCertificaveis
                ->map(fn (array $instituicao): array => [
                    'tenant_id' => $instituicao['tenant_id'],
                    'nome' => $instituicao['nome'],
                ])
                ->all(),
            'instituicao_emissora' => $instituicaoSelecionada['nome'],
            'filtros_certificados' => [
                'tenant_tutelado_id' => $tenantTuteladoId,
                'curso_tutelado_id' => $cursoTuteladoId,
                'pesquisa' => $pesquisa,
                'tab' => $tab,
            ],
            'navegacao_documentos' => $this->documentosNavigation->links($user, 'direct'),
            'can' => [
                'emitir' => $user->can('documentos.emitir'),
            ],
        ]);
    }

    // ── Pesquisar Aluno ───────────────────────────────────────────────────
    public function pesquisarAluno(Request $request)
    {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();
        $this->garantirAcessoAoModulo($user);

        $q = trim($request->query('q', ''));
        $subtipo = $request->query('subtipo');

        if ($q === '') {
            return response()->json([]);
        }

        $alunos = Aluno::query()
            ->where('instituicao_id', $user->instituicao_id)
            ->when(
                $subtipo === TipoDocumentoCodigo::CERTIFICADO->value,
                fn ($query) => $query->whereHas(
                    'turmaActual.cursoClasseTurno.cursoClasse.classe',
                    fn ($classeQuery) => $classeQuery->where('nome', 'like', '13%')
                )
            )
            ->when(
                $subtipo === TipoDocumentoCodigo::DECLARACAO_COM_NOTAS->value
                && $user->instituicao?->tipo === 'colegio',
                function ($query) use ($user): void {
                    $idsCursosProprios = $this->tutelaPropria
                        ->idsCursosPropriosDaInstituicao((string) $user->instituicao_id);

                    $query->whereHas(
                        'turmaActual.cursoClasseTurno.cursoClasse',
                        fn ($cursoQuery) => $cursoQuery
                            ->whereIn('curso_tutelado_id', $idsCursosProprios),
                    );
                },
            )
            ->where(function ($query) use ($q) {
                $query->where('matricula', 'like', "%{$q}%")
                    ->orWhere('numero_processo', 'like', "%{$q}%")
                    ->orWhereHas(
                        'inscricao.candidato',
                        fn ($q2) => $q2->where('nome', 'like', "%{$q}%")
                    );
            })
            ->with([
                'inscricao.candidato',
                'inscricao.cursoClasseTurno.cursoClasse.classe',
                'inscricao.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso',
            ])
            ->limit(10)
            ->get();

        if ($alunos->isEmpty()) {
            return response()->json([]);
        }

        $resultado = $alunos->map(function ($aluno) {
            $nomeAluno = $aluno->inscricao?->candidato?->nome;

            if (! $nomeAluno) {
                return null;
            }

            $turma = $aluno->turmaActual()
                ->with([
                    'cursoClasseTurno.cursoClasse.classe',
                    'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso',
                ])
                ->first();

            $cursoClasseTurno = $turma?->cursoClasseTurno
                ?? $aluno->inscricao?->cursoClasseTurno;

            $cursoClasse = $cursoClasseTurno?->cursoClasse;
            $curso = $cursoClasse?->cursoTutelado?->instituicaoCurso?->curso;
            $classe = $cursoClasse?->classe;

            $turmas = $aluno->turmas()
                ->with([
                    'cursoClasseTurno.cursoClasse.classe',
                    'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso',
                ])
                ->get();

            $classes = $turmas->map(function ($t) {
                $cc = $t->cursoClasseTurno->cursoClasse ?? null;
                $curso = $cc?->cursoTutelado?->instituicaoCurso?->curso;
                $classe = $cc?->classe;

                return [
                    'turma_id' => $t->id,
                    'curso_classe_id' => $cc?->id,
                    'curso' => $curso?->nome ?? '—',
                    'classe' => $classe?->nome ?? '—',
                ];
            })->unique('curso_classe_id')->values();

            return [
                'id' => $aluno->id,
                'nome' => $nomeAluno,
                'matricula' => $aluno->matricula,
                'numero_processo' => $aluno->numero_processo,
                'curso' => $curso?->nome ?? '—',
                'classe' => $classe?->nome ?? '—',
                'curso_classe_id' => $cursoClasse?->id,
                'classes' => $classes,
            ];
        })->filter()->values();

        return response()->json($resultado);
    }

    // ─── Exportar PDF ─────────────────────────────────────────────────────────
    public function exportar(Request $request, TenantAuditLogger $auditLogger)
    {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();
        $this->garantirAcessoAoModulo($user);

        $request->validate([
            'item_pagavel_id' => 'required|uuid|exists:itens_pagaveis,id',
            'aluno_id' => 'required|uuid|exists:alunos,id',
            'classe_id' => 'nullable|uuid|exists:curso_classe,id',
            'efeito' => 'nullable|string|max:255',
        ]);

        $item = ItemPagavel::where('id', $request->item_pagavel_id)
            ->where('tipo', 'documento')
            ->where('instituicao_id', $user->instituicao_id)
            ->firstOrFail();
        // exportar — carrega o documento associado e autoriza com ele
        $item->load('documento');
        $documento = $item->documento;

        if (! $documento) {
            abort(422, 'Este documento não tem subtipo configurado.');
        }

        $this->authorize('exportar', $documento);

        // Resolver aluno com tudo o que os services precisam
        $aluno = Aluno::where('id', $request->aluno_id)
            ->where('instituicao_id', $user->instituicao_id)
            ->with([
                'inscricao.candidato',
                'inscricao.anoLectivo',
                'inscricao.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso',
                'inscricao.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.instituicao',
            ])
            ->firstOrFail();

        // Tenta usar a turma actual do aluno; se não existir, usa a primeira turma disponível.
        $turma = $aluno->turmaActual()
            ->when(
                $request->classe_id,
                fn ($q) => $q->whereHas(
                    'cursoClasseTurno.cursoClasse',
                    fn ($q2) => $q2->where('id', $request->classe_id)
                )
            )
            ->with([
                'anoLectivo',
                'cursoClasseTurno.cursoClasse.classe',
                'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso',
                'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.instituicao',
            ])
            ->first();

        if (! $turma) {
            $turma = $aluno->turmas()
                ->when(
                    $request->classe_id,
                    fn ($q) => $q->whereHas(
                        'cursoClasseTurno.cursoClasse',
                        fn ($q2) => $q2->where('id', $request->classe_id)
                    )
                )
                ->with([
                    'anoLectivo',
                    'cursoClasseTurno.cursoClasse.classe',
                    'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso',
                    'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.instituicao',
                ])
                ->first();
        }

        if (! $turma) {
            abort(422, 'Aluno sem turma associada para emitir este documento.');
        }

        $candidato = $aluno->inscricao?->candidato;

        if (! $candidato) {
            abort(422, 'Não foi possível identificar o aluno para emitir o documento.');
        }

        $efeito = $request->input('efeito');
        $tipoDocumento = match ($documento->subtipo) {
            TipoDocumentoCodigo::DECLARACAO_SEM_NOTAS->value => TipoDocumentoCodigo::DECLARACAO_SEM_NOTAS->value,
            default => $documento->subtipo,
        };
        $pdf = $this->documentoPdfService->gerar($aluno, $turma, $tipoDocumento, $efeito);
        if ($tipoDocumento === TipoDocumentoCodigo::CERTIFICADO->value) {
            $this->documentoEmitidoService->registar(
                tipo: TipoDocumentoCodigo::CERTIFICADO->value,
                aluno: $aluno,
                turma: $turma,
            );
        }

        $prefixoFicheiro = match ($documento->subtipo) {
            TipoDocumentoCodigo::CERTIFICADO->value => 'Certificado',
            TipoDocumentoCodigo::DECLARACAO_SEM_NOTAS->value => 'Declaracao_Sem_Notas',
            TipoDocumentoCodigo::DECLARACAO_COM_NOTAS->value => 'Declaracao_Com_Notas',
            default => 'Documento',
        };
        $filename = $prefixoFicheiro.'_'.Str::slug($candidato->nome).'.pdf';

        return response($pdf)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'"');
    }

    public function exportarCertificados(Request $request)
    {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();
        $this->garantirAcessoAoModulo($user);
        abort_unless($user->can('documentos.emitir'), 403);

        $dados = $request->validate([
            'tab' => ['required', Rule::in(['por_emitir', 'emitidos'])],
            'todos' => ['sometimes', 'boolean'],
            'tenant_tutelado_id' => ['nullable', 'string', 'max:64'],
            'curso_tutelado_id' => ['nullable', 'uuid'],
            'pesquisa' => ['nullable', 'string', 'max:100'],
            'ids' => [Rule::requiredIf(! $request->boolean('todos')), 'array', 'min:1', 'max:15'],
            'ids.*' => ['required', 'uuid', 'distinct'],
        ]);
        $instituicoesCertificaveis = $this->certificadosEmissaoService->instituicoesCertificaveis($user);
        $tenantActualId = (string) tenancy()->tenant->getTenantKey();
        $tenantTuteladoId = $dados['tenant_tutelado_id'] ?? $tenantActualId;
        $instituicaoSelecionada = $instituicoesCertificaveis->firstWhere('tenant_id', $tenantTuteladoId);

        abort_unless($instituicaoSelecionada, 404);

        if ($request->boolean('todos') && $dados['tab'] !== 'por_emitir') {
            throw ValidationException::withMessages([
                'todos' => 'A emissão em lote está disponível apenas para certificados por emitir.',
            ]);
        }

        $tenantSelecionado = Tenant::query()->findOrFail($tenantTuteladoId);
        $cursoTuteladoId = $dados['curso_tutelado_id'] ?? null;
        $pesquisa = trim($dados['pesquisa'] ?? '');
        $emissaoRemota = $tenantTuteladoId !== $tenantActualId;
        $instituicaoEmissora = $emissaoRemota
            ? $user->instituicao?->only(['nome', 'sigla', 'cidade', 'provincia'])
            : null;

        if ($request->boolean('todos')) {
            $hasCertificates = $tenantSelecionado->runSafely(fn (): bool => $this->queryCertificados(
                $instituicaoSelecionada,
                'por_emitir',
                $cursoTuteladoId,
                $pesquisa,
            )->exists());

            abort_unless($hasCertificates, 404);

            return response()->streamDownload(function () use (
                $tenantSelecionado,
                $instituicaoSelecionada,
                $cursoTuteladoId,
                $pesquisa,
                $instituicaoEmissora
            ): void {
                $tenantSelecionado->runSafely(function () use (
                    $instituicaoSelecionada,
                    $cursoTuteladoId,
                    $pesquisa,
                    $instituicaoEmissora,
                    $tenantSelecionado
                ): void {
                    $query = $this->queryCertificados(
                        $instituicaoSelecionada,
                        'por_emitir',
                        $cursoTuteladoId,
                        $pesquisa,
                    );

                    abort_unless((clone $query)->exists(), 404);

                    $zip = new ZipStream(sendHttpHeaders: false);
                    $falhas = [];

                    $query->reorder()->chunkById(
                        15,
                        function ($registos) use ($zip, &$falhas, $instituicaoEmissora, $tenantSelecionado): void {
                            $this->adicionarCertificadosAoZip(
                                $zip,
                                $registos,
                                true,
                                $falhas,
                                $instituicaoEmissora,
                                $tenantSelecionado,
                            );
                        },
                        'turma_aluno.id',
                        'id',
                    );

                    $this->adicionarRelatorioFalhasAoZip($zip, $falhas);
                    $zip->finish();
                });
            }, 'certificados.zip', ['Content-Type' => 'application/zip']);
        }

        $ids = $dados['ids'];

        if (count($ids) === 1) {
            $ficheiro = $tenantSelecionado->runSafely(function () use (
                $instituicaoSelecionada,
                $dados,
                $ids,
                $cursoTuteladoId,
                $pesquisa,
                $instituicaoEmissora,
                $tenantSelecionado
            ): array {
                $registo = $this->queryCertificados(
                    $instituicaoSelecionada,
                    $dados['tab'],
                    $cursoTuteladoId,
                    $pesquisa,
                )->where('id', $ids[0])->firstOrFail();

                return [
                    'pdf' => $this->gerarPdfCertificado(
                        $registo,
                        $dados['tab'] === 'por_emitir',
                        $instituicaoEmissora,
                        $tenantSelecionado,
                    ),
                    'filename' => $this->nomeFicheiroCertificado($registo),
                ];
            });

            return response($ficheiro['pdf'])
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'attachment; filename="'.$ficheiro['filename'].'"');
        }

        if (count($ids) > 1) {
            $registosEncontrados = $tenantSelecionado->runSafely(function () use (
                $instituicaoSelecionada,
                $dados,
                $ids,
                $cursoTuteladoId,
                $pesquisa
            ) {
                $query = $this->queryCertificados(
                    $instituicaoSelecionada,
                    $dados['tab'],
                    $cursoTuteladoId,
                    $pesquisa,
                );

                return $dados['tab'] === 'emitidos'
                    ? $query->whereIn('id', $ids)->count()
                    : $query->whereIn('turma_aluno.id', $ids)->count();
            });

            abort_unless($registosEncontrados === count($ids), 404);
        }

        return response()->streamDownload(function () use (
            $tenantSelecionado,
            $instituicaoSelecionada,
            $dados,
            $ids,
            $cursoTuteladoId,
            $pesquisa,
            $instituicaoEmissora
        ): void {
            $tenantSelecionado->runSafely(function () use (
                $instituicaoSelecionada,
                $dados,
                $ids,
                $cursoTuteladoId,
                $pesquisa,
                $instituicaoEmissora,
                $tenantSelecionado
            ): void {
                $query = $this->queryCertificados(
                    $instituicaoSelecionada,
                    $dados['tab'],
                    $cursoTuteladoId,
                    $pesquisa,
                );
                $registos = $dados['tab'] === 'emitidos'
                    ? $query->whereIn('id', $ids)->get()
                    : $query->whereIn('turma_aluno.id', $ids)->get();

                abort_unless($registos->count() === count($ids), 404);

                $zip = new ZipStream(sendHttpHeaders: false);
                $falhas = [];
                $this->adicionarCertificadosAoZip(
                    $zip,
                    $registos,
                    $dados['tab'] === 'por_emitir',
                    $falhas,
                    $instituicaoEmissora,
                    $tenantSelecionado,
                );
                $this->adicionarRelatorioFalhasAoZip($zip, $falhas);
                $zip->finish();
            });
        }, 'certificados.zip', ['Content-Type' => 'application/zip']);
    }

    /**
     * @param  list<string>  $falhas
     */
    private function adicionarCertificadosAoZip(
        ZipStream $zip,
        iterable $registos,
        bool $registarEmissao,
        array &$falhas,
        ?array $instituicaoEmissora,
        Tenant $tenantEmissor,
    ): void {
        foreach ($registos as $registo) {
            try {
                $pdf = $this->gerarPdfCertificado(
                    $registo,
                    $registarEmissao,
                    $instituicaoEmissora,
                    $tenantEmissor,
                );
                $zip->addFile(
                    fileName: $this->nomeFicheiroCertificado($registo),
                    data: $pdf,
                );
            } catch (Throwable $exception) {
                report($exception);
                Log::warning('Falha ao gerar certificado durante emissão em lote.', [
                    'registo_id' => $registo->getKey(),
                ]);

                $nomeAluno = $registo->aluno?->inscricao?->candidato?->nome ?? 'Aluno sem nome';
                $falhas[] = $nomeAluno.': '.$this->mensagemFalhaGeracao($exception);
            }
        }
    }

    /**
     * @param  list<string>  $falhas
     */
    private function adicionarRelatorioFalhasAoZip(ZipStream $zip, array $falhas): void
    {
        if ($falhas === []) {
            return;
        }

        $zip->addFile(
            fileName: 'Falhas_de_emissao.txt',
            data: implode(PHP_EOL, $falhas),
        );
    }

    private function gerarPdfCertificado(
        TurmaAluno|DocumentoEmitido $registo,
        bool $registarEmissao,
        ?array $instituicaoEmissora = null,
        ?Tenant $tenantEmissor = null,
    ): string {
        $aluno = $registo->aluno;
        $turma = $registo->turma;

        abort_unless($aluno && $turma, 404);

        $urlVerificacao = $instituicaoEmissora !== null && $tenantEmissor
            ? $this->urlVerificacaoCertificado($tenantEmissor, (string) $aluno->getKey())
            : null;

        $pdf = $this->documentoPdfService->gerar(
            $aluno,
            $turma,
            TipoDocumentoCodigo::CERTIFICADO->value,
            null,
            $instituicaoEmissora,
            $urlVerificacao,
        );

        if ($registarEmissao) {
            $this->documentoEmitidoService->registar(
                tipo: TipoDocumentoCodigo::CERTIFICADO->value,
                aluno: $aluno,
                turma: $turma,
                usarUtilizadorAutenticado: $instituicaoEmissora === null,
            );
        }

        return $pdf;
    }

    private function nomeFicheiroCertificado(TurmaAluno|DocumentoEmitido $registo): string
    {
        $aluno = $registo->aluno;
        $nome = $aluno?->inscricao?->candidato?->nome ?? 'aluno';
        $matricula = $aluno?->matricula ?? $aluno?->numero_processo ?? (string) $aluno?->getKey();

        return 'Certificado_'.Str::slug($nome.'_'.$matricula).'.pdf';
    }

    private function mensagemFalhaGeracao(Throwable $exception): string
    {
        if ($exception instanceof ValidationException) {
            return collect($exception->errors())->flatten()->implode(' ');
        }

        return 'Não foi possível gerar este certificado. Verifique os dados académicos e tente novamente.';
    }

    private function mapearCertificado(TurmaAluno|DocumentoEmitido $registo, bool $emitido): array
    {
        $aluno = $registo->aluno;
        $turma = $registo->turma;
        $cursoClasse = $turma?->cursoClasseTurno?->cursoClasse;

        return [
            'id' => (string) $registo->getKey(),
            'tipo_registo' => $emitido ? 'emitido' : 'matricula',
            'aluno_id' => $aluno?->getKey(),
            'nome' => $aluno?->inscricao?->candidato?->nome ?? 'Aluno sem nome',
            'matricula' => $aluno?->matricula,
            'numero_processo' => $aluno?->numero_processo,
            'curso_tutelado_id' => $cursoClasse?->curso_tutelado_id,
            'curso' => $cursoClasse?->cursoTutelado?->instituicaoCurso?->curso?->nome ?? '—',
            'classe' => $cursoClasse?->classe?->nome ?? '—',
            'turma' => $turma?->nome ?? '—',
            'data_emissao' => $emitido ? $registo->created_at?->format('d/m/Y H:i') : null,
            'emitido_por' => $emitido && $registo->relationLoaded('geradoPor')
                ? $registo->geradoPor?->nome
                : null,
        ];
    }

    private function garantirAcessoAoModulo(User $user): void
    {
        abort_unless($user->can('documentos.viewAny'), 403);
    }

    /**
     * @param  array{instituicao_id: string, tipo_tutela: string, curso_tutelado_ids: ?array}  $instituicao
     */
    private function queryCertificados(
        array $instituicao,
        string $tab,
        ?string $cursoTuteladoId,
        ?string $pesquisa,
    ): Builder {
        $cursos = $this->certificadosEmissaoService->cursosCertificaveis(
            $instituicao['instituicao_id'],
            $instituicao['tipo_tutela'],
            $instituicao['curso_tutelado_ids'],
        );

        if ($cursoTuteladoId !== null && ! $cursos->contains('id', $cursoTuteladoId)) {
            abort(404);
        }

        return $tab === 'emitidos'
            ? $this->certificadosEmissaoService->documentosEmitidos(
                $instituicao['instituicao_id'],
                $cursos,
                $cursoTuteladoId,
                $pesquisa,
            )
            : $this->certificadosEmissaoService->matriculasElegiveis(
                $instituicao['instituicao_id'],
                $cursos,
                $cursoTuteladoId,
                $pesquisa,
            );
    }

    private function urlVerificacaoCertificado(Tenant $tenant, string $alunoId): string
    {
        $domain = $tenant->domains()->value('domain');

        if (! $domain) {
            throw ValidationException::withMessages([
                'tenant_tutelado_id' => 'A instituição seleccionada não tem um domínio configurado para validar certificados.',
            ]);
        }

        $scheme = request()->getScheme();

        return $scheme.'://'.$domain.'/certificados/'.rawurlencode($alunoId).'/verificar';
    }
}
