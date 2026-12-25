<?php

use App\Imports\Historico\PautaFinalReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

it('reads the FINAL sheet preserving grades, EEF, absences and documentary fields', function (): void {
    $spreadsheet = new Spreadsheet;
    $folha = $spreadsheet->getActiveSheet();
    $folha->setTitle('FINAL');

    $folha->setCellValue('C12', '10ª Classe');
    $folha->setCellValue('F13', 'CURSO: TÉCNICO DE INFORMÁTICA DE GESTÃO');
    $folha->setCellValue('AT12', 'Ano : 2023/2024');
    $folha->setCellValue('AT13', 'Sala : 05');

    $folha->setCellValue('B14', 'Nº');
    $folha->setCellValue('C14', 'NOME DO ALUNO');
    $folha->setCellValue('D16', 'MT1');
    $folha->setCellValue('E16', 'MT2');
    $folha->setCellValue('F16', 'MT3');
    $folha->setCellValue('G16', 'MFD');
    $folha->setCellValue('AT15', 'RESULTADO');
    $folha->setCellValue('AV15', 'Q.HONRA');

    $folha->setCellValue('B17', 1);
    $folha->setCellValue('C17', 'Aluno de Teste');

    $folha->setCellValue('D17', 12.5);
    $folha->setCellValue('E17', 13);
    $folha->setCellValue('F17', 14);
    $folha->setCellValue('G17', 13.2);
    $folha->setCellValue('H17', 0);

    $folha->setCellValue('N17', 'EEF');
    $folha->setCellValue('R17', 2);

    $folha->setCellValue('AT17', 'APTO DEF. MAT, TIC');
    $folha->setCellValue('AV17', 0);

    $folha->setCellValue('B18', 'E.EF - Excluido por Excesso de Faltas');

    $path = tempnam(sys_get_temp_dir(), 'pauta-final-');

    if ($path === false) {
        throw new RuntimeException('Não foi possível criar o ficheiro temporário.');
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

    expect($resultado['folha_origem'])->toBe('FINAL')
        ->and($resultado['ano_lectivo_lido'])->toBe('2023/2024')
        ->and($resultado['classe_lida'])->toBe('10ª Classe')
        ->and($resultado['curso_lido'])->toBe('TÉCNICO DE INFORMÁTICA DE GESTÃO')
        ->and($resultado['sala_lida'])->toBe('05')
        ->and($resultado['disciplinas'])->toHaveCount(8)
        ->and($resultado['alunos'])->toHaveCount(1)
        ->and($aluno['numero_pauta'])->toBe('1')
        ->and($aluno['aluno_nome_lido'])->toBe('Aluno de Teste')
        ->and($aluno['disciplinas']['portugues']['mt1']['valor'])->toBe(12.5)
        ->and($aluno['disciplinas']['portugues']['mfd']['valor'])->toBe(13.2)
        ->and($aluno['disciplinas']['portugues']['faltas_injustificadas']['valor'])->toBe(0.0)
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
        throw new RuntimeException('Não foi possível criar o ficheiro temporário.');
    }

    $ficheiro = $path.'.xlsx';
    unlink($path);

    try {
        (new Xlsx($spreadsheet))->save($ficheiro);

        expect(fn () => app(PautaFinalReader::class)->ler($ficheiro))
            ->toThrow(RuntimeException::class, 'A folha FINAL não foi encontrada');
    } finally {
        $spreadsheet->disconnectWorksheets();

        if (is_file($ficheiro)) {
            unlink($ficheiro);
        }
    }
});
