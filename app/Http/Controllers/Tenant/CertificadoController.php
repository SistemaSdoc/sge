<?php

namespace App\Http\Controllers\Tenant;

use App\Helpers\BrowsershotHelper;
use App\Http\Controllers\Controller;
use App\Models\Central\CursoTuteladoShared;
use App\Models\Central\Tenant;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\Turma;
use App\Services\Tenant\CertificadoService;
use App\Services\Tenant\CertificadoVerificacaoUrlService;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Inertia\Inertia;
use Spatie\Browsershot\Browsershot;

class CertificadoController extends Controller
{
    public function __construct(
        private readonly CertificadoVerificacaoUrlService $certificadoUrlService,
        private readonly CertificadoService $certificadoService,
    ) {}

    // =========================================================================
    //  SHOW — página de verificação via QR Code
    // =========================================================================
    public function show(string $alunoId)
    {
        $tenantOrigemId = request()->query('origem');
        $tenantAtualId = (string) tenant()->getTenantKey();

        if ($tenantOrigemId !== null) {
            abort_unless(is_string($tenantOrigemId) && $tenantOrigemId !== '', 404);
        }

        if ($tenantOrigemId === null || $tenantOrigemId === $tenantAtualId) {
            $certificado = $this->dadosVerificacaoCertificado(Aluno::query()->findOrFail($alunoId));
        } else {
            $sharedIds = CursoTuteladoShared::query()
                ->where('tenant_tutor_id', $tenantAtualId)
                ->where('tenant_tutelado_id', $tenantOrigemId)
                ->pluck('id')
                ->map(static fn ($id): string => (string) $id)
                ->all();

            abort_if($sharedIds === [], 404);

            $tenantOrigem = Tenant::query()->findOrFail($tenantOrigemId);
            $certificado = $tenantOrigem->run(function () use ($alunoId, $sharedIds): array {
                return $this->dadosVerificacaoCertificado(
                    Aluno::query()->findOrFail($alunoId),
                    $sharedIds,
                );
            });
        }

        return Inertia::render('tenant/certificado/show', ['certificado' => $certificado]);
    }

