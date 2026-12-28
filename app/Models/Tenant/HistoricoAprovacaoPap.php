<?php

namespace App\Models\Tenant;

use App\Enums\TemaPapStatus;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoricoAprovacaoPap extends Model
{
    use HasUuid;

    protected $table = 'historico_aprovacao_pap';

    protected $primaryKey = 'id';

    protected $fillable = [
        'grupo_pap_id',
        'utilizador_id',
        'utilizador_externo_id',
        'utilizador_externo_tenant_id',
        'utilizador_nome',
        'tema',
        'estudo_caso',
        'problema',
        'objectivo_geral',
        'objectivos_especificos',
        'estado_anterior',
        'estado_novo',
        'comentario',
    ];

    protected function casts(): array
    {
        return [
            'estado_anterior' => TemaPapStatus::class,
            'estado_novo' => TemaPapStatus::class,
        ];
    }

    public function grupoPap(): BelongsTo
    {
        return $this->belongsTo(
            GrupoPap::class,
            'grupo_pap_id'
        );
    }

    public function utilizador(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'utilizador_id'
        )->withTrashed();
    }
}
