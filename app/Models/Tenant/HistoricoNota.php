<?php

namespace App\Models\Tenant;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'tenant_id',
    'turma_aluno_id',
    'historico_percurso_id',
    'aluno_id',
    'turma_id',
    'ano_lectivo_id',
    'disciplina_id',
    'mac1',
    'npp1',
    'npt1',
    'mt1',
    'mac2',
    'npp2',
    'npt2',
    'mt2',
    'mac3',
    'npp3',
    'npt3',
    'mt3',
    'fi1',
    'fi2',
    'fi3',
    'mfd',
    'ex',
    'mf',
    'fi_anual',
    'resultado',
    'desistencia',
    'origem',
    'import_batch_id',
    'import_row_id',
])]
class HistoricoNota extends Model
{
    use HasUuid;

    protected function casts(): array
    {
        return [
            'mt1' => 'integer',
            'mt2' => 'integer',
            'mt3' => 'integer',
            'mfd' => 'integer',
            'desistencia' => 'boolean',
            'mac1' => 'decimal:2',
            'npp1' => 'decimal:2',
            'npt1' => 'decimal:2',
            'mac2' => 'decimal:2',
            'npp2' => 'decimal:2',
            'npt2' => 'decimal:2',
            'mac3' => 'decimal:2',
            'npp3' => 'decimal:2',
            'npt3' => 'decimal:2',
            'fi1' => 'decimal:2',
            'fi2' => 'decimal:2',
            'fi3' => 'decimal:2',
            'ex' => 'decimal:2',
            'mf' => 'decimal:2',
            'fi_anual' => 'decimal:2',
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

    public function disciplina(): BelongsTo
    {
        return $this->belongsTo(Disciplina::class, 'disciplina_id');
    }

    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class, 'aluno_id');
    }

    public function historicoNota(): HasOne
    {
        return $this->hasOne(HistoricoNota::class, 'import_row_id');
    }

    public function importRow(): BelongsTo
    {
        return $this->belongsTo(ImportRow::class, 'import_row_id');
    }
}
