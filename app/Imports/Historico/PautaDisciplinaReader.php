<?php

namespace App\Imports\Historico;

use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

class PautaDisciplinaReader
{
    /**
     * @return list<array{
     *     folha_origem: string,
     *     linha_origem: int,
     *     disciplina_lida: string,
     *     aluno_nome_lido: string,
     *     numero_processo_lido: ?string,
     *     numero_pauta: ?string,
     *     mac1: ?float,
     *     mac2: ?float,
     *     mac3: ?float,
     *     npp1: ?float,
     *     npp2: ?float,
     *     npp3: ?float,
     *     npt1: ?float,
     *     npt2: ?float,
     *     npt3: ?float,
     *     mt1: ?float,
     *     mt2: ?float,
     *     mt3: ?float,
     *     fi1: ?int,
     *     fi2: ?int,
     *     fi3: ?int,
     *     mfd: ?float,
     *     ex: ?float,
     *     mf: ?float,
     *     fi_anual: ?int,
     *     resultado: ?string,
     *     desistencia: bool,
     *     origem: string,
     *     possivel_duplicado: bool
     * }>
     */
    public function ler(string $caminho): array
    {
        if (! is_file($caminho) || ! is_readable($caminho)) {
            throw new InvalidArgumentException("O ficheiro da pauta não existe ou não pode ser lido: {$caminho}");
        }

        $reader = IOFactory::createReaderForFile($caminho);
        $reader->setReadDataOnly(true);
        $workbook = $reader->load($caminho);
        $linhas = [];

        foreach ($workbook->getWorksheetIterator() as $folha) {
            array_push($linhas, ...$this->lerFolha($folha));
        }

        if ($linhas === []) {
            throw new RuntimeException('O ficheiro não contém linhas de alunos em formato de mini-pauta.');
        }

        return $this->marcarDuplicados($linhas);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function lerFolha(Worksheet $folha): array
    {
        $cabecalho = $this->localizarCabecalho($folha);
        if ($cabecalho === null) {
            return [];
        }

        [$linhaIdentificacao, $linhaNotas, $colunaNome, $colunaProcesso, $colunaNumeroPauta, $colunasNotas] = $cabecalho;
        $disciplina = $this->localizarDisciplina($folha, $linhaIdentificacao) ?? $folha->getTitle();
        $linhas = [];
        $primeiraLinhaDados = $linhaNotas + 1;
        $ultimaLinha = $folha->getHighestDataRow();

        for ($linha = $primeiraLinhaDados; $linha <= $ultimaLinha; $linha++) {
            if ($this->ehCabecalhoRepetido($folha, $linha, $colunaNome)) {
                break;
            }

            $nomeLido = trim((string) $folha->getCell($colunaNome.$linha)->getCalculatedValue());
            if ($nomeLido === '' || $this->ehMarcadorFim($nomeLido)) {
                if ($this->ehMarcadorFim($nomeLido)) {
                    break;
                }

                continue;
            }

            $registo = [
                'folha_origem' => $folha->getTitle(),
                'linha_origem' => $linha,
                'disciplina_lida' => $disciplina,
                'aluno_nome_lido' => $nomeLido,
                'numero_processo_lido' => $colunaProcesso === null
                    ? null
                    : $this->textoCelula($folha, $colunaProcesso, $linha),
                'numero_pauta' => $colunaNumeroPauta === null
                    ? null
                    : $this->textoCelula($folha, $colunaNumeroPauta, $linha),
                'desistencia' => false,
                'resultado' => null,
            ];

            foreach ($this->camposVazios() as $campo => $valor) {
                $registo[$campo] = $valor;
            }

            foreach ($colunasNotas as $campo => $coluna) {
                $valor = $folha->getCell($coluna.$linha)->getCalculatedValue();

                if ($campo === 'resultado') {
                    $registo['resultado'] = $this->valorTexto($valor);

                    continue;
                }

                if (str_starts_with($campo, 'fi')) {
                    if (mb_strtoupper(trim((string) $valor)) === 'D') {
                        $registo['desistencia'] = true;

                        continue;
                    }

                    $registo[$campo] = $this->valorInteiro($valor);

                    continue;
                }

                $registo[$campo] = $this->valorDecimal($valor);
            }

            $registo['origem'] = 'IMPORTADA';
            if ($registo['mf'] === null && $registo['mfd'] !== null) {
                $registo['mf'] = $registo['mfd'];
                $registo['origem'] = 'DERIVADA';
            }

            $linhas[] = $registo;
        }

        return $linhas;
    }

    /**
     * @return array{int, int, string, ?string, ?string, array<string, string>}|null
     */

/**
 * @return array{int, int, string, ?string, ?string, array<string, string>}|null
 */
private function localizarCabecalho(Worksheet $folha): ?array
{
    $ultimaLinha = min($folha->getHighestDataRow(), 60);
    $ultimaColuna = $folha->getHighestDataColumn();

    for ($linha = 1; $linha < $ultimaLinha; $linha++) {
        $rotulos = [];

        foreach ([$linha, $linha + 1, $linha + 2] as $linhaRotulo) {
            if ($linhaRotulo > $ultimaLinha) {
                continue;
            }

            foreach ($folha->getRowIterator($linhaRotulo, $linhaRotulo) as $row) {
                foreach ($row->getCellIterator('A', $ultimaColuna) as $cell) {
                    $rotulo = $this->normalizarRotulo($cell->getValue());

                    if ($rotulo !== '') {
                        $rotulos[$linhaRotulo][$cell->getColumn()] = $rotulo;
                    }
                }
            }
        }

        $colunaNome = null;

        foreach ($rotulos[$linha] ?? [] as $coluna => $rotulo) {
            if (in_array($rotulo, ['NOME', 'NOMEALUNO', 'ALUNO'], true)) {
                $colunaNome = $coluna;
                break;
            }
        }

        if ($colunaNome === null) {
            continue;
        }

        $colunaProcesso = null;

        foreach ($rotulos as $rotulosLinha) {
            foreach ($rotulosLinha as $coluna => $rotulo) {
                if (in_array($rotulo, [
                    'PROC',
                    'PROCESSO',
                    'NUMEROPROCESSO',
                    'NPROCESSO',
                    'NPROC',
                ], true)) {
                    $colunaProcesso = $coluna;
                    break 2;
                }
            }
        }

        $colunaNumeroPauta = null;

        foreach ($rotulos[$linha] ?? [] as $coluna => $rotulo) {
            if (
                in_array($rotulo, ['N', 'NUMERO', 'NORD'], true)
                && $coluna < $colunaNome
            ) {
                $colunaNumeroPauta = $coluna;
            }
        }

        for (
            $linhaNotas = $linha + 1;
            $linhaNotas <= min($linha + 3, $ultimaLinha);
            $linhaNotas++
        ) {
            $colunasNotas = $this->mapearColunasNotas(
                $folha,
                $linhaNotas,
                $ultimaColuna
            );

            if ($colunasNotas !== []) {
                return [
                    $linha,
                    $linhaNotas,
                    $colunaNome,
                    $colunaProcesso,
                    $colunaNumeroPauta,
                    $colunasNotas,
                ];
            }
        }
    }

    return null;
}


    /**
     * @return array<string, string>
     */
    private function mapearColunasNotas(Worksheet $folha, int $linha, string $ultimaColuna): array
    {
        $colunas = [];
        $contadores = ['mac' => 0, 'npp' => 0, 'npt' => 0, 'mt' => 0, 'fi' => 0];
        $mfdEncontrada = false;
        $mfEncontrada = false;

        foreach ($folha->getRowIterator($linha, $linha) as $row) {
            foreach ($row->getCellIterator('A', $ultimaColuna) as $cell) {
                $rotulo = $this->normalizarRotulo($cell->getValue());
                $campo = match ($rotulo) {
                    'MAC' => $this->proximoTrimestre('mac', $contadores),
                    'NPP' => $this->proximoTrimestre('npp', $contadores),
                    'NPT' => $this->proximoTrimestre('npt', $contadores),
                    'MT', 'MT1', 'MT2', 'MT3' => $this->mapearMediaTrimestral($rotulo, $contadores),
                    'MFD' => 'mfd',
                    'EX' => 'ex',
                    'MF' => 'mf',
                    'FI' => $this->mapearFalta($contadores, $mfdEncontrada && $mfEncontrada),
                    'RESUL', 'RESULTADO' => 'resultado',
                    default => null,
                };

                if ($rotulo === 'MFD') {
                    $mfdEncontrada = true;
                } elseif ($rotulo === 'MF') {
                    $mfEncontrada = true;
                }

                if ($campo !== null) {
                    $colunas[$campo] = $cell->getColumn();
                }
            }
        }

        return $colunas;
    }

    /**
     * @param  array<string, int>  $contadores
     */
    private function proximoTrimestre(string $campo, array &$contadores): string
    {
        $contadores[$campo]++;

        return $campo.min($contadores[$campo], 3);
    }

    /**
     * @param  array<string, int>  $contadores
     */
    private function mapearMediaTrimestral(string $rotulo, array &$contadores): string
    {
        if (preg_match('/^MT([1-3])$/', $rotulo, $matches) === 1) {
            return 'mt'.$matches[1];
        }

        $contadores['mt']++;

        return 'mt'.min($contadores['mt'], 3);
    }

    /**
     * @param  array<string, int>  $contadores
     */
    private function mapearFalta(array &$contadores, bool $fiAnual): string
    {
        $contadores['fi']++;

        if ($fiAnual) {
            return 'fi_anual';
        }

        return 'fi'.min($contadores['fi'], 3);
    }

    private function localizarDisciplina(Worksheet $folha, int $linhaCabecalho): ?string
    {
        for ($linha = 1; $linha <= $linhaCabecalho; $linha++) {
            foreach ($folha->getRowIterator($linha, $linha) as $row) {
                foreach ($row->getCellIterator() as $cell) {
                    $valor = trim((string) $cell->getValue());
                    if (preg_match('/^DISCIPLINA\s*:\s*(.+)$/iu', $valor, $matches) === 1) {
                        return trim($matches[1]);
                    }
                }
            }
        }

        return null;
    }

    private function ehCabecalhoRepetido(Worksheet $folha, int $linha, string $colunaNome): bool
    {
        $valor = $this->normalizarRotulo($folha->getCell($colunaNome.$linha)->getValue());

        return in_array($valor, ['NOME', 'NOMEALUNO', 'ALUNO'], true);
    }

    private function ehMarcadorFim(string $valor): bool
    {
        return in_array($this->normalizarRotulo($valor), [
            'CADEIRANTES',
            'ALUNOSCADEIRANTES',
            'PROF',
            'PROFESSOR',
            'PROFESSORES',
        ], true);
    }

    /**
     * @param  list<array<string, mixed>>  $linhas
     * @return list<array<string, mixed>>
     */
    private function marcarDuplicados(array $linhas): array
    {
        $contagemNomes = [];
        $contagemProcessos = [];

        foreach ($linhas as $linha) {
            $folha = $this->normalizarRotulo($linha['folha_origem']);
            $nome = $folha.'|'.$this->normalizarRotulo($linha['aluno_nome_lido']);
            if ($nome !== '') {
                $contagemNomes[$nome] = ($contagemNomes[$nome] ?? 0) + 1;
            }

            $processo = $this->normalizarRotulo($linha['numero_processo_lido'] ?? '');
            if ($processo !== '') {
                $contagemProcessos[$folha.'|'.$processo] = ($contagemProcessos[$folha.'|'.$processo] ?? 0) + 1;
            }
        }

        foreach ($linhas as &$linha) {
            $folha = $this->normalizarRotulo($linha['folha_origem']);
            $nome = $folha.'|'.$this->normalizarRotulo($linha['aluno_nome_lido']);
            $processo = $folha.'|'.$this->normalizarRotulo($linha['numero_processo_lido'] ?? '');
            $linha['possivel_duplicado'] = ($contagemNomes[$nome] ?? 0) > 1
                || ($processo !== '|' && ($contagemProcessos[$processo] ?? 0) > 1);
        }
        unset($linha);

        return $linhas;
    }

    /**
     * @return array<string, float|int|null>
     */
    private function camposVazios(): array
    {
        return [
            'mac1' => null, 'mac2' => null, 'mac3' => null,
            'npp1' => null, 'npp2' => null, 'npp3' => null,
            'npt1' => null, 'npt2' => null, 'npt3' => null,
            'mt1' => null, 'mt2' => null, 'mt3' => null,
            'fi1' => null, 'fi2' => null, 'fi3' => null, 'fi_anual' => null,
            'mfd' => null, 'ex' => null, 'mf' => null,
        ];
    }

    private function normalizarRotulo(mixed $valor): string
    {
        return preg_replace('/[^A-Z0-9]/', '', mb_strtoupper(trim((string) $valor))) ?? '';
    }

    private function textoCelula(Worksheet $folha, string $coluna, int $linha): ?string
    {
        return $this->valorTexto($folha->getCell($coluna.$linha)->getCalculatedValue());
    }

    private function valorTexto(mixed $valor): ?string
    {
        $texto = trim((string) $valor);

        return $texto === '' ? null : $texto;
    }

    private function valorDecimal(mixed $valor): ?float
    {
        if ($valor === null || trim((string) $valor) === '') {
            return null;
        }

        if (is_numeric($valor)) {
            return (float) $valor;
        }

        $normalizado = str_replace(',', '.', trim((string) $valor));
        if (! is_numeric($normalizado)) {
            throw new RuntimeException("Valor de nota não numérico encontrado na pauta: {$valor}");
        }

        return (float) $normalizado;
    }

    private function valorInteiro(mixed $valor): ?int
    {
        $decimal = $this->valorDecimal($valor);

        if ($decimal === null) {
            return null;
        }

        if (floor($decimal) !== $decimal) {
            throw new RuntimeException("Valor de faltas não inteiro encontrado na pauta: {$valor}");
        }

        return (int) $decimal;
    }
}
