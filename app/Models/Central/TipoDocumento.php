<?php

namespace App\Models\Central;

use App\Enums\TipoDocumentoCodigo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

class TipoDocumento extends Model
{
    use CentralConnection, HasUuids;

    public static function codigosSuportados(): array
    {
        return TipoDocumentoCodigo::suportados();
    }

    public const CATEGORIAS = [
        'com_notas' => 'Com notas',
        'sem_notas' => 'Sem notas',
        'nao_aplicavel' => 'Não aplicável',
    ];

    protected $table = 'tipos_documentos';

    protected $fillable = [
        'codigo',
        'nome',
        'categoria',
        'descricao',
        'ativo',
    ];

    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
        ];
    }
}