    /**
     * @param  array<int, string>|null  $sharedIds
     * @return array<string, mixed>
     */
    private function dadosVerificacaoCertificado(Aluno $aluno, ?array $sharedIds = null): array
    {
        $turmaAluno = $aluno->turmas()
            ->with([
                'anoLectivo',
                'cursoClasseTurno.cursoClasse.classe',
                'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso',
                'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.instituicao',
                'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoTutora',
            ])
            ->wherePivotIn('situacao', ['activo', 'pap_concluido', 'concluido', 'finalista'])
            ->orderByDesc('turmas.ano_lectivo_id')
            ->first();

        abort_if(! $turmaAluno, 404, 'Aluno não possui turma associada ao percurso.');
        abort_if(! $aluno->inscricao?->candidato, 404, 'Aluno não possui inscrição ou candidato associado.');

        $cursoTutelado = $turmaAluno->cursoClasseTurno?->cursoClasse?->cursoTutelado;
        $sharedId = (string) ($cursoTutelado?->curso_tutelado_shared_id ?? '');

        if ($sharedIds !== null) {
            abort_unless(in_array($sharedId, $sharedIds, true), 404);
        }

        $candidato = $aluno->inscricao->candidato;
        $instituicaoCurso = $cursoTutelado?->instituicaoCurso;
        $calc = $this->certificadoService->calcular($aluno, $turmaAluno);
        $dadosInstituicaoTutora = $cursoTutelado->resolverDadosInstituicaoTutora();

        return [
            'id' => $aluno->id,
            'nome' => $candidato->nome,
            'matricula' => $aluno->matricula,
            'bi' => $aluno->user->bi,
            'instituicao' => $dadosInstituicaoTutora['nome']
                ?? $cursoTutelado?->resolverNomeInstituicaoTutora(),
            'instituicao_tutora' => $dadosInstituicaoTutora['nome'],
            'director_instituicao_tutora' => $dadosInstituicaoTutora['director'],
            'subdirector_instituicao_tutora' => $dadosInstituicaoTutora['subdirector'],
            'curso' => $instituicaoCurso?->curso?->nome,
            'classe' => $turmaAluno->cursoClasseTurno?->cursoClasse?->classe?->nome,
            'ano_lectivo' => $turmaAluno->anoLectivo?->nome
                ?? date('Y').'/'.(date('Y') + 1),
            'ano_defesa' => date('Y'),
            'resultado_final' => $this->determinarResultadoFinal($calc['classificacao_final']),
            'media_pc' => $calc['media_pc'],
            'nota_pap' => $calc['nota_pap'],
            'nota_ecs' => $calc['nota_ecs'],
            'classificacao_final' => $calc['classificacao_final'],
            'notas' => $calc['notas'],
        ];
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
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        Aluno $aluno
    ) {
        $cursoTutelado->loadMissing(['instituicaoCurso.curso', 'cursoTuteladoShared']);
        $instituicaoCurso = $cursoTutelado->instituicaoCurso;
        $candidato = $aluno->inscricao->candidato;
        $calc = $this->certificadoService->calcular($aluno, $turma);

        $url = $this->certificadoUrlService->gerar((string) $aluno->getKey(), $cursoTutelado);
        $result = (new Builder(
            writer: new PngWriter,
            data: $url,
            size: 120,
            margin: 10,
        ))->build();
        $qrcode = base64_encode($result->getString());

        $dadosInstituicaoTutora = $cursoTutelado->resolverDadosInstituicaoTutora();

        $dados = array_merge($calc, [
            'instituicao' => $dadosInstituicaoTutora['nome']
                ? (object) ['nome' => $dadosInstituicaoTutora['nome']]
                : $instituicao,
            'instituicao_tutora_nome' => $dadosInstituicaoTutora['nome'],
            'director_instituicao_tutora' => $dadosInstituicaoTutora['director'],
            'subdirector_instituicao_tutora' => $dadosInstituicaoTutora['subdirector'],
            'curso' => $instituicaoCurso->curso,
            'turma' => $turma,
            'candidato' => $candidato,
            'aluno' => $aluno,
            'ano_letivo' => $turma->anoLectivo?->nome
                ?? date('Y').'/'.(date('Y') + 1),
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
        $cursoTutelado->load(['instituicaoCurso.curso', 'cursoTuteladoShared']);
        $instituicaoCurso = $cursoTutelado->instituicaoCurso;
        $candidato = $aluno->inscricao->candidato;

        $calc = $this->certificadoService->calcular($aluno, $turma);

        $url = $this->certificadoUrlService->gerar((string) $aluno->getKey(), $cursoTutelado);

        $result = (new Builder(
            writer: new PngWriter,
            data: $url,
            size: 120,
            margin: 10,
        ))->build();

        $qrcode = base64_encode($result->getString());

        $dadosInstituicaoTutora = $cursoTutelado->resolverDadosInstituicaoTutora();

        $dados = array_merge($calc, [
            'instituicao' => $dadosInstituicaoTutora['nome']
                ? (object) ['nome' => $dadosInstituicaoTutora['nome']]
                : $instituicao,
            'instituicao_tutora_nome' => $dadosInstituicaoTutora['nome'],
            'director_instituicao_tutora' => $dadosInstituicaoTutora['director'],
            'subdirector_instituicao_tutora' => $dadosInstituicaoTutora['subdirector'],
            'curso' => $instituicaoCurso->curso,
            'turma' => $turma,
            'candidato' => $candidato,
            'aluno' => $aluno,
            'ano_letivo' => $turma->anoLectivo?->nome
                ?? date('Y').'/'.(date('Y') + 1),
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
