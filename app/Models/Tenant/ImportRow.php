<?php

namespace App\Models\Tenant;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'import_batch_id',
    'import_batch_aluno_id',
    'folha_origem',
    'linha_origem',
    'disciplina_id',
    'disciplina_lida',
    'disciplina_estado',
    'mac',
    'npp',
    'npt',
    'mt1',
    'mt2',
    'mt3',
    'mt1_estado',
    'mt2_estado',
    'mt3_estado',
    'mfd',
    'mfd_estado',
    'fi1',
    'fi2',
    'fi3',
    'ex',
    'mf',
    'fi_anual',
    'faltas_injustificadas',
    'resultado',
    'desistencia',
    'mt_calculada',
    'mt_pauta',
    'mf_derivada',
    'estado',
    'motivos_json',
    'dados_origem_json',
    'formulas_json',
    'nota_id',
])]
class ImportRow extends Model
{
    use HasUuid;

    protected function casts(): array
    {
        return [
            'mt1' => 'integer',
            'mt2' => 'integer',
            'mt3' => 'integer',
            'mfd' => 'integer',
            'linha_origem' => 'integer',
            'desistencia' => 'boolean',
            'mac' => 'decimal:2',
            'npp' => 'decimal:2',
            'npt' => 'decimal:2',

            'fi1' => 'decimal:2',
            'fi2' => 'decimal:2',
            'fi3' => 'decimal:2',
            'ex' => 'decimal:2',
            'mf' => 'decimal:2',
            'fi_anual' => 'decimal:2',
            'faltas_injustificadas' => 'decimal:2',
            'mt_calculada' => 'decimal:2',
            'mt_pauta' => 'decimal:2',
            'mf_derivada' => 'decimal:2',
            'motivos_json' => 'array',
            'dados_origem_json' => 'array',
            'formulas_json' => 'array',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class, 'import_batch_id');
    }

    public function batchAluno(): BelongsTo
    {
        return $this->belongsTo(ImportBatchAluno::class, 'import_batch_aluno_id');
    }

    public function historicoNota(): HasOne
    {
        return $this->hasOne(HistoricoNota::class, 'import_row_id');
    }
}
