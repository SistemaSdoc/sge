<?php

namespace App\Models\Tenant;

use App\Models\Central\AnoLectivo;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

#[Fillable([
    'turma_id',
    'aluno_id',
    'activo',
    'ano_lectivo_id',
    'situacao',
    'resultado',
    'is_historico',
])]
class TurmaAluno extends Pivot
{
    use HasUuid;

    protected $table = 'turma_aluno';

    public $incrementing = false;

    public $keyType = 'string';

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'is_historico' => 'boolean',
        ];
    }

    public function turma(): BelongsTo
    {
        return $this->belongsTo(Turma::class, 'turma_id');
    }

    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class, 'aluno_id');
    }

    public function notas(): HasMany
    {
        return $this->hasMany(Nota::class, 'turma_aluno_id', 'id');
    }

    public function historicoNotas(): HasMany
    {
        return $this->hasMany(HistoricoNota::class, 'turma_aluno_id', 'id');
    }

    public function anoLectivo(): BelongsTo
    {
        return $this->belongsTo(AnoLectivo::class, 'ano_lectivo_id');
    }
    public function decisoesConselho(): HasMany
{
    return $this->hasMany(
        ConselhoNotaDecisao::class,
        'turma_aluno_id',
        'id'
    );
}

}
