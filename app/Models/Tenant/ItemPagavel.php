<?php

namespace App\Models\Tenant;

use App\Enums\TipoDocumentoCodigo;
use App\Traits\HasSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItemPagavel extends Model
{
    use HasSearch, HasUuids, SoftDeletes;

    protected array $searchable = ['nome', 'descricao', 'tipo', 'frequencia', 'cursoClasse.classe.nome'];

    protected $table = 'itens_pagaveis';

    protected $fillable = [
        'instituicao_id',
        'curso_classe_id',
        'nome',
        'descricao',
        'valor',
        'tipo',
        'frequencia',
        'multa_dias_tolerancia',
        'multa_valor',
        'ativo',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
        'multa_valor' => 'decimal:2',
        'multa_dias_tolerancia' => 'integer',
        'ativo' => 'boolean',
    ];

    public function instituicao(): BelongsTo
    {
        return $this->belongsTo(Instituicao::class);
    }

    public function documento()
    {
        return $this->hasOne(Documento::class);
    }

    public function consultaSolicitacaoDocumentoPendente(string $alunoId, string $instituicaoId): Builder
    {
        $tipoDocumento = $this->tipo === 'documento'
            ? $this->documento?->subtipo
            : null;

        $tiposDocumento = $tipoDocumento === TipoDocumentoCodigo::DECLARACAO_SEM_NOTAS->value
            ? [TipoDocumentoCodigo::DECLARACAO_SEM_NOTAS->value]
            : [$tipoDocumento ?? '__sem_tipo_documento__'];

        return SolicitacaoDocumento::query()
            ->where('aluno_id', $alunoId)
            ->where('instituicao_origem_id', $instituicaoId)
            ->whereIn('tipo_documento', $tiposDocumento)
            ->whereNotIn('status', [
                SolicitacaoDocumento::STATUS_REJEITADO,
                SolicitacaoDocumento::STATUS_ENTREGUE,
            ])
            ->where(function (Builder $query): void {
                $query->whereNull('estado_pagamento')
                    ->orWhere('estado_pagamento', '!=', 'pago');
            });
    }

    public function cursoClasse(): BelongsTo
    {
        return $this->belongsTo(CursoClasse::class, 'curso_classe_id');
    }

    public function scopeAtivos(Builder $query): Builder
    {
        return $query->where('ativo', true);
    }

    public function scopeUniversais(Builder $query): Builder
    {
        return $query->whereNull('curso_classe_id');
    }
}
