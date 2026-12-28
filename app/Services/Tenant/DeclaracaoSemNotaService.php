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
use RuntimeException;
use Throwable;
use ZipArchive;

class DeclaracaoSemNotaService
{
    private string $template;

    public function __construct()
    {
        $this->template = storage_path('app/templates/Declaracao_template.docx');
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
        $candidato = $aluno->inscricao?->candidato;
        $anoLectivo = $turma->anoLectivo ?? $aluno->inscricao?->anoLectivo;

        if (! $candidato) {
            throw new RuntimeException('Não foi possível identificar o candidato associado ao aluno.');
        }

        if (! $anoLectivo) {
            throw new RuntimeException('Não foi possível identificar o ano lectivo da declaração.');
        }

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

        if (! $turmaAluno) {
            throw new RuntimeException('O aluno não está associado à turma seleccionada.');
        }

        $notaFinal = $turmaAluno->notas()
            ->where('periodo', 3)
            ->first();

        $numeroDeclaracao = TurmaAluno::whereHas(
            'turma',
            fn ($q) => $q->where('ano_lectivo_id', $anoLectivo->id)
        )->where('created_at', '<=', $turmaAluno->created_at)
            ->count();

        $resultado = $notaFinal?->situacao_anual ?? 'Não Apto';

        $substituicoes = [
            'nome da instituição ou colégio' => mb_strtoupper($instituicao->nome, 'UTF-8'),
            'declaracao_numero' => 'Nº'.str_pad($numeroDeclaracao, 3, '0', STR_PAD_LEFT).'/SP/'.now()->year,
            '[finalidade do doc.]' => $efeito ?: 'de frequência e aproveitamento escolar',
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

        if (! is_file($this->template) || ! is_readable($this->template)) {
            throw new RuntimeException(
                "Template da declaração sem notas não encontrado ou sem permissão de leitura: {$this->template}"
            );
        }

        $tmpBase = tempnam(sys_get_temp_dir(), 'decl_');

        if ($tmpBase === false) {
            throw new RuntimeException('Não foi possível criar o ficheiro temporário da declaração.');
        }

        $tmp = $tmpBase.'.docx';

        if (! rename($tmpBase, $tmp)) {
            @unlink($tmpBase);
            throw new RuntimeException('Não foi possível preparar o ficheiro temporário DOCX.');
        }

        $zip = new ZipArchive;
        $zipAberto = false;

        try {
            if (! copy($this->template, $tmp)) {
                throw new RuntimeException('Não foi possível copiar o template da declaração.');
            }

            if ($zip->open($tmp) !== true) {
                throw new RuntimeException('Não foi possível abrir o template DOCX da declaração.');
            }

            $zipAberto = true;
            $xml = $zip->getFromName('word/document.xml');

            if ($xml === false) {
                throw new RuntimeException('O template DOCX não contém word/document.xml.');
            }

            foreach ($substituicoes as $placeholder => $valor) {
                $xml = str_replace(
                    $placeholder,
                    htmlspecialchars((string) $valor, ENT_XML1 | ENT_QUOTES, 'UTF-8'),
                    $xml
                );
            }

            if (! $zip->addFromString('word/document.xml', $xml)) {
                throw new RuntimeException('Não foi possível actualizar o conteúdo da declaração.');
            }

            if (! $zip->close()) {
                $zipAberto = false;
                throw new RuntimeException('Não foi possível finalizar o ficheiro DOCX da declaração.');
            }

            $zipAberto = false;

            return $tmp;
        } catch (Throwable $exception) {
            if ($zipAberto) {
                $zip->close();
            }

            if (is_file($tmp)) {
                @unlink($tmp);
            }

            throw $exception;
        }
    }
}
