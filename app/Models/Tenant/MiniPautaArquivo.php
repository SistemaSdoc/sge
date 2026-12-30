<?php

namespace App\Models\Tenant;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MiniPautaArquivo extends Model
{
    use HasUuid;

    protected $table = 'mini_pauta_arquivos';

    protected $fillable = [
        'turma_disciplina_professor_id',
        'professor_id',
        'user_id',
        'periodo',
        'nome_original',
        'caminho',
        'extensao',
        'tamanho_bytes',
        'hash_sha256',
    ];

    public function turmaDisciplinaProfessor(): BelongsTo
    {
        return $this->belongsTo(
            TurmaDisciplinaProfessor::class,
            'turma_disciplina_professor_id'
        );
    }

    public function professor(): BelongsTo
    {
        return $this->belongsTo(Professor::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
