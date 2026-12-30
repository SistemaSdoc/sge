<?php

namespace App\Models\Tenant;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'turma_aluno_id',
    'turma_disciplina_professor_id',
    'periodo',
    'mac',
    'nota_prova_professor',
    'nota_prova_trimestral',
    'media_trimestral',
    'media_final',
    'faltas',
    'situacao_trimestral',
    'situacao_anual',
    'observacao',
    'is_rascunho',
])]

class Nota extends Model
{
    use HasUuid;

    public const FALTAS_EEF_TRIMESTRAL = 8;

    public const NOTA_MINIMA_APTO = 10.0;

    public const NOTA_RECUPERACAO_MIN = 7.0;

    public const NOTA_RECUPERACAO_MAX = 9.5;

    public const NOTA_MAX = 20.0;

    public const NOTA_MIN = 0.0;

    protected function casts(): array
    {
        return [
            'periodo' => 'integer',
        ];
    }

    public function turmaAluno()
    {
        return $this->belongsTo(TurmaAluno::class);
    }

    public function turmaDisciplinaProfessor()
    {
        return $this->belongsTo(TurmaDisciplinaProfessor::class);
    }

    protected function mac(): Attribute
    {
        return Attribute::make(
            get: fn ($v) => $v !== null ? (float) $v : null,
            set: fn ($v) => $this->sanitizeNota($v),
        );
    }

    protected function notaProvaProfessor(): Attribute
    {
        return Attribute::make(
            get: fn ($v) => $v !== null ? (float) $v : null,
            set: fn ($v) => $this->sanitizeNota($v),
        );
    }

    protected function notaProvaTrimestral(): Attribute
    {
        return Attribute::make(
            get: fn ($v) => $v !== null ? (float) $v : null,
            set: fn ($v) => $this->sanitizeNota($v),
        );
    }

    protected function mediaTrimestral(): Attribute
    {
        return Attribute::make(
            get: fn ($v) => $v !== null ? (float) $v : null,
            set: fn ($v) => $this->sanitizeMedia($v),
        );
    }

    protected function mediaFinal(): Attribute
    {
        return Attribute::make(
            get: fn ($v) => $v !== null ? (float) $v : null,
            set: fn ($v) => $this->sanitizeMedia($v),
        );
    }

    private function sanitizeNota(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return round((float) $value, 1);
    }

    private function sanitizeMedia(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return round((float) $value, 1);
    }

    protected function faltas(): Attribute
    {
        return Attribute::make(
            get: fn ($v) => max(0, (int) ($v ?? 0)),
            set: fn ($v) => max(0, (int) ($v ?? 0)),
        );
    }
    public function decisoesConselho(): HasMany
    {
        return $this->hasMany(ConselhoNotaDecisao::class);
    }


}
