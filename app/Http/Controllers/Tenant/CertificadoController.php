<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Central\AnoLectivo;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\Turma;
use App\Services\Tenant\CertificadoService;
use Inertia\Inertia;

class CertificadoController extends Controller
{
    // =========================================================================
    //  MÉTODO CENTRAL — toda a lógica de cálculo num único lugar
    // =========================================================================
    private function calcularDadosCertificado(Aluno $aluno, Turma $turma): array
    {
        $nomesPapEcs = ['prova de aptidão profissional', 'estágio curricular supervisionado'];

        $turmasDoAluno = TurmaAluno::where('aluno_id', $aluno->id)
            ->pluck('turma_id');

        $tdps = TurmaDisciplinaProfessor::with('classeTurnoDisciplina.disciplina')
            ->whereIn('turma_id', $turmasDoAluno)
            ->get();

        $porDisciplina = [];

        foreach ($tdps as $tdp) {
            $disciplina = $tdp->classeTurnoDisciplina?->disciplina;

            if (! $disciplina) {
                continue;
            }

            $turmaAluno = TurmaAluno::where('turma_id', $tdp->turma_id)
                ->where('aluno_id', $aluno->id)
                ->first();

            if (! $turmaAluno) {
                continue;
            }

            $nota = $turmaAluno->notas()
                ->where('turma_disciplina_professor_id', $tdp->id)
                ->whereNotNull('media_final')
                ->first();

            if (! $nota) {
                continue;
            }

            $mediaFinal = (float) $nota->media_final;

            // Verificar se existe nota de recurso (período 4)
            $notaRecurso = $turmaAluno->notas()
                ->where('turma_disciplina_professor_id', $tdp->id)
                ->where('periodo', 4)
                ->whereNotNull('media_trimestral')
                ->first();

            // Usar a maior entre média final e nota do recurso
            if ($notaRecurso && (float) $notaRecurso->media_trimestral > $mediaFinal) {
                $mediaFinal = (float) $notaRecurso->media_trimestral;
            }

            $mediaArredondada = round($mediaFinal * 2) / 2;
            $id = $disciplina->id;

            if (! isset($porDisciplina[$id])) {
                $porDisciplina[$id] = [
                    'disciplina' => $disciplina->nome,
                    'componente' => $disciplina->componente ?? 'tecnica',
                    'medias' => [],
                ];
            }

            $porDisciplina[$id]['medias'][] = $mediaArredondada;
        }

        $notas = [];
        $somaMedias = 0;
        $totalDisciplinas = 0;
        $notaEcs = null; // ← inicializar aqui

        foreach ($porDisciplina as $item) {
            $mediaFinal = round(
                (array_sum($item['medias']) / count($item['medias'])) * 2
            ) / 2;

            $componente = $item['componente'];
            $nomeDisc = strtolower($item['disciplina']);

            // Capturar ECS para linha fixa
            if (str_contains($nomeDisc, 'estágio')) {
                $notaEcs = $mediaFinal;
            }

            // ← PAP e ECS NÃO entram na tabela de disciplinas
            if (! in_array($nomeDisc, $nomesPapEcs)) {
                $notas[$componente][] = [
                    'disciplina' => $item['disciplina'],
                    'media_final' => $mediaFinal,
                    'extenso' => $this->numeroParaExtenso($mediaFinal),
                ];

                $somaMedias += $mediaFinal;
                $totalDisciplinas++;
            }
        }

        $mediaPC = $totalDisciplinas > 0
            ? round(($somaMedias / $totalDisciplinas) * 2) / 2
            : null;

        // Nota PAP via ElementoGrupoPap (mantém igual)
        $elementoPap = ElementoGrupoPap::whereHas(
            'grupoPap',
            fn ($q) => $q->whereIn('turma_id', $turmasDoAluno)
        )->where('aluno_id', $aluno->id)->first();

        $notaPap = $elementoPap?->nota_individual
            ?? $elementoPap?->grupoPap?->nota_final
            ?? null;

        if ($notaPap !== null) {
            $notaPap = round((float) $notaPap * 2) / 2;
        }

        $classificacaoFinal = null;
        if ($mediaPC !== null && $notaPap !== null && $notaEcs !== null) {
            $classificacaoFinal = round(
                ((4 * $mediaPC) + $notaPap + $notaEcs) / 6 * 2
            ) / 2;
        }

        return [
            'notas' => $notas,
            'media_pc' => $mediaPC,
            'media_pc_extenso' => $this->numeroParaExtenso($mediaPC),
            'nota_pap' => $notaPap,
            'nota_pap_extenso' => $this->numeroParaExtenso($notaPap),
            'nota_ecs' => $notaEcs,
            'nota_ecs_extenso' => $this->numeroParaExtenso($notaEcs),
            'classificacao_final' => $classificacaoFinal,
            'classificacao_final_extenso' => $this->numeroParaExtenso($classificacaoFinal),
        ];
    }

