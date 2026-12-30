<?php

namespace App\Models\Tenant;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;

class PautaStatus extends Model
{
    use HasUuid;

    protected $table = 'pauta_status';

    protected $fillable = [
        'turma_disciplina_professor_id',
        'periodo',
        'status',
        'finalizada_automaticamente',
        'finalizada_em',
        'submetida_director_em',
        'submetida_director_por',
    ];

    protected $casts = [
        'finalizada_em' => 'datetime',
        'submetida_director_em' => 'datetime',
    ];

    public function estaFinalizada(): bool
    {
        return $this->status === 'finalizada';
    }

    public function foiSubmetidaAoDirector(): bool
    {
        return $this->status === 'finalizada' && $this->submetida_director_em !== null;
    }

    public function aguardaSubmissaoAoDirector(): bool
    {
        return $this->status === 'finalizada' && $this->submetida_director_em === null;
    }

    public function turmaDisciplinaProfessor()
    {
        return $this->belongsTo(TurmaDisciplinaProfessor::class, 'turma_disciplina_professor_id');
    }
}