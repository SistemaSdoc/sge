<?php

namespace App\Http\Resources\Tenant\Pap\Grupo;

use App\Enums\TemaPapStatus;
use App\Models\Tenant\BancaJuriPap;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GrupoPapDetalhePageResource extends JsonResource
{
    public static $wrap = null;

    /**
     * Prepara todos os dados da página de detalhe do grupo PAP.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource['user'];

        /** @var GrupoPap $grupoPap */
        $grupoPap = $this->resource['grupoPap'];

        /** @var Instituicao|null $instituicaoTutora */
        $instituicaoTutora = $this->resource['instituicaoTutora'];

        $bancaPaginada = $this->resource['detalhes']['banca'];
        $elementosPaginados = $this->resource['detalhes']['elementos'];
        $isReadOnlyCourseSecretary = $user->hasRole('Secretario do Curso');
        $canViewBanca = $this->resource['canViewBanca']
            ?? $user->can('viewInGroup', [BancaJuriPap::class, $grupoPap]);

        $can = fn (string $ability): bool => ! $isReadOnlyCourseSecretary && $user->can($ability, $grupoPap);

        return [
            'instituicao' => $this->resource['instituicao']->only('id', 'nome'),
            'cursoTutelado' => $this->resource['cursoTutelado']->only('id'),
            'cursoClasse' => $this->resource['cursoClasse']->only('id'),
            'cursoClasseTurno' => $this->resource['cursoClasseTurno']->only('id'),
            'turma' => $this->resource['turma']->only('id', 'nome'),
            'anoLectivoId' => $this->resource['turma']->ano_lectivo_id,
            'anosLectivos' => $this->resource['anosLectivos'],
            'grupoPap' => (new GrupoPapDetalheResource($grupoPap))->resolve($request),
            'currentUserId' => (string) $user->getKey(),
            'historico' => $this->resource['historico'],
            'trabalho' => $this->resource['trabalho'],
            'banca' => $canViewBanca
                ? BancaJuriPapResource::collection($bancaPaginada)->response($request)->getData(true)
                : [],
            'elementos' => ElementoGrupoPapResource::collection($elementosPaginados)
                ->response($request)
                ->getData(true),
            'cartoesResumo' => $this->prepararCartoesResumo(
                $grupoPap,
                $this->resource['trabalho'],
                $this->resource['detalhes']['elementos']->total(),
            ),
            'can' => [
                'update' => $can('update'),
                'definirData' => $can('definirData'),
                'definirDataQuandoTemaAprovado' => ! $isReadOnlyCourseSecretary
                    && $user->can('grupopap.definirData')
                    && $instituicaoTutora?->id === $user->instituicao_id,
                'delete' => $can('delete'),
                'corrigirTema' => $can('corrigirTema'),
                'aprovar' => $can('aprovar'),
                'reprovar' => $can('reprovar'),
                'solicitarMelhoria' => $can('solicitarMelhoria'),
                'solicitarMelhoriaComoTutor' => $can('solicitarMelhoriaComoTutor'),
                'definirTema' => $can('definirTema'),
                'aprovarComoTutor' => $can('aprovarComoTutor'),
                'submeter' => $can('submeterTrabalho'),
                'aprovarTrabalhoComoTutor' => $can('aprovarTrabalhoComoTutor'),
                'solicitarCorrecaoComoTutor' => $can('solicitarCorrecaoTrabalhoComoTutor'),
                'aprovarComoCoordenacao' => $can('aprovarTrabalhoComoCoordenacao'),
                'solicitarCorrecaoComoCoordenacao' => $can('solicitarCorrecaoTrabalhoComoCoordenacao'),
                'coordenacaoTutora' => ! $isReadOnlyCourseSecretary
                    && $user->can('grupopap.aprovar')
                    && $instituicaoTutora?->id === $user->instituicao_id,
                'downloadVersao' => $can('downloadVersaoTrabalho'),
                'elementos' => [
                    'create' => ! $isReadOnlyCourseSecretary && $user->can('elementogrupopap.create'),
                    'atualizarNota' => $this->resource['canUpdateElementNotes'],
                    'delete' => ! $isReadOnlyCourseSecretary && $user->can('elementogrupopap.delete'),
                ],
                'verBanca' => $canViewBanca,
                'banca' => [
                    'create' => ! $isReadOnlyCourseSecretary
                        && $user->can('create', [BancaJuriPap::class, $grupoPap])
                        && $instituicaoTutora?->id === $user->instituicao_id,
                    'createQuandoDataDefinida' => ! $isReadOnlyCourseSecretary
                        && $user->can('bancajuripap.create')
                        && $instituicaoTutora?->id === $user->instituicao_id,
                    'update' => ! $isReadOnlyCourseSecretary
                        && $user->can('bancajuripap.update')
                        && $instituicaoTutora?->id === $user->instituicao_id,
                    'delete' => ! $isReadOnlyCourseSecretary
                        && $user->can('bancajuripap.delete')
                        && $instituicaoTutora?->id === $user->instituicao_id,
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>|null  $trabalho
     * @return list<array{chave: string, titulo: string, descricao: string}>
     */
    private function prepararCartoesResumo(
        GrupoPap $grupoPap,
        ?array $trabalho,
        int $totalElementos,
    ): array {
        $estadoTema = $grupoPap->status_aprovacao;
        $descricaoTema = $estadoTema?->label() ?? TemaPapStatus::UNKNOWN_LABEL;

        $versoesTrabalho = collect($trabalho['versoes'] ?? []);
        $totalVersoes = $versoesTrabalho->count();
        $descricaoTrabalho = match ($totalVersoes) {
            0 => 'Ainda não submetido',
            1 => '1 ficheiro entregue',
            default => $totalVersoes.' ficheiros entregues',
        };
        $dataDefesa = $grupoPap->data_defesa;
        $descricaoDefesa = $dataDefesa
            ? $dataDefesa->format('d/m/Y \\à\\s H:i').' · '.($grupoPap->local_defesa ?: 'Por definir')
            : 'Por definir';

        return [
            [
                'chave' => 'tema',
                'titulo' => 'Tema',
                'descricao' => $descricaoTema,
            ],
            [
                'chave' => 'trabalho',
                'titulo' => 'Trabalho teórico',
                'descricao' => $descricaoTrabalho,
            ],
            [
                'chave' => 'integrantes',
                'titulo' => 'Integrantes',
                'descricao' => $totalElementos.' '.($totalElementos === 1 ? 'aluno' : 'alunos'),
            ],
            [
                'chave' => 'banca',
                'titulo' => 'Defesa',
                'descricao' => $descricaoDefesa,
            ],
        ];
    }
}
