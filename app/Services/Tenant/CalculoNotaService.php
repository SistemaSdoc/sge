<?php

namespace App\Services\Tenant;

use App\Models\Tenant\Nota;

class CalculoNotaService
{
    public function calcularMediaTrimestral(
        ?float $mac,
        ?float $npp,
        ?float $npt
    ): ?float {
        if (
            is_null($mac) ||
            is_null($npp) ||
            is_null($npt)
        ) {
            return null;
        }

        return round(
            ($mac + $npp + $npt) / 3,
            1,
            PHP_ROUND_HALF_UP
        );
    }

    public function calcularMediaFinal(
        float $mt1,
        float $mt2,
        float $mt3
    ): float {
        return round(
            ($mt1 + $mt2 + $mt3) / 3,
            1,
            PHP_ROUND_HALF_UP
        );
    }

    public function situacaoTrimestral(
        ?float $media,
        int $faltas
    ): ?string {
        if (is_null($media)) {
            return null;
        }

        return match (true) {
            $faltas >= Nota::FALTAS_EEF_TRIMESTRAL => 'EEF',
            $media >= Nota::NOTA_MINIMA_APTO => 'APTO',
            default => 'N/APTO',
        };
    }

    public function situacaoAnual(
        float $mediaFinal,
        bool $temEEF
    ): string {
        if ($temEEF) {
            return 'EEF';
        }

        return $mediaFinal >= Nota::NOTA_MINIMA_APTO
            ? 'APTO'
            : 'N/APTO';
    }
}
