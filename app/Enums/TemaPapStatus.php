<?php

namespace App\Enums;

enum TemaPapStatus: string
{
    case RASCUNHO = 'rascunho';
    case SUBMETIDO = 'submetido';
    case PENDENTE = 'pendente';
    case APROVADO = 'aprovado';
    case REPROVADO = 'reprovado';
    case MELHORIA_SOLICITADA = 'melhoria-solicitada';
    case MELHORIA_SOLICITADA_TUTOR = 'melhoria-solicitada-tutor';
    case MELHORIA_SOLICITADA_COORDENACAO = 'melhoria-solicitada-coordenacao';
    case ARQUIVADO = 'arquivado';

    public const UNKNOWN_LABEL = 'Estado não definido';

    public function label(): string
    {
        return match ($this) {
            self::RASCUNHO => 'Não submetido',
            self::SUBMETIDO => 'Em análise pelo Tutor',
            self::PENDENTE => 'Em análise pela Coordenação',
            self::APROVADO => 'Aprovado',
            self::REPROVADO => 'Reprovado',
            self::MELHORIA_SOLICITADA => 'Correção solicitada',
            self::MELHORIA_SOLICITADA_TUTOR => 'Correção solicitada pelo Tutor',
            self::MELHORIA_SOLICITADA_COORDENACAO => 'Correção solicitada pela Coordenação',
            self::ARQUIVADO => 'Arquivado',
        };
    }

    public function historicalLabel(): string
    {
        return $this === self::SUBMETIDO ? 'Reenviado' : $this->label();
    }

    /**
     * @return array<string, array{value: string, label: string}>
     */
    public static function options(bool $historical = false): array
    {
        $options = [];

        foreach (self::cases() as $status) {
            $options[strtolower($status->name)] = [
                'value' => $status->value,
                'label' => $historical ? $status->historicalLabel() : $status->label(),
            ];
        }

        return $options;
    }
}
