<?php

namespace App\Http\Controllers\Tenant;

use App\Helpers\BrowsershotHelper;
use App\Http\Controllers\Controller;
use App\Models\Central\AnoLectivo;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\Turma;
use App\Services\Tenant\CertificadoService;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Inertia\Inertia;
use Spatie\Browsershot\Browsershot;

class CertificadoController extends Controller
{

    public function __construct(
        private readonly CertificadoService $certificadoService,
    ) {}

    // =========================================================================
    //  SHOW — página de verificação via QR Code
    // =========================================================================
    public function show(Aluno $aluno)
    {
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
        $calc = $this->certificadoService->calcular($aluno, $turmaAluno);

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
        Aluno $aluno
    ) {
        // ADICIONAR ESTA LINHA AQUI (início do método)
        $instituicaoCurso = $cursoTutelado->instituicaoCurso;
        $candidato = $aluno->inscricao->candidato;

        // ── Usa o mesmo cálculo do show() ────────────────────────────────
        $calc = $this->certificadoService->calcular($aluno, $turma);

        // QR Code
        // $url = 'http://192.168.1.211:8000/certificados/' . $aluno->id . '/verificar';

        $url = url('/certificados/'.$aluno->id.'/verificar');

        $result = (new Builder(
            writer: new PngWriter,
            data: $url,
            size: 120,
            margin: 10,
        ))->build();

        $qrcode = base64_encode($result->getString());

        $qrcode = base64_encode($result->getString());

        $dados = array_merge($calc, [
            'instituicao' => $instituicao,
            'curso' => $instituicaoCurso->curso,
            'turma' => $turma,
            'candidato' => $candidato,
            'aluno' => $aluno,
            'ano_letivo' => date('Y').'/'.(date('Y') + 1),
            'qrcode' => $qrcode,
        ]);

        $html = view('certificados.certificado', $dados)->render();

        $pdf = Browsershot::html($html)
            ->setChromePath(BrowsershotHelper::getChromePath())
            ->setNodeBinary(BrowsershotHelper::getNodeBinary())
            ->setNpmBinary(BrowsershotHelper::getNpmBinary())
            ->addChromiumArguments([
                '--no-sandbox',
                '--disable-setuid-sandbox',
                '--disable-dev-shm-usage',
                '--disable-gpu',
                '--headless=new',
                '--no-zygote',
                '--single-process',
            ])
            ->timeout(60000)
            ->format('A4')
            ->portrait()
            ->noSandbox()
            ->waitUntilNetworkIdle()
            ->margins(0, 0, 0, 0)
            ->pdf();

        return response($pdf)
            ->header('Content-Type', 'application/pdf')
            ->header(
                'Content-Disposition',
                'attachment; filename="certificado_'.$candidato->nome.'.pdf"'
            );
    }

    public function gerarTutora(
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        Turma $turma,
        Aluno $aluno
    ) {
        $cursoTutelado->load('instituicaoCurso.curso');
        $instituicaoCurso = $cursoTutelado->instituicaoCurso;
        $candidato = $aluno->inscricao->candidato;

        $calc = $this->certificadoService->calcular($aluno, $turma);

        $url = 'http://192.168.1.175:8000/certificados/'.$aluno->id.'/verificar';

        $result = (new Builder(
            writer: new PngWriter,
            data: $url,
            size: 120,
            margin: 10,
        ))->build();

        $qrcode = base64_encode($result->getString());

        $qrcode = base64_encode($result->getString());

        $dados = array_merge($calc, [
            'instituicao' => $instituicao,
            'curso' => $instituicaoCurso->curso,
            'turma' => $turma,
            'candidato' => $candidato,
            'aluno' => $aluno,
            'ano_letivo' => date('Y').'/'.(date('Y') + 1),
            'qrcode' => $qrcode,
        ]);

        $html = view('certificados.certificado', $dados)->render();

        $pdf = Browsershot::html($html)
            ->setChromePath(BrowsershotHelper::getChromePath())
            ->setNodeBinary(BrowsershotHelper::getNodeBinary())
            ->setNpmBinary(BrowsershotHelper::getNpmBinary())
            ->addChromiumArguments([
                '--no-sandbox',
                '--disable-setuid-sandbox',
                '--disable-dev-shm-usage',
                '--disable-gpu',
                '--headless=new',
                '--no-zygote',
                '--single-process',
            ])
            ->timeout(60000)
            ->format('A4')
            ->portrait()
            ->noSandbox()
            ->waitUntilNetworkIdle()
            ->margins(0, 0, 0, 0)
            ->pdf();

        return response($pdf)
            ->header('Content-Type', 'application/pdf')
            ->header(
                'Content-Disposition',
                'attachment; filename="certificado_'.$candidato->nome.'.pdf"'
            );
    }


}