    // =========================================================================
    //  SHOW — página de verificação via QR Code
    // =========================================================================
    public function show(Aluno $aluno, CertificadoService $certificadoService)
    {
        $anosLectivosActivosIds = AnoLectivo::query()->ativo()->pluck('id');

        // ✅ CORRIGIDO: Acesso via turmas (relação atual)
        $turmaAluno = $aluno->turmas()
            ->with([
                'anoLectivo',
                'cursoClasseTurno.cursoClasse.classe',
                'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso',
                'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.instituicao',
            ])
            ->where('turmas.ano_lectivo_id', AnoLectivo::activo()?->getKey())
            ->first();

        if (! $turmaAluno) {
            return response(['erro' => 'Aluno não possui turma no ano lectivo atual'], 404);
        }

        if (! $aluno->inscricao || ! $aluno->inscricao->candidato) {
            return response(['erro' => 'Aluno não possui inscrição ou candidato associado'], 404);
        }

        $candidato = $aluno->inscricao->candidato;

        // ✅ CORRIGIDO: Acesso via cursoClasseTurno
        $instituicaoCurso = $turmaAluno->cursoClasseTurno?->cursoClasse?->cursoTutelado?->instituicaoCurso;

        // ── Usa o mesmo cálculo do gerar() ───────────────────────────────
        $calc = $certificadoService->calcular($aluno, $turmaAluno);

        return Inertia::render('tenant/certificado/show', [
            'certificado' => [
                'id' => $aluno->id,
                'nome' => $candidato->nome,           //  CORRIGIDO: nome_completo → nome
                'matricula' => $aluno->matricula,
                'bi' => $aluno->user->bi,
                'instituicao' => $instituicaoCurso?->instituicao?->nome,
                'curso' => $instituicaoCurso?->curso?->nome,  // ✅ CORRIGIDO: name → nome
                'classe' => $turmaAluno->cursoClasseTurno?->cursoClasse?->classe?->nome,  //  CORRIGIDO
                'ano_lectivo' => date('Y').'/'.(date('Y') + 1),  // ✅ CORRIGIDO: removido ano_letivo
                'ano_defesa' => date('Y'),
                'resultado_final' => $this->determinarResultadoFinal($calc['classificacao_final']),
                'media_pc' => $calc['media_pc'],
                'nota_pap' => $calc['nota_pap'],
                'nota_ecs' => $calc['nota_ecs'],
                'classificacao_final' => $calc['classificacao_final'],
                'notas' => $calc['notas'],
            ],
        ]);
    }

    private function determinarResultadoFinal(?float $media): string
    {
        if ($media === null) {
            return 'PENDENTE';
        }

        return $media >= 10 ? 'APTO' : 'NÃO_APTO';
    }

    // =========================================================================
    //  GERAR — PDF via Browsershot
    // =========================================================================
    public function gerar(
        Instituicao $instituicao,           // 1º - {instituicao}
        CursoTutelado $cursoTutelado,       // 2º - {cursoTutelado}
        CursoClasse $cursoClasse,           // 3º - {cursoClasse}
        CursoClasseTurno $cursoClasseTurno, // 4º - {cursoClasseTurno}
        Turma $turma,                       // 5º - {turma}
        Aluno $aluno,
        CertificadoService $certificadoService,
    ) {
        $pdf = $certificadoService->gerarPdf(
            $aluno,
            $turma,
            $instituicao->only(['nome', 'sigla', 'cidade', 'provincia']),
        );

        return response($pdf)
            ->header('Content-Type', 'application/pdf')
            ->header(
                'Content-Disposition',
                'attachment; filename="certificado_'.$aluno->getKey().'.pdf"'
            );
    }

    public function gerarTutora(
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        Turma $turma,
        Aluno $aluno,
        CertificadoService $certificadoService,
    ) {
        $pdf = $certificadoService->gerarPdf(
            $aluno,
            $turma,
            $instituicao->only(['nome', 'sigla', 'cidade', 'provincia']),
        );

        return response($pdf)
            ->header('Content-Type', 'application/pdf')
            ->header(
                'Content-Disposition',
                'attachment; filename="certificado_'.$aluno->getKey().'.pdf"'
            );
    }
}
