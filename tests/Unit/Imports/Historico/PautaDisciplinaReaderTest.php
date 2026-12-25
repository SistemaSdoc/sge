<?php

use App\Imports\Historico\PautaDisciplinaReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

it('reads shifted mini-pauta columns, preserves decimals and detects duplicates and desistência', function (): void {
    $spreadsheet = new Spreadsheet;
    $folha = $spreadsheet->getActiveSheet();
    $folha->setTitle('INGL');
    $folha->setCellValue('A8', 'DISCIPLINA: Inglês');
    $folha->setCellValue('B9', 'Nº Proc');
    $folha->setCellValue('C9', 'NOME');
    $folha->setCellValue('D10', 'MAC');
    $folha->setCellValue('E10', 'NPP');
    $folha->setCellValue('F10', 'NPT');
    $folha->setCellValue('G10', 'MT1');
    $folha->setCellValue('H10', 'F. I');
    $folha->setCellValue('I10', 'MAC');
    $folha->setCellValue('J10', 'NPP');
    $folha->setCellValue('K10', 'NPT');
    $folha->setCellValue('L10', 'MT2');
    $folha->setCellValue('M10', 'F. I');
    $folha->setCellValue('N10', 'MAC');
    $folha->setCellValue('O10', 'NPP');
    $folha->setCellValue('P10', 'NPT');
    $folha->setCellValue('Q10', 'MT3');
    $folha->setCellValue('R10', 'MFD');
    $folha->setCellValue('S10', 'EX');
    $folha->setCellValue('T10', 'MF');
    $folha->setCellValue('U10', 'F.I');
    $folha->setCellValue('B11', '00023');
    $folha->setCellValue('C11', 'Aluno de Teste');
    $folha->setCellValue('D11', 12.5);
    $folha->setCellValue('E11', 13);
    $folha->setCellValue('F11', 14);
    $folha->setCellValue('G11', '=SUM(D11:F11)/3');
    $folha->setCellValue('H11', 'D');
    $folha->setCellValue('I11', 14);
    $folha->setCellValue('J11', 15);
    $folha->setCellValue('K11', 16);
    $folha->setCellValue('L11', 15);
    $folha->setCellValue('M11', 4);
    $folha->setCellValue('N11', 17);
    $folha->setCellValue('O11', 18);
    $folha->setCellValue('P11', 19);
    $folha->setCellValue('Q11', 18);
    $folha->setCellValue('R11', 13.2);
    $folha->setCellValue('S11', 14);
    $folha->setCellValue('T11', 14.5);
    $folha->setCellValue('U11', 2);
    $folha->setCellValue('B12', '00024');
    $folha->setCellValue('C12', 'Aluno de Teste');
    $folha->setCellValue('D12', 0);
    $folha->setCellValue('R12', 10.4);
    $folha->setCellValue('C13', 'PROF.');
    $folha->setCellValue('C14', 'O Sub-Director');
    $folha->setCellValue('D14', '      /           /');

    $outraFolha = $spreadsheet->createSheet();
    $outraFolha->setTitle('MAT');
    $outraFolha->setCellValue('B9', 'Nº Proc');
    $outraFolha->setCellValue('C9', 'NOME');
    $outraFolha->setCellValue('D10', 'MAC');
    $outraFolha->setCellValue('B11', '00023');
    $outraFolha->setCellValue('C11', 'Aluno de Teste');
    $outraFolha->setCellValue('D11', 12);

    $path = tempnam(sys_get_temp_dir(), 'pauta-historico-');
    if ($path === false) {
        throw new RuntimeException('Não foi possível criar o ficheiro temporário.');
    }

    $ficheiro = $path.'.xlsx';
    unlink($path);

    try {
        (new Xlsx($spreadsheet))->save($ficheiro);

        $linhas = app(PautaDisciplinaReader::class)->ler($ficheiro);
    } finally {
        $spreadsheet->disconnectWorksheets();
        if (is_file($ficheiro)) {
            unlink($ficheiro);
        }
    }

    expect($linhas)->toHaveCount(3)
        ->and($linhas[0]['folha_origem'])->toBe('INGL')
        ->and($linhas[0]['linha_origem'])->toBe(11)
        ->and($linhas[0]['disciplina_lida'])->toBe('Inglês')
        ->and($linhas[0]['numero_processo_lido'])->toBe('00023')
        ->and($linhas[0]['mac1'])->toBe(12.5)
        ->and($linhas[0]['npp3'])->toBe(18.0)
        ->and($linhas[0]['npt3'])->toBe(19.0)
        ->and($linhas[0]['mt3'])->toBe(18.0)
        ->and($linhas[0]['mt1'])->toBe(13.166666666666666)
        ->and($linhas[0]['fi1'])->toBeNull()
        ->and($linhas[0]['fi2'])->toBe(4)
        ->and($linhas[0]['fi3'])->toBeNull()
        ->and($linhas[0]['desistencia'])->toBeTrue()
        ->and($linhas[0]['mfd'])->toBe(13.2)
        ->and($linhas[0]['ex'])->toBe(14.0)
        ->and($linhas[0]['mf'])->toBe(14.5)
        ->and($linhas[0]['origem'])->toBe('IMPORTADA')
        ->and($linhas[0]['fi_anual'])->toBe(2)
        ->and($linhas[0]['possivel_duplicado'])->toBeTrue()
        ->and($linhas[1]['mac1'])->toBe(0.0)
        ->and($linhas[1]['mf'])->toBe(10.4)
        ->and($linhas[1]['origem'])->toBe('DERIVADA')
        ->and($linhas[1]['possivel_duplicado'])->toBeTrue()
        ->and($linhas[2]['folha_origem'])->toBe('MAT')
        ->and($linhas[2]['possivel_duplicado'])->toBeFalse();
});

it('rejects a missing workbook instead of returning an empty import', function (): void {
    expect(fn () => app(PautaDisciplinaReader::class)->ler('/tmp/ficheiro-inexistente.xls'))
        ->toThrow(InvalidArgumentException::class);
});
