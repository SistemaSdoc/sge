<?php

namespace App\Services\Tenant;

use App\Helpers\BrowsershotHelper;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\ElementoGrupoPap;
use App\Models\Tenant\Turma;
use App\Models\Tenant\TurmaAluno;
use App\Models\Tenant\TurmaDisciplinaProfessor;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Spatie\Browsershot\Browsershot;

class CertificadoService
{
    public function __construct(private readonly CertificadoVerificacaoUrlService $certificadoUrlService) {}

    // ─── Cálculo central ──────────────────────────────────────────────────────
    public function calcular(Aluno $aluno, Turma $turma): array
    {
        $nomesPapEcs = ['prova de aptidão profissional', 'estágio curricular supervisionado'];

        $turma->loadMissing('cursoClasseTurno.cursoClasse');
        $cursoTuteladoId = $turma->cursoClasseTurno?->cursoClasse?->curso_tutelado_id;

        $turmasDoAlunoQuery = TurmaAluno::query()
            ->where('aluno_id', $aluno->id);

        if ($cursoTuteladoId !== null) {
            $turmasDoAlunoQuery->whereHas(
                'turma.cursoClasseTurno.cursoClasse',
                fn ($query) => $query->where('curso_tutelado_id', $cursoTuteladoId),
            );
        } else {
            $turmasDoAlunoQuery->where('turma_id', $turma->id);
        }

        $turmasAlunos = $turmasDoAlunoQuery
            ->with('notas')
            ->get();

        $turmasDoAluno = $turmasAlunos->pluck('turma_id')->unique()->values();

        $tdps = TurmaDisciplinaProfessor::with('classeTurnoDisciplina.disciplina')
            ->whereIn('turma_id', $turmasDoAluno)
            ->get();

        $turmasAlunosPorTurma = $turmasAlunos->keyBy('turma_id');

        $porDisciplina = [];

        foreach ($tdps as $tdp) {
            $disciplina = $tdp->classeTurnoDisciplina?->disciplina;
            if (! $disciplina) {
                continue;
            }

            $turmaAluno = $turmasAlunosPorTurma->get($tdp->turma_id);
            if (! $turmaAluno) {
                continue;
            }

            $nota = $turmaAluno->notas
                ->first(fn ($nota) => $nota->turma_disciplina_professor_id === $tdp->id
                    && $nota->media_final !== null);

            if (! $nota) {
                continue;
            }

            $mediaFinal = (float) $nota->media_final;

            // Verificar se existe nota de recurso (período 4)
            $notaRecurso = $turmaAluno->notas
                ->first(fn ($nota) => $nota->turma_disciplina_professor_id === $tdp->id
                    && (int) $nota->periodo === 4
                    && $nota->media_trimestral !== null);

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
        $notaEcs = null;

        foreach ($porDisciplina as $item) {
            $mediaFinal = round(
                (array_sum($item['medias']) / count($item['medias'])) * 2
            ) / 2;

            $componente = $item['componente'];
            $nomeDisc = strtolower($item['disciplina']);

            if (str_contains($nomeDisc, 'estágio')) {
                $notaEcs = $mediaFinal;
            }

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

        $elementoPap = ElementoGrupoPap::with('grupoPap')
            ->whereHas(
                'grupoPap',
                fn ($query) => $query->whereIn('turma_id', $turmasDoAluno),
            )
            ->where('aluno_id', $aluno->id)
            ->latest('created_at')
            ->first();

        $notaPap = $elementoPap?->nota_individual
            ?? $elementoPap?->grupoPap?->nota_final
            ?? null;

        if ($notaPap !== null) {
            $notaPap = round((float) $notaPap * 2) / 2;
        }

        $classificacaoFinal = null;
        if ($mediaPC !== null && $notaPap !== null && $notaEcs !== null) {
            $classificacaoFinal = round(((4 * $mediaPC) + $notaPap + $notaEcs) / 6 * 2) / 2;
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

    // ─── Gera PDF e devolve os bytes ──────────────────────────────────────────
    public function gerarPdf(Aluno $aluno, Turma $turma): string
    {
        $aluno->load([
            'inscricao.candidato',
            'inscricao.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso',
            'inscricao.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.instituicao',
            'inscricao.cursoClasseTurno.cursoClasse.cursoTutelado.cursoTuteladoShared',
        ]);

        $turma->loadMissing('anoLectivo');

        $cursoTutelado = $aluno->inscricao->cursoClasseTurno->cursoClasse->cursoTutelado;
        $instituicaoCurso = $cursoTutelado->instituicaoCurso;
        $candidato = $aluno->inscricao->candidato;
        $calc = $this->calcular($aluno, $turma);

        $url = $this->certificadoUrlService->gerar((string) $aluno->getKey(), $cursoTutelado);
        $result = (new Builder(writer: new PngWriter, data: $url, size: 120, margin: 10))->build();
        $qrcode = base64_encode($result->getString());

        $dadosInstituicaoTutora = $cursoTutelado->resolverDadosInstituicaoTutora();

        $dados = array_merge($calc, [
            'instituicao' => $dadosInstituicaoTutora['nome']
                ? (object) ['nome' => $dadosInstituicaoTutora['nome']]
                : $instituicaoCurso->instituicao,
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

        $homeDir = sys_get_temp_dir().'/browsershot-home';
        $userDataDir = sys_get_temp_dir().'/browsershot-chrome';

        foreach ([$homeDir, $userDataDir] as $dir) {
            if (! is_dir($dir)) {
                mkdir($dir, 0777, true);
            }
        }

        putenv('HOME='.$homeDir);

        return Browsershot::html($html)
            ->setChromePath(BrowsershotHelper::getChromePath())
            ->setNodeBinary(BrowsershotHelper::getNodeBinary())
            ->setNpmBinary(BrowsershotHelper::getNpmBinary())
            ->userDataDir($userDataDir)
            ->timeout(60000)
            ->format('A4')
            ->portrait()
            ->setOption('args', [
                '--no-sandbox',
                '--disable-setuid-sandbox',
                '--disable-dev-shm-usage',
                '--disable-gpu',
                '--disable-crash-reporter',
                '--no-zygote',
            ])
            ->waitUntilNetworkIdle()
            ->margins(0, 0, 0, 0)
            ->pdf();
    }

    // ─── Helper ───────────────────────────────────────────────────────────────
    private function numeroParaExtenso(?float $numero): string
    {
        if ($numero === null) {
            return '—';
        }

        $chave = (int) round($numero);
        $mapa = [
            0 => 'Zero',
            1 => 'Um',
            2 => 'Dois',
            3 => 'Três',
            4 => 'Quatro',
            5 => 'Cinco',
            6 => 'Seis',
            7 => 'Sete',
            8 => 'Oito',
            9 => 'Nove',
            10 => 'Dez',
            11 => 'Onze',
            12 => 'Doze',
            13 => 'Treze',
            14 => 'Catorze',
            15 => 'Quinze',
            16 => 'Dezasseis',
            17 => 'Dezassete',
            18 => 'Dezoito',
            19 => 'Dezanove',
            20 => 'Vinte',
        ];

        return ($mapa[$chave] ?? (string) $chave).' Valores';
    }
}
