<?php

namespace App\Services\Tenant;

use App\Models\Tenant\Aluno;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\Turma;
use App\Models\Tenant\TurmaAluno;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;
use ZipArchive;

class DeclaracaoSemNotaService
{
    private string $template;

    public function __construct()
    {
        $this->template = base_path('storage/app/templates/Declaracao_template.docx');
    }

    public function obterAnoLectivoNome(Aluno $aluno, Turma $turma): string
    {
        return $turma->anoLectivo?->nome
            ?? $aluno->inscricao?->anoLectivo?->nome
            ?? date('Y').'/'.(date('Y') + 1);
    }

    public function gerar(
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        Aluno $aluno,
        ?string $efeito = null
    ): string {
        Carbon::setLocale('pt');

        $cursoTutelado->load('instituicaoCurso.curso');
        $candidato = $aluno->inscricao->candidato;
        $anoLectivo = $turma->anoLectivo ?? $aluno->inscricao->anoLectivo;
        $classe = $turma->cursoClasseTurno->cursoClasse->classe;
        $curso = $cursoTutelado->instituicaoCurso->curso;

        $tipo = match ($instituicao->tipo) {
            'colegio' => 'Colégio',
            default => 'Instituto',
        };

        $turno = $cursoClasseTurno->turno?->nome ?? '';
        $curriculum = match (true) {
            str_contains(strtolower($turno), 'noite') => 'Noturno',
            default => 'Diurno',
        };

        $turmaAluno = TurmaAluno::where('aluno_id', $aluno->id)
            ->where('turma_id', $turma->id)
            ->first();

        $notaFinal = $turmaAluno?->notas()
            ->where('periodo', 3)
            ->first();

        if (! $turmaAluno) {
            throw new RuntimeException('O aluno não está associado à turma seleccionada.');
        }

        $numeroDeclaracao = TurmaAluno::whereHas(
            'turma',
            fn ($q) => $q->where('ano_lectivo_id', $anoLectivo->id)
        )->where('created_at', '<=', $turmaAluno->created_at)
            ->count();

        $resultado = $notaFinal?->situacao_anual ?? 'Não Apto';

        $substituicoes = [
            'nome da instituição ou colégio' => mb_strtoupper($instituicao->nome, 'UTF-8'),
            'declaracao_numero' => 'Nº'.str_pad($numeroDeclaracao, 3, '0', STR_PAD_LEFT).'/SP/'.now()->year,
            '[finalidade do doc.]' => 'de '.($efeito ?? 'de frequência e aproveitamento escolar'),
            'ex João Silva' => mb_strtoupper($candidato->nome, 'UTF-8'),
            '[Nome dos encarregados]' => $candidato->filiacao ?? '_______________',
            '[Instituto/Colégio]' => $tipo,
            '[2025/26]' => $anoLectivo->nome,
            '[10ª]' => $classe->nome,
            '[nome do curso]' => $curso->nome,
            'Curriculum Diúrno' => 'Curriculum '.$curriculum,
            '[turma]' => $turma->nome,
            '[informática]' => $curso->area ?? $curso->nome,
            '[número do aluno da turma]' => (string) ($turmaAluno?->numero_na_turma ?? '___'),
            '[número de processo]' => $candidato->numero_estudante,
            '[resultado_final]' => $resultado ?? 'Não Apto',
            'RSLTFINAL' => $resultado,
            '[dia/mes/ano]' => now()->locale('pt')->isoFormat('D [de] MMMM [de] YYYY'),
            '[Nome do director]' => $instituicao->subdirector ?? '_______________',
        ];

        $temporaryFile = tempnam(sys_get_temp_dir(), 'decl_');

        if ($temporaryFile === false) {
            throw new RuntimeException('Não foi possível criar o documento temporário.');
        }

        $docx = $temporaryFile.'.docx';

        if (! rename($temporaryFile, $docx)) {
            if (! File::delete($temporaryFile)) {
                Log::warning('Não foi possível remover o ficheiro temporário da declaração.');
            }

            throw new RuntimeException('Não foi possível preparar o documento temporário.');
        }

        try {
            if (! copy($this->template, $docx)) {
                throw new RuntimeException('Não foi possível copiar o modelo da declaração.');
            }

            $zip = new ZipArchive;

            if ($zip->open($docx) !== true) {
                throw new RuntimeException('Não foi possível abrir o modelo da declaração.');
            }

            $xml = $zip->getFromName('word/document.xml');

            if (! is_string($xml)) {
                $zip->close();
                throw new RuntimeException('O modelo da declaração não contém o documento principal.');
            }

            foreach ($substituicoes as $placeholder => $valor) {
                $xml = str_replace(
                    $placeholder,
                    htmlspecialchars($valor, ENT_XML1 | ENT_QUOTES, 'UTF-8'),
                    $xml
                );
            }

            $documentoGuardado = $zip->addFromString('word/document.xml', $xml);
            $arquivoFechado = $zip->close();

            if (! $documentoGuardado || ! $arquivoFechado) {
                throw new RuntimeException('Não foi possível gravar o conteúdo da declaração.');
            }

            return $docx;
        } catch (Throwable $exception) {
            if (! File::delete($docx)) {
                Log::warning('Não foi possível remover o DOCX após falha na geração da declaração.');
            }

            throw $exception;
        }
    }
}
