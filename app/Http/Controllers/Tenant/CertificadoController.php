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
