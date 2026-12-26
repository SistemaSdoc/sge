<?php

namespace App\Models\Tenant;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class ConselhoNotaDecisao extends Model
{
    use HasUuid;

    protected $table = 'conselho_nota_decisoes';

    protected $guarded = ['*'];

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'periodo' => 'integer',
            'valor_anterior' => 'array',
            'valor_aprovado' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException(
                'As decisões do Conselho são imutáveis.'
            );
        });

        static::deleting(function () {
            throw new LogicException(
                'As decisões do Conselho não podem ser eliminadas.'
            );
        });
    }

    public function nota(): BelongsTo
    {
        return $this->belongsTo(Nota::class);
    }

    public function turmaAluno(): BelongsTo
    {
        return $this->belongsTo(TurmaAluno::class);
    }

    public function turmaDisciplinaProfessor(): BelongsTo
    {
        return $this->belongsTo(TurmaDisciplinaProfessor::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function decisaoOrigem(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'decisao_origem_id'
        );
    }

    public function reversoes(): HasMany
    {
        return $this->hasMany(
            self::class,
            'decisao_origem_id'
        );
    }
}
