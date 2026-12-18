<?php

namespace App\Models\Tenant;

use App\Enums\TemaPapStatus;
use App\Traits\HasSearch;
use App\Traits\HasUuid;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'professor_tutor_id',
    'professor_tutor_externo_id',
    'professor_tutor_externo_tenant_id',
    'turma_id',
    'nome_grupo',
    'tema_grupo',
    'status_aprovacao',
    'aprovado_por_id',
    'aprovado_por_externo_id',
    'aprovado_por_externo_tenant_id',
    'aprovado_por_nome',
    'data_aprovacao',
    'comentario_aprovacao',
    'estudo_caso',
    'objectivo_geral',
    'objectivos_especificos',
    'problema',
    'trabalho_grupo',
    'status',
    'nota_final',
    'data_defesa',
    'local_defesa',
    'encerrado_em',
])]

class GrupoPap extends Model
{
    use HasSearch, HasUuid;

    protected array $searchable = [
        'nome_grupo',
        'tema_grupo',
        'professor.user.nome',
    ];

    protected $table = 'grupo_pap';

    protected $primaryKey = 'id';

    const APROVACAO_RASCUNHO = TemaPapStatus::RASCUNHO->value;

    const APROVACAO_SUBMETIDO = TemaPapStatus::SUBMETIDO->value;

    const APROVACAO_PENDENTE = TemaPapStatus::PENDENTE->value;

    const APROVACAO_APROVADO = TemaPapStatus::APROVADO->value;

    const APROVACAO_REPROVADO = TemaPapStatus::REPROVADO->value;

    const APROVACAO_MELHORIA = TemaPapStatus::MELHORIA_SOLICITADA->value;

    const APROVACAO_MELHORIA_TUTOR = TemaPapStatus::MELHORIA_SOLICITADA_TUTOR->value;

    const APROVACAO_MELHORIA_COORDENACAO = TemaPapStatus::MELHORIA_SOLICITADA_COORDENACAO->value;

    const APROVACAO_ARQUIVADO = TemaPapStatus::ARQUIVADO->value;

    protected function casts(): array
    {
        return [
            'status_aprovacao' => TemaPapStatus::class,
            'data_defesa' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'encerrado_em' => 'datetime',
        ];
    }

    public function tutelaEncerrada(): bool
    {
        return $this->encerrado_em !== null || $this->status_aprovacao === TemaPapStatus::ARQUIVADO;
    }

    public function assertTutelaActiva(): void
    {
        if ($this->tutelaEncerrada()) {
            throw new AuthorizationException('Este grupo PAP pertence a uma tutela encerrada.');
        }
    }

    public function professor()
    {
        return $this->belongsTo(Professor::class, 'professor_tutor_id');
    }

    public function trabalhoPap()
    {
        return $this->hasOne(TrabalhoPap::class, 'grupo_pap_id');
    }

    public function jurados()
    {
        return $this->hasMany(BancaJuriPap::class);
    }

    public function turma()
    {
        return $this->belongsTo(Turma::class, 'turma_id');
    }

    public function elementos()
    {
        return $this->hasMany(ElementoGrupoPap::class, 'grupo_pap_id');
    }

    public function alunos()
    {
        return $this->belongsToMany(Aluno::class, 'elementos_grupo_pap', 'grupo_pap_id', 'aluno_id');
    }

    public function instituicao()
    {
        return $this->turma
            ?->cursoClasseTurno
            ?->cursoClasse
            ?->cursoTutelado
            ?->instituicaoCurso
            ?->instituicao;
    }

    // para pegar a instituicao tutora do curso tutelado  (tutela externa)
    public function instituicaoTutora(): ?Instituicao
    {
        return $this->turma
            ?->cursoClasseTurno
            ?->cursoClasse
            ?->cursoTutelado
            ?->instituicaoTutora;
    }

    public function historicoAprovacao()
    {
        return $this->hasMany(
            HistoricoAprovacaoPap::class,
            'grupo_pap_id'
        )->latest();
    }

    public function revisoesTema(): HasMany
    {
        return $this->hasMany(TemaPapRevisao::class, 'grupo_pap_id');
    }

    public function aprovadoPor()
    {
        return $this->belongsTo(User::class, 'aprovado_por_id');
    }

    // Scopes
    public function scopePendentes($query)
    {
        return $query->where('status_aprovacao', self::APROVACAO_PENDENTE);
    }

    public function scopeAprovados($query)
    {
        return $query->where('status_aprovacao', self::APROVACAO_APROVADO);
    }

    public function scopeReprovados($query)
    {
        return $query->where('status_aprovacao', self::APROVACAO_REPROVADO);
    }

    public function scopeMelhoriaSolicitada($query)
    {
        return $query->whereIn('status_aprovacao', [
            self::APROVACAO_MELHORIA_TUTOR,
            self::APROVACAO_MELHORIA_COORDENACAO,
        ]);
    }

    /*public function podeSerAprovado(): bool
    {
        // Pode aprovar se ainda não foi finalizado (aprovado ou reprovado)
        return in_array($this->status_aprovacao, [
            TemaPapStatus::PENDENTE,
            TemaPapStatus::MELHORIA_SOLICITADA,
        ], true);
    }*/

    public function podeSerReenviado(): bool
    {
        return in_array($this->status_aprovacao, [
            TemaPapStatus::REPROVADO,
            TemaPapStatus::MELHORIA_SOLICITADA,
            TemaPapStatus::MELHORIA_SOLICITADA_TUTOR,
            TemaPapStatus::MELHORIA_SOLICITADA_COORDENACAO,
        ], true);
    }

    public function podeSerEditado(): bool
    {
        return in_array($this->status_aprovacao, [
            TemaPapStatus::REPROVADO,
            TemaPapStatus::MELHORIA_SOLICITADA,
            TemaPapStatus::MELHORIA_SOLICITADA_TUTOR,
            TemaPapStatus::MELHORIA_SOLICITADA_COORDENACAO,
        ], true);
    }

    public function podeDefinirTema(): bool
    {
        return in_array($this->status_aprovacao, [
            TemaPapStatus::RASCUNHO,
            TemaPapStatus::MELHORIA_SOLICITADA,
            TemaPapStatus::MELHORIA_SOLICITADA_TUTOR,
            TemaPapStatus::MELHORIA_SOLICITADA_COORDENACAO,
        ], true);
    }

    public function podeSermitidoAoTutor(): bool
    {
        return ! $this->tutelaEncerrada()
            && $this->status_aprovacao === TemaPapStatus::RASCUNHO
            && ! is_null($this->tema_grupo);
    }

    public function podeSerAprovadoPeloTutor(): bool
    {
        return ! $this->tutelaEncerrada() && $this->status_aprovacao === TemaPapStatus::SUBMETIDO;
    }

    public function podeSerAprovado(): bool  // pela coordenação
    {
        return ! $this->tutelaEncerrada() && $this->status_aprovacao === TemaPapStatus::PENDENTE;
    }
}
