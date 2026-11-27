<?php

namespace App\Enums;

enum TrabalhoPapStatus: string
{
    case PENDENTE_ENTREGA = 'pendente_entrega';
    case EM_ANALISE_TUTOR = 'em_analise_tutor';
    case CORRECAO_TUTOR = 'correcao_tutor';
    case EM_ANALISE_COORDENACAO = 'em_analise_coordenacao';
    case CORRECAO_COORDENACAO = 'correcao_coordenacao';
    case APROVADO = 'aprovado';
    case REPROVADO = 'reprovado';

    public const UNKNOWN_LABEL = 'Estado não definido';

    public function label(): string
    {
        return match ($this) {
            self::PENDENTE_ENTREGA => 'Aguarda entrega',
            self::EM_ANALISE_TUTOR => 'Em análise — Tutor',
            self::CORRECAO_TUTOR => 'Correção solicitada — Tutor',
            self::EM_ANALISE_COORDENACAO => 'Em análise — Coordenação',
            self::CORRECAO_COORDENACAO => 'Correção solicitada — Coordenação',
            self::APROVADO => 'Aprovado',
            self::REPROVADO => 'Reprovado',
        };
    }

    /**
     * @return array<string, array{value: string, label: string}>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $status) {
            $options[strtolower($status->name)] = [
                'value' => $status->value,
                'label' => $status->label(),
            ];
        }

        return $options;
    }
}
