<?php

namespace App\Models\Tenant;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'revisao_tema_pap_id',
    'campo',
    'comentario',
])]
class TemaPapCorrecao extends Model
{
    use HasUuid;

    protected $table = 'correcoes_tema_pap';

    public function revisao(): BelongsTo
    {
        return $this->belongsTo(TemaPapRevisao::class, 'revisao_tema_pap_id');
    }
}
