<?php

namespace App\Enums;

enum TipoDocumentoCodigo: string
{
    case DECLARACAO_SEM_NOTAS = 'declaracao_sem_notas';
    case DECLARACAO_COM_NOTAS = 'declaracao_com_notas';
    case HISTORICO = 'historico';
    case CERTIFICADO = 'certificado';

    public static function suportados(): array
    {
        return array_map(
            static fn (self $tipo): string => $tipo->value,
            self::cases(),
        );
    }

    public static function emitidosPelaTutela(): array
    {
        return [
            self::CERTIFICADO->value,
            self::DECLARACAO_COM_NOTAS->value,
        ];
    }

    public static function declaracoes(): array
    {
        return [
            self::DECLARACAO_SEM_NOTAS->value,
            self::DECLARACAO_COM_NOTAS->value,
        ];
    }
}
