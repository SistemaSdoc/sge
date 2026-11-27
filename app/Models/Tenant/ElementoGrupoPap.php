<?php

namespace App\Models\Tenant;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'grupo_pap_id',
    'aluno_id',
    'nota_individual',
])]

class ElementoGrupoPap extends Model
{
    use HasUuid;

    protected $table = 'elementos_grupo_pap';

    protected $primaryKey = 'id';

    protected function notaIndividual(): Attribute
    {
        return Attribute::make(
            get: static fn (mixed $value): ?int => $value === null
                ? null
                : (int) round((float) $value, 0, PHP_ROUND_HALF_UP),
            set: static fn (mixed $value): mixed => $value === null || ! is_numeric($value)
                ? $value
                : (int) round((float) $value, 0, PHP_ROUND_HALF_UP),
        );
    }

    public function grupoPap()
    {
        return $this->belongsTo(GrupoPap::class, 'grupo_pap_id');
    }

    public function aluno()
    {
        return $this->belongsTo(Aluno::class, 'aluno_id');
    }
}
