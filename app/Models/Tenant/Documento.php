<?php

namespace App\Models\Tenant;

use App\Models\Central\TipoDocumento;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Documento extends Model
{
    use HasUuid;

    protected $fillable = [
        'item_pagavel_id',
        'instituicao_id',
        'subtipo',
        'template_path',
        'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public function itemPagavel(): BelongsTo
    {
        return $this->belongsTo(ItemPagavel::class);
    }

    public function instituicao(): BelongsTo
    {
        return $this->belongsTo(Instituicao::class);
    }

    public function tipoDocumento(): BelongsTo
    {
        return $this->belongsTo(TipoDocumento::class, 'subtipo', 'codigo');
    }
}
