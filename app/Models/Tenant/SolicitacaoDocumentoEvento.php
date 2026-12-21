<?php

namespace App\Models\Tenant;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolicitacaoDocumentoEvento extends Model
{
    use HasUuid;

    protected $table = 'solicitacoes_documentos_eventos';

    protected $fillable = [
        'fluxo',
        'estado',
        'ocorrido_em',
        'utilizador_id',
        'motivo',
    ];

    protected function casts(): array
    {
        return [
            'ocorrido_em' => 'datetime',
        ];
    }

    public function solicitacaoDocumento(): BelongsTo
    {
        return $this->belongsTo(SolicitacaoDocumento::class);
    }

    public function utilizador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'utilizador_id');
    }
}
