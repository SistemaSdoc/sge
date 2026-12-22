<?php

namespace App\Models\Tenant;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'grupo_pap_id',
    'numero',
    'origem',
    'utilizador_id',
    'utilizador_externo_id',
    'utilizador_externo_tenant_id',
    'utilizador_nome',
    'estado',
    'solicitado_em',
    'respondido_em',
    'concluido_em',
])]
class TemaPapRevisao extends Model
{
    use HasUuid;

    public const ESTADO_AGUARDA_CORRECAO = 'aguarda_correcao';

    public const ESTADO_AGUARDA_VALIDACAO = 'aguarda_validacao';

    public const ESTADO_CONCLUIDA = 'concluida';

    public const ESTADO_SUBSTITUIDA = 'substituida';

    public const ORIGEM_TUTOR = 'tutor';

    public const ORIGEM_COORDENACAO = 'coordenacao';

    public const CAMPOS_CORRECAO = [
        'tema_grupo' => 'Tema',
        'estudo_caso' => 'Estudo de caso',
        'problema' => 'Problema',
        'objectivo_geral' => 'Objectivo geral',
        'objectivos_especificos' => 'Objectivos específicos',
    ];

    protected $table = 'revisoes_tema_pap';

    protected function casts(): array
    {
        return [
            'solicitado_em' => 'datetime',
            'respondido_em' => 'datetime',
            'concluido_em' => 'datetime',
        ];
    }

    public function grupoPap(): BelongsTo
    {
        return $this->belongsTo(GrupoPap::class, 'grupo_pap_id');
    }

    public function correcoes(): HasMany
    {
        return $this->hasMany(TemaPapCorrecao::class, 'revisao_tema_pap_id');
    }
}
