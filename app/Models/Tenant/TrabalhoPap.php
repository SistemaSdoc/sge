<?php

namespace App\Models\Tenant;

use App\Enums\TrabalhoPapStatus;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'grupo_pap_id',
    'status',
    'aprovado_por_id',
    'aprovado_por_externo_id',
    'aprovado_por_externo_tenant_id',
    'aprovado_por_nome',
    'data_aprovacao',
])]
class TrabalhoPap extends Model
{
    use HasUuid;

    protected $table = 'trabalho_pap';

    const STATUS_PENDENTE_ENTREGA = TrabalhoPapStatus::PENDENTE_ENTREGA->value;

    const STATUS_EM_ANALISE_TUTOR = TrabalhoPapStatus::EM_ANALISE_TUTOR->value;

    const STATUS_CORRECAO_TUTOR = TrabalhoPapStatus::CORRECAO_TUTOR->value;

    const STATUS_EM_ANALISE_COORDENACAO = TrabalhoPapStatus::EM_ANALISE_COORDENACAO->value;

    const STATUS_CORRECAO_COORDENACAO = TrabalhoPapStatus::CORRECAO_COORDENACAO->value;

    const STATUS_APROVADO = TrabalhoPapStatus::APROVADO->value;

    const STATUS_REPROVADO = TrabalhoPapStatus::REPROVADO->value;

    protected function casts(): array
    {
        return [
            'status' => TrabalhoPapStatus::class,
            'data_aprovacao' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    // ── Relações ────────────────────────────────────────────

    public function grupoPap()
    {
        return $this->belongsTo(GrupoPap::class, 'grupo_pap_id');
    }

    public function versoes()
    {
        return $this->hasMany(TrabalhoPapVersao::class, 'trabalho_pap_id')
            ->orderBy('numero_versao');
    }

    public function versaoAtual()
    {
        return $this->hasOne(TrabalhoPapVersao::class, 'trabalho_pap_id')
            ->latestOfMany('numero_versao');
    }

    public function feedbacks()
    {
        return $this->hasMany(TrabalhoPapFeedback::class, 'trabalho_pap_id')
            ->latest();
    }

    public function aprovadoPor()
    {
        return $this->belongsTo(User::class, 'aprovado_por_id')->withTrashed();
    }

    // ── Scopes ──────────────────────────────────────────────

    public function scopePendenteEntrega($query)
    {
        return $query->where('status', self::STATUS_PENDENTE_ENTREGA);
    }

    public function scopeEmAnaliseTutor($query)
    {
        return $query->where('status', self::STATUS_EM_ANALISE_TUTOR);
    }

    public function scopeEmAnaliseCoordenacao($query)
    {
        return $query->where('status', self::STATUS_EM_ANALISE_COORDENACAO);
    }

    public function scopeAprovados($query)
    {
        return $query->where('status', self::STATUS_APROVADO);
    }

    // ── Regras de negócio ───────────────────────────────────

    public function podeSerSubmetido(): bool
    {
        // Aluno pode submeter quando está à espera de entrega
        // ou quando foi pedida correção (tutor ou coordenação)
        return in_array($this->status, [
            TrabalhoPapStatus::PENDENTE_ENTREGA,
            TrabalhoPapStatus::CORRECAO_TUTOR,
            TrabalhoPapStatus::CORRECAO_COORDENACAO,
        ], true);
    }

    public function podeSerAnalisadoPeloTutor(): bool
    {
        return $this->status === TrabalhoPapStatus::EM_ANALISE_TUTOR;
    }

    public function podeSerAnalisadoPelaCoordenacao(): bool
    {
        return $this->status === TrabalhoPapStatus::EM_ANALISE_COORDENACAO;
    }

    public function estaAprovado(): bool
    {
        return $this->status === TrabalhoPapStatus::APROVADO;
    }

    /**
     * Determina o próximo status após uma submissão.
     * Quando o aluno submete, o destino é sempre o tutor —
     * independentemente de a correção ter vindo do tutor
     * ou da coordenação.
     */
    public function proximoStatusAposSubmissao(): string
    {
        return self::STATUS_EM_ANALISE_TUTOR;
    }
}
