<?php

namespace App\Services\Tenant;

use App\Models\Tenant\Aluno;
use App\Models\Tenant\Turma;
use App\Models\Tenant\TurmaAluno;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

class DocumentoPdfService
{
    public function __construct(
        private readonly DeclaracaoSemNotaService $declaracaoSemNotaService,
        private readonly DeclaracaoComNotaService $declaracaoComNotaService,
        private readonly CertificadoService $certificadoService,
    ) {}

    /**
     * @param  array<string, mixed>|null  $instituicaoEmissora
     */
    public function gerar(
        Aluno $aluno,
        Turma $turma,
        string $tipo,
        ?string $efeito = null,
        ?array $instituicaoEmissora = null,
        ?string $urlVerificacao = null,
    ): string {
        $aluno->loadMissing([
            'inscricao.candidato',
            'inscricao.anoLectivo',
        ]);
        $turma->loadMissing([
            'anoLectivo',
            'cursoClasseTurno.turno',
            'cursoClasseTurno.cursoClasse.classe',
            'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso',
            'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.instituicao',
        ]);

        if (
            ! $aluno->inscricao?->candidato
            || ! $turma->cursoClasseTurno?->cursoClasse?->classe
            || (! $turma->anoLectivo && ! $aluno->inscricao?->anoLectivo)
        ) {
            throw ValidationException::withMessages([
                'documento' => 'Não foi possível localizar os dados académicos necessários para emitir este documento.',
            ]);
        }

        if (
            in_array($tipo, ['declaracao', 'declaracao_com_notas'], true)
            && ! TurmaAluno::query()
                ->where('aluno_id', $aluno->id)
                ->where('turma_id', $turma->id)
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'documento' => 'O aluno não está associado à turma seleccionada.',
            ]);
        }

        $pdf = match ($tipo) {
            'certificado' => $this->gerarCertificado($aluno, $turma, $instituicaoEmissora, $urlVerificacao),
            'declaracao' => $this->gerarDeclaracaoSemNotas($aluno, $turma, $efeito),
            'declaracao_com_notas' => $this->gerarDeclaracaoComNotas(
                $aluno,
                $turma,
                $efeito,
                $instituicaoEmissora,
            ),
            default => throw ValidationException::withMessages([
                'tipo_documento' => 'Este tipo de documento ainda não possui um modelo de emissão configurado.',
            ]),
        };

        if (! str_starts_with($pdf, '%PDF-')) {
            throw new \RuntimeException('O gerador não produziu um ficheiro PDF válido.');
        }

        return $pdf;
    }

    /**
     * @param  array<string, mixed>|null  $instituicaoEmissora
     */
    private function gerarCertificado(
        Aluno $aluno,
        Turma $turma,
        ?array $instituicaoEmissora,
        ?string $urlVerificacao,
    ): string {
        $classe = $turma->cursoClasseTurno->cursoClasse->classe;

        if (! $classe->emite_certificado) {
            throw ValidationException::withMessages([
                'documento' => 'Esta classe não está configurada para emissão de certificados.',
            ]);
        }

        $dados = $this->certificadoService->calcular($aluno, $turma);
        $disciplinas = array_merge([], ...array_values($dados['notas']));

        if ($disciplinas === []) {
            throw ValidationException::withMessages([
                'documento' => 'O aluno não tem notas lançadas para gerar o certificado.',
            ]);
        }

        return $this->certificadoService->gerarPdf(
            $aluno,
            $turma,
            $instituicaoEmissora,
            $urlVerificacao,
        );
    }

    private function gerarDeclaracaoSemNotas(
        Aluno $aluno,
        Turma $turma,
        ?string $efeito,
    ): string {
        $cursoClasseTurno = $turma->cursoClasseTurno;
        $cursoClasse = $cursoClasseTurno->cursoClasse;
        $cursoTutelado = $cursoClasse->cursoTutelado;
        $instituicao = $cursoTutelado?->instituicaoCurso?->instituicao;

        if (! $cursoTutelado || ! $instituicao) {
            throw ValidationException::withMessages([
                'documento' => 'Não foi possível identificar a instituição responsável pela emissão.',
            ]);
        }

        $docx = $this->declaracaoSemNotaService->gerar(
            $instituicao,
            $cursoTutelado,
            $cursoClasse,
            $cursoClasseTurno,
            $turma,
            $aluno,
            $efeito,
        );

        return $this->converterDocxParaPdf($docx);
    }

    private function gerarDeclaracaoComNotas(
        Aluno $aluno,
        Turma $turma,
        ?string $efeito,
        ?array $instituicaoEmissora,
    ): string {
        $dados = $this->declaracaoComNotaService->calcularDados($aluno, $turma);
        $disciplinas = array_merge(
            $dados['notas']['sociocultural'] ?? [],
            $dados['notas']['cientifica'] ?? [],
            $dados['notas']['tecnica'] ?? [],
        );

        if ($disciplinas === []) {
            throw ValidationException::withMessages([
                'documento' => 'O aluno não tem notas lançadas para gerar a declaração com notas.',
            ]);
        }

        $docx = $this->declaracaoComNotaService->gerar(
            $aluno,
            $turma,
            $efeito,
            $instituicaoEmissora,
        );

        return $this->converterDocxParaPdf($docx);
    }

    private function converterDocxParaPdf(string $docx): string
    {
        $temporaryDirectory = sys_get_temp_dir().'/sge-documentos-'.Str::uuid();

        try {
            if (! mkdir($temporaryDirectory, 0700) && ! is_dir($temporaryDirectory)) {
                throw new \RuntimeException('Não foi possível criar a pasta temporária para a emissão do documento.');
            }

            $pdf = $temporaryDirectory.'/'.pathinfo($docx, PATHINFO_FILENAME).'.pdf';
            $process = new Process([
                '/usr/bin/soffice',
                '--headless',
                '--convert-to',
                'pdf',
                '--outdir',
                $temporaryDirectory,
                $docx,
            ]);
            $process->setTimeout(30);
            $process->mustRun();

            if (! File::exists($pdf)) {
                throw new \RuntimeException('A conversão do documento para PDF não produziu um ficheiro.');
            }

            $conteudo = File::get($pdf);

            if ($conteudo === '') {
                throw new \RuntimeException('O PDF gerado está vazio.');
            }

            return $conteudo;
        } finally {
            if (File::exists($docx) && ! File::delete($docx)) {
                Log::warning('Não foi possível remover o DOCX temporário após a emissão.');
            }

            if (File::isDirectory($temporaryDirectory) && ! File::deleteDirectory($temporaryDirectory)) {
                Log::warning('Não foi possível remover a pasta temporária da emissão.');
            }
        }
    }
}
