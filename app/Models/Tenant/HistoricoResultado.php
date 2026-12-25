<?php

namespace App\Models\Tenant;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tenant_id',
    'turma_aluno_id',
    'aluno_id',
    'turma_id',
    'ano_lectivo_id',
    'resultado_final',
    'quadro_honra',
    'import_batch_id',
])]
class HistoricoResultado extends Model
{
    use HasUuid;

    protected function casts(): array
    {
        return [
            'quadro_honra' => 'decimal:2',
        ];
    }

    public function turmaAluno(): BelongsTo
    {
        return $this->belongsTo(TurmaAluno::class, 'turma_aluno_id');
    }

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class, 'import_batch_id');
    }


    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class, 'aluno_id');
    }
}
