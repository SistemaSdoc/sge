<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant\MiniPautaArquivo;
use App\Models\Tenant\Nota;
use App\Models\Tenant\TurmaDisciplinaProfessor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MiniPautaArquivoController extends Controller
{
    public function index(
        Request $request,
        TurmaDisciplinaProfessor $tdp
    ) {
        $this->autorizarArquivo($request, $tdp);

        $arquivos = MiniPautaArquivo::query()
            ->where('turma_disciplina_professor_id', $tdp->id)
            ->with('user:id,nome')
            ->latest()
            ->get()
            ->map(fn (MiniPautaArquivo $arquivo) => [
                'id' => $arquivo->id,
                'periodo' => $arquivo->periodo,
                'nome_original' => $arquivo->nome_original,
                'tamanho_bytes' => $arquivo->tamanho_bytes,
                'created_at' => $arquivo->created_at,
                'utilizador' => $arquivo->user?->nome,
                'download_url' => route(
                    'tenant.dashboard.mini-pautas.arquivos.download',
                    [
                        'tdp' => $tdp->id,
                        'arquivo' => $arquivo->id,
                    ]
                ),
            ]);

        return response()->json(['data' => $arquivos]);
    }

    public function store(
        Request $request,
        TurmaDisciplinaProfessor $tdp
    ) {
        $this->autorizarArquivo($request, $tdp);

        $validated = $request->validate([
            'arquivo' => [
                'required',
                'file',
                'mimes:xls,xlsx',
                'max:20480',
            ],
            'periodo' => [
                'required',
                'integer',
                'between:1,3',
            ],
        ]);

        $file = $request->file('arquivo');
        $hash = hash_file('sha256', $file->getRealPath());

        $duplicado = MiniPautaArquivo::query()
            ->where('turma_disciplina_professor_id', $tdp->id)
            ->where('periodo', $validated['periodo'])
            ->where('hash_sha256', $hash)
            ->exists();

        if ($duplicado) {
            throw ValidationException::withMessages([
                'arquivo' => 'Este ficheiro já foi arquivado neste período.',
            ]);
        }

        $professorId = $tdp->professor_id;

        abort_unless($professorId, 422, 'O TDP não tem professor associado.');

        $extensao = strtolower($file->getClientOriginalExtension());
        $nomeGuardado = Str::uuid().'.'.$extensao;

        $directorio = sprintf(
            'mini-pautas/%s/%s',
            $tdp->id,
            $validated['periodo']
        );

        $caminho = $file->storeAs(
            $directorio,
            $nomeGuardado,
            'private'
        );

        try {
            $arquivo = MiniPautaArquivo::create([
                'turma_disciplina_professor_id' => $tdp->id,
                'professor_id' => $professorId,
                'user_id' => $request->user()->id,
                'periodo' => $validated['periodo'],
                'nome_original' => $file->getClientOriginalName(),
                'caminho' => $caminho,
                'extensao' => $extensao,
                'tamanho_bytes' => $file->getSize(),
                'hash_sha256' => $hash,
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('private')->delete($caminho);

            throw $exception;
        }

        return response()->json([
            'message' => 'Mini-pauta arquivada com sucesso.',
            'data' => [
                'id' => $arquivo->id,
                'nome_original' => $arquivo->nome_original,
                'periodo' => $arquivo->periodo,
            ],
        ], 201);
    }

   public function download(
    Request $request,
    TurmaDisciplinaProfessor $tdp,
    string $arquivo
): StreamedResponse {
    $arquivo = MiniPautaArquivo::query()
        ->where('turma_disciplina_professor_id', $tdp->id)
        ->findOrFail($arquivo);

    $arquivo->loadMissing('turmaDisciplinaProfessor');

    // restante da implementação...

        abort_unless(
            $arquivo->turmaDisciplinaProfessor,
            404
        );

        $this->autorizarArquivo(
            $request,
            $arquivo->turmaDisciplinaProfessor
        );

        abort_unless(
            Storage::disk('private')->exists($arquivo->caminho),
            404,
            'O ficheiro arquivado não foi encontrado.'
        );

        return Storage::disk('private')->download(
            $arquivo->caminho,
            $arquivo->nome_original
        );
    }

    private function autorizarArquivo(
        Request $request,
        TurmaDisciplinaProfessor $tdp
    ): void {
        Gate::authorize('export', [Nota::class, $tdp]);
    }
}
