<?php

namespace App\Services\Tenant;

use App\Helpers\BrowsershotHelper;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\ElementoGrupoPap;
use App\Models\Tenant\Nota;
use App\Models\Tenant\Turma;
use App\Models\Tenant\TurmaAluno;
use App\Models\Tenant\TurmaDisciplinaProfessor;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Spatie\Browsershot\Browsershot;

class CertificadoService
{
    // ─── Cálculo central ──────────────────────────────────────────────────────
    public function calcular(Aluno $aluno, Turma $turma): array
    {
        $nomesPapEcs = ['prova de aptidão profissional', 'estágio curricular supervisionado'];

        $turmasDoAluno = TurmaAluno::where('aluno_id', $aluno->id)->pluck('turma_id');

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

        $notaPap = $this->notaPap($aluno, $turmasDoAluno);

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

    public function motivoBloqueioEmissao(Aluno $aluno, Turma $turma): ?string
    {
        $turma->loadMissing([
            'cursoClasseTurno.cursoClasse.classe',
            'cursoClasseTurno.cursoClasse.cursoTutelado.cursoClasses.classe',
        ]);
        $cursoClasse = $turma->cursoClasseTurno?->cursoClasse;
        $classe = $cursoClasse?->classe;

        if (! $classe?->emite_certificado) {
            return 'A turma seleccionada não está configurada para emitir certificados.';
        }

        $ultimaOrdem = $cursoClasse->cursoTutelado?->cursoClasses
            ->pluck('classe.ordem')
            ->filter()
            ->map(fn ($ordem) => (int) $ordem)
            ->max();

        if ($ultimaOrdem === null || (int) $classe->ordem !== $ultimaOrdem) {
            return 'O certificado só pode ser emitido para a classe final do curso.';
        }

        $matriculas = TurmaAluno::query()
            ->where('aluno_id', $aluno->getKey())
            ->get(['id', 'turma_id']);

        if ($matriculas->isEmpty() || ! $matriculas->contains('turma_id', $turma->getKey())) {
            return 'O aluno não está associado à turma seleccionada para o certificado.';
        }

        $turmaIds = $matriculas->pluck('turma_id')->unique();
        $disciplinasPorTurma = TurmaDisciplinaProfessor::query()
            ->whereIn('turma_id', $turmaIds)
            ->get(['id', 'turma_id', 'classe_turno_disciplina_id'])
            ->groupBy('turma_id');
        $notasFinaisPorMatricula = Nota::query()
            ->whereIn('turma_aluno_id', $matriculas->pluck('id'))
            ->whereNotNull('media_final')
            ->get(['turma_aluno_id', 'turma_disciplina_professor_id'])
            ->groupBy('turma_aluno_id')
            ->map(fn (Collection $notas) => $notas
                ->pluck('turma_disciplina_professor_id')
                ->unique());

        foreach ($matriculas as $matricula) {
            $atribuicoesDaTurma = $disciplinasPorTurma->get($matricula->turma_id, collect());
            $atribuicoesComNotaFinal = $notasFinaisPorMatricula
                ->get($matricula->getKey(), collect());
            $disciplinasObrigatorias = $atribuicoesDaTurma
                ->pluck('classe_turno_disciplina_id')
                ->unique();
            $disciplinasComNotaFinal = $atribuicoesDaTurma
                ->filter(fn (TurmaDisciplinaProfessor $atribuicao) => $atribuicoesComNotaFinal->contains($atribuicao->getKey()))
                ->pluck('classe_turno_disciplina_id')
                ->unique();

            if (
                $disciplinasObrigatorias->isEmpty()
                || $disciplinasObrigatorias->diff($disciplinasComNotaFinal)->isNotEmpty()
            ) {
                return 'Todas as notas finais de todas as classes do aluno devem estar lançadas antes de emitir o certificado.';
            }
        }

        if ($this->notaPap($aluno, $turmaIds) === null) {
            return 'A nota final da PAP deve estar lançada antes de emitir o certificado.';
        }

        return null;
    }

    private function notaPap(Aluno $aluno, Collection $turmaIds): ?float
    {
        $elementoPap = ElementoGrupoPap::query()
            ->whereHas('grupoPap', fn ($query) => $query->whereIn('turma_id', $turmaIds))
            ->where('aluno_id', $aluno->getKey())
            ->where(function ($query): void {
                $query->whereNotNull('nota_individual')
                    ->orWhereHas('grupoPap', fn ($query) => $query->whereNotNull('nota_final'));
            })
            ->with('grupoPap:id,turma_id,nota_final')
            ->first();
        $notaPap = $elementoPap?->nota_individual ?? $elementoPap?->grupoPap?->nota_final;

        return $notaPap === null
            ? null
            : round((float) $notaPap * 2) / 2;
    }

    public function validarEmissao(Aluno $aluno, Turma $turma): void
    {
        $motivoBloqueio = $this->motivoBloqueioEmissao($aluno, $turma);

        if ($motivoBloqueio !== null) {
            throw ValidationException::withMessages(['documento' => $motivoBloqueio]);
        }
    }

    // ─── Gera PDF e devolve os bytes ──────────────────────────────────────────
    /**
     * @param  array<string, mixed>|null  $instituicaoEmissora
     */
    public function gerarPdf(
        Aluno $aluno,
        Turma $turma,
        ?array $instituicaoEmissora = null,
        ?string $urlVerificacao = null,
    ): string {
        $this->validarEmissao($aluno, $turma);

        $aluno->load([
            'inscricao.candidato',
            'inscricao.anoLectivo',
            'inscricao.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso',
            'inscricao.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.instituicao',
        ]);
        $turma->loadMissing([
            'anoLectivo',
            'cursoClasseTurno.cursoClasse.classe',
        ]);

        $instituicaoCurso = $aluno->inscricao->cursoClasseTurno->cursoClasse->cursoTutelado->instituicaoCurso;
        $candidato = $aluno->inscricao->candidato;
        $classe = $turma->cursoClasseTurno->cursoClasse->classe;
        $calc = $this->calcular($aluno, $turma);

        $url = $urlVerificacao ?? url('/certificados/'.$aluno->id.'/verificar');
        $result = (new Builder(writer: new PngWriter, data: $url, size: 120, margin: 10))->build();
        $qrcode = base64_encode($result->getString());
        $anoLetivo = $turma->anoLectivo?->nome
            ?? $aluno->inscricao->anoLectivo?->nome
            ?? date('Y').'/'.(date('Y') + 1);

        $dados = array_merge($calc, [
            'instituicao' => $instituicaoEmissora ?? $instituicaoCurso->instituicao,
            'curso' => $instituicaoCurso->curso,
            'turma' => $turma,
            'classe' => $classe,
            'candidato' => $candidato,
            'aluno' => $aluno,
            'ano_letivo' => $anoLetivo,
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
