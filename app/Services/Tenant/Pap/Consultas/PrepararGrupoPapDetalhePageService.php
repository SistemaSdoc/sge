<?php

namespace App\Services\Tenant\Pap\Consultas;

use App\Http\Resources\Tenant\Pap\Grupo\GrupoPapDetalhePageResource;
use App\Models\Central\AnoLectivo;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/** Prepara os dados comuns às secções do detalhe de um grupo PAP. */
class PrepararGrupoPapDetalhePageService
{
    /**
     * Recebe o serviço que prepara os dados específicos do detalhe PAP.
     */
    public function __construct(
        private readonly PrepararDetalheGrupoPapService $prepararDetalheGrupoPapService,
    ) {}

    /**
     * Prepara os dados e o contexto de navegação do grupo PAP.
     *
     * @return array<string, mixed>
     */
    public function preparar(GrupoPap $grupoPap, Request $request): array
    {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        abort_unless($user instanceof User, 403);

        Gate::forUser($user)->authorize('view', $grupoPap);

        $this->prepararDetalheGrupoPapService->prepararDetalhe($grupoPap);
        $grupoPap->loadMissing([
            'turma.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.instituicao',
            'turma.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso',
        ]);

        $turma = $grupoPap->turma;
        $cursoClasseTurno = $turma?->cursoClasseTurno;
        $cursoClasse = $cursoClasseTurno?->cursoClasse;
        $cursoTutelado = $cursoClasse?->cursoTutelado;
        $instituicaoCurso = $cursoTutelado?->instituicaoCurso;
        $instituicao = $instituicaoCurso?->instituicao;

        abort_if(
            ! $turma || ! $cursoClasseTurno || ! $cursoClasse || ! $cursoTutelado || ! $instituicao,
            404,
        );

        $instituicaoTutora = $grupoPap->instituicaoTutora();
        $nomeCurso = $instituicaoCurso->curso?->nome;
        $detalhes = $this->prepararDetalheGrupoPapService->detalhesPaginados($grupoPap);
        $historico = $this->prepararDetalheGrupoPapService->historico(
            $grupoPap,
            $instituicaoTutora?->id,
            $nomeCurso,
            $instituicaoTutora?->sigla,
        );
        $trabalho = $this->prepararDetalheGrupoPapService->detalhesTrabalho(
            $grupoPap,
            $instituicaoTutora,
            $nomeCurso,
            $instituicaoTutora?->sigla,
        );
        $canUpdateElementNotes = ! $user->hasRole('Secretario do Curso')
            && $user->can('elementogrupopap.atualizarNota')
            && $instituicaoTutora?->id === $user->instituicao_id
            && $grupoPap->data_defesa !== null
            && ! $grupoPap->data_defesa->isFuture()
            && $grupoPap->jurados()->exists();

        $dadosPagina = [
            'instituicao' => $instituicao,
            'cursoTutelado' => $cursoTutelado,
            'cursoClasse' => $cursoClasse,
            'cursoClasseTurno' => $cursoClasseTurno,
            'turma' => $turma,
            'anosLectivos' => AnoLectivo::all(),
            'grupoPap' => $grupoPap,
            'user' => $user,
            'instituicaoTutora' => $instituicaoTutora,
            'historico' => $historico,
            'trabalho' => $trabalho,
            'detalhes' => $detalhes,
            'canUpdateElementNotes' => $canUpdateElementNotes,
        ];

        $props = (new GrupoPapDetalhePageResource($dadosPagina))->resolve($request);
        $props['grupo'] = [
            'id' => $grupoPap->id,
            'nome' => $grupoPap->nome_grupo,
            'curso' => [
                'nome' => $nomeCurso ?? '',
                'sigla' => $instituicaoCurso->curso?->sigla ?? '',
            ],
            'turma' => ['nome' => $turma->nome],
            'tema_status' => $grupoPap->status_aprovacao?->value,
            'total_alunos' => $grupoPap->elementos()->count(),
            'can' => [
                'verBanca' => $props['can']['verBanca'],
                'verListaGrupos' => $user->can('viewAny', GrupoPap::class),
            ],
        ];
        $props['params'] = [
            'instituicao' => $instituicao->id,
            'cursoTutelado' => $cursoTutelado->id,
            'cursoClasse' => $cursoClasse->id,
            'cursoClasseTurno' => $cursoClasseTurno->id,
            'turma' => $turma->id,
            'grupoPap' => $grupoPap->id,
        ];

        return $props;
    }
}
