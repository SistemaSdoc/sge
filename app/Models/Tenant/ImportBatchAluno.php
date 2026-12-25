<?php

namespace App\Models\Tenant;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'import_batch_id',
    'aluno_id',
    'turma_aluno_id',
    'numero_pauta',
    'nome_original',
    'formula_nome_original',
    'resultado_final',
    'quadro_honra',
    'estado_resolucao',
    'motivos_json',
])]
class ImportBatchAluno extends Model
{
    use HasUuid;

    protected function casts(): array
    {
        return [
            'numero_pauta' => 'integer',
            'quadro_honra' => 'decimal:2',
            'motivos_json' => 'array',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class, 'import_batch_id');
    }

    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class, 'aluno_id');
    }

    public function turmaAluno(): BelongsTo
    {
        return $this->belongsTo(TurmaAluno::class, 'turma_aluno_id');
    }

    public function rows(): HasMany
    {
        return $this->hasMany(ImportRow::class, 'import_batch_aluno_id');
    }
}
