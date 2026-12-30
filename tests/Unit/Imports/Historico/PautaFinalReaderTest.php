<?php

use App\Imports\Historico\PautaFinalReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

it('reads the FINAL sheet preserving grades, EEF, absences and documentary fields', function (): void {
    $spreadsheet = new Spreadsheet;

    $disciplinas = [
        'portugues' => [
            'nome' => 'Língua Portuguesa',
            'folha' => 'L.POR',
        ],
        'ingles' => [
            'nome' => 'Inglês',
            'folha' => 'INGL',
        ],
        'matematica' => [
            'nome' => 'Matemática',
            'folha' => 'MATE',
        ],
        'tlp' => [
            'nome' => 'TLP',
            'folha' => 'TLP',
        ],
        'tic' => [
            'nome' => 'TIC',
            'folha' => 'TIC',
        ],
        'oae' => [
            'nome' => 'OAE',
            'folha' => 'OAE',
        ],
        'base_de_dados' => [
            'nome' => 'Base de Dados',
            'folha' => 'BD',
        ],
        'fai' => [
            'nome' => 'FAI',
            'folha' => 'FAI',
        ],
    ];

    $referencia = $spreadsheet->getActiveSheet();
    $referencia->setTitle('L.POR');

    $referencia->setCellValue('A9', 'Nº');
    $referencia->setCellValue('B9', 'NOME');
    $referencia->setCellValue('A11', 1);
    $referencia->setCellValue('B11', 'Aluno de Teste');

    $rotulos = [
        'D' => 'MAC1',
        'E' => 'NPP1',
        'F' => 'NPT1',
        'G' => 'MT1',
        'H' => 'FI1',
        'I' => 'MAC2',
        'J' => 'NPP2',
        'K' => 'NPT2',
        'L' => 'MT2',
        'M' => 'FI2',
        'N' => 'MAC3',
        'O' => 'NPP3',
        'P' => 'NPT3',
        'Q' => 'MT3',
        'R' => 'MFD',
        'S' => 'FI',
        'T' => 'RESULTADO',
    ];

    foreach ($disciplinas as $chave => $disciplina) {
        if ($disciplina['folha'] === 'L.POR') {
            $folha = $referencia;
        } else {
            $folha = $spreadsheet->createSheet();
            $folha->setTitle($disciplina['folha']);
        }

        $folha->setCellValue(
            'A8',
            'DISCIPLINA: '.$disciplina['nome']
        );

        $colunaNumero = $disciplina['folha'] === 'BD' ? 'B' : 'A';
        $colunaNome = $disciplina['folha'] === 'BD' ? 'C' : 'B';

        $folha->setCellValue("{$colunaNumero}9", 'Nº');
        $folha->setCellValue("{$colunaNome}9", 'NOME');

        foreach ($rotulos as $coluna => $rotulo) {
            $folha->setCellValue("{$coluna}10", $rotulo);
        }

        $folha->setCellValue("{$colunaNumero}11", 1);
        $folha->setCellValue("{$colunaNome}11", 'Aluno de Teste');

        if ($chave === 'portugues') {
            $folha->setCellValue('G11', 12.5);
            $folha->setCellValue('R11', 13.2);
            $folha->setCellValue('S11', 0);
        }

        if ($chave === 'matematica') {
            $folha->setCellValue('G11', 'EEF');
        }
    }

    $final = $spreadsheet->createSheet();
    $final->setTitle('P.FINAL');

    $final->setCellValue('C12', '10ª Classe');
    $final->setCellValue(
        'F13',
        'CURSO: TÉCNICO DE INFORMÁTICA DE GESTÃO'
    );
    $final->setCellValue('AT12', 'Ano : 2023/2024');
    $final->setCellValue('AT13', 'Sala : 05');

    $final->setCellValue('B14', 'Nº');
    $final->setCellValue('C14', 'NOME DO ALUNO');
    $final->setCellValue('AT15', 'RESULTADO');
    $final->setCellValue('AV15', 'Q.HONRA');

    $final->setCellValue('B17', 1);
    $final->setCellValue('C17', "='L.POR'!B11");

    $indice = 0;

    foreach ($disciplinas as $chave => $disciplina) {
        $colunaInicialIndice = 4 + ($indice * 4);

        $colunaInicial = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(
            $colunaInicialIndice
        );

        $final->setCellValue(
            "{$colunaInicial}14",
            $disciplina['nome']
        );

        foreach (['MT1', 'MT2', 'MT3', 'MFD'] as $deslocamento => $rotulo) {
            $coluna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(
                $colunaInicialIndice + $deslocamento
            );

            $final->setCellValue("{$coluna}16", $rotulo);
        }

        if ($chave === 'portugues') {
            $final->setCellValue("{$colunaInicial}17", 12.5);
            $final->setCellValue(
                \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(
                    $colunaInicialIndice + 3
                ).'17',
                13.2
            );
        }

        if ($chave === 'matematica') {
            $final->setCellValue("{$colunaInicial}17", 'EEF');
        }

        $indice++;
    }

    $final->setCellValue('AT17', 'APTO DEF. MAT, TIC');
    $final->setCellValue('AV17', 0);
    $final->setCellValue('B18', 'E.EF - Excluido por Excesso de Faltas');

    $path = tempnam(sys_get_temp_dir(), 'pauta-final-');

    if ($path === false) {
        throw new RuntimeException(
            'Não foi possível criar o ficheiro temporário.'
        );
    }

    $ficheiro = $path.'.xlsx';
    unlink($path);

    try {
        (new Xlsx($spreadsheet))->save($ficheiro);

        $resultado = app(PautaFinalReader::class)->ler($ficheiro);
    } finally {
        $spreadsheet->disconnectWorksheets();

        if (is_file($ficheiro)) {
            unlink($ficheiro);
        }
    }

    $aluno = $resultado['alunos'][0];



    expect($resultado['folha_origem'])->toBe('P.FINAL')
        ->and($resultado['classificacao_folha'])
            ->toBe('CONSOLIDACAO_ANUAL_DETALHADA')
        ->and($resultado['ano_lectivo_lido'])->toBe('2023/2024')
        ->and($resultado['classe_lida'])->toBe('10ª Classe')
        ->and($resultado['curso_lido'])->toBe('TÉCNICO DE INFORMÁTICA DE GESTÃO')
        ->and($resultado['sala_lida'])->toBe('05')
        ->and($resultado['disciplinas'])->toHaveCount(8)
        ->and($resultado['alunos'])->toHaveCount(1)
        ->and($aluno['numero_pauta'])->toBe('1')
        ->and($aluno['aluno_nome_lido'])->toBe('Aluno de Teste')
        ->and($aluno['disciplinas']['lingua_portuguesa']['mt1']['valor'])->toBe(12.5)
        ->and($aluno['disciplinas']['lingua_portuguesa']['mfd']['valor'])->toBe(13.2)
        ->and($aluno['disciplinas']['lingua_portuguesa']['faltas_injustificadas']['valor'])->toBe(0.0)
        ->and($aluno['disciplinas']['matematica']['mt1']['valor'])->toBe('EEF')
        ->and($aluno['disciplinas']['matematica']['mt2']['valor'])->toBeNull()
        ->and($aluno['resultado_final']['valor'])->toBe('APTO DEF. MAT, TIC')
        ->and($aluno['quadro_honra']['valor'])->toBe(0.0)
        ->and($resultado['observacoes_documentais'])->toHaveCount(1)
        ->and($resultado['observacoes_documentais'][0]['tipo'])->toBe('MARCADOR_DOCUMENTAL')
        ->and(collect($resultado['anomalias'])->pluck('tipo'))
            ->toContain('EEF_COMO_ESTADO', 'BLOCO_SEM_VALORES');
});

it('rejects a workbook without the FINAL sheet', function (): void {
    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->setTitle('L.POR');

    $path = tempnam(sys_get_temp_dir(), 'pauta-sem-final-');

    if ($path === false) {
        throw new RuntimeException(
            'Não foi possível criar o ficheiro temporário.'
        );
    }

    $ficheiro = $path.'.xlsx';
    unlink($path);

    try {
        (new Xlsx($spreadsheet))->save($ficheiro);

        expect(fn () => app(PautaFinalReader::class)->ler($ficheiro))
            ->toThrow(
                RuntimeException::class,
                'Não foi possível identificar automaticamente uma folha de consolidação válida'
            );
    } finally {
        $spreadsheet->disconnectWorksheets();

        if (is_file($ficheiro)) {
            unlink($ficheiro);
        }
    }
});
