<?php

namespace App\Services\Tenant\Historico;

use App\Models\Tenant\Disciplina;
use Illuminate\Support\Str;

class DisciplinaResolver
{
    /**
     * Equivalências explícitas entre designações da pauta
     * e siglas oficiais do catálogo central.
     *
     * @var array<string, string>
     */
    private const EQUIVALENCIAS = [
        'TLPROGRAMACAO' => 'TLP',
    ];

    /**
     * Constrói o índice de resolução por nome, sigla e equivalências.
     *
     * Designações ambíguas ficam indisponíveis para resolução automática.
     *
     * @return array<string, string>
     */
    public function obterIndice(): array
    {
        $disciplinas = Disciplina::query()->get([
            'id',
            'nome',
            'sigla',
        ]);

        $indice = [];

        foreach ($disciplinas as $disciplina) {
            $id = (string) $disciplina->id;

            foreach ([$disciplina->nome, $disciplina->sigla] as $designacao) {
                $chave = $this->normalizar($designacao);

                if ($chave === '') {
                    continue;
                }

                $this->adicionarAoIndice($indice, $chave, $id);
            }
        }

        foreach (self::EQUIVALENCIAS as $origem => $destino) {
            $chaveOrigem = $this->normalizar($origem);
            $chaveDestino = $this->normalizar($destino);

            $id = $indice[$chaveDestino] ?? null;

            if ($id !== null) {
                $this->adicionarAoIndice($indice, $chaveOrigem, $id);
            }
        }

        return array_filter(
            $indice,
            static fn ($id): bool => is_string($id)
        );
    }

    /**
     * Remove acentos, pontuação e espaços.
     *
     * Ex.: "T. I . C ." => "TIC"
     * Ex.: "B.D" => "BD"
     */
    public function normalizar(?string $designacao): string
    {
        if ($designacao === null) {
            return '';
        }

        $texto = Str::ascii($designacao);
        $texto = mb_strtoupper($texto);

        return preg_replace('/[^A-Z0-9]+/', '', $texto) ?? '';
    }

    /**
     * Regista uma designação ou marca-a como ambígua.
     *
     * @param array<string, string|null> $indice
     */
    private function adicionarAoIndice(
        array &$indice,
        string $chave,
        string $id
    ): void {
        if (! array_key_exists($chave, $indice)) {
            $indice[$chave] = $id;

            return;
        }

        if ($indice[$chave] !== $id) {
            $indice[$chave] = null;
        }
    }
}
