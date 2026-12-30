<?php

namespace App\Models\Tenant;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tenant_id',
    'user_id',
    'ficheiro_nome',
    'ficheiro_hash',
    'turma_id',
    'ano_lectivo_id',
    'modo',
    'estado',
    'contadores',
    'confirmado_em',
    'cancelado_em',
])]
class ImportBatch extends Model
{
    use HasUuid;

    protected function casts(): array
    {
        return [
            'contadores' => 'array',
            'confirmado_em' => 'datetime',
            'cancelado_em' => 'datetime',
        ];
    }


    public function rows(): HasMany
{
    return $this->hasMany(ImportRow::class, 'import_batch_id');
}

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    public function alunos(): HasMany
{
    return $this->hasMany(ImportBatchAluno::class, 'import_batch_id');
}
public function turma(): BelongsTo
{
    return $this->belongsTo(Turma::class, 'turma_id');
}

}
