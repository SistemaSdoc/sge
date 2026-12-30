<?php

namespace App\Models\Tenant;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

#[Fillable([
    'classe_turno_disciplina_id',
    'turma_id',
    'professor_id',
])]

class TurmaDisciplinaProfessor extends Pivot
{
    use HasUuid;

    protected $table = 'turma_disciplina_professor';

    public $incrementing = false;

    public $keyType = 'string';

    public function turma()
    {
        return $this->belongsTo(Turma::class);
    }

    public function professor()
    {
        return $this->belongsTo(Professor::class);
    }

    public function classeTurnoDisciplina()
    {
        return $this->belongsTo(ClasseTurnoDisciplina::class, 'classe_turno_disciplina_id');
    }

    public function notas()
    {
        return $this->hasMany(Nota::class, 'turma_disciplina_professor_id');
    }

    public function pautaStatuses()
    {
        return $this->hasMany(PautaStatus::class, 'turma_disciplina_professor_id');
    }

    public function solicitacoesEdicaoPauta()
    {
        return $this->hasMany(SolicitacaoEdicaoPauta::class, 'turma_disciplina_professor_id');
    }

    public function temHistorico(): bool
    {
        return $this->notas()->exists()
            || $this->pautaStatuses()
                ->whereIn('status', ['finalizada', 'expirada'])
                ->exists()
            || $this->solicitacoesEdicaoPauta()->exists();
    }

    public function decisoesConselho(): HasMany
    {
        return $this->hasMany(
            ConselhoNotaDecisao::class,
            'turma_disciplina_professor_id',
            'id'
        );
    }

    public function miniPautaArquivos(): HasMany
    {
        return $this->hasMany(
            MiniPautaArquivo::class,
            'turma_disciplina_professor_id',
            'id'
        );
    }
}
