<?php

use App\Actions\Tenant\Pap\Tema\DefinirTemaPap;
use App\Models\Tenant\Classe;
use App\Models\Tenant\Curso;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\InstituicaoCurso;
use App\Models\Tenant\Professor;
use App\Models\Tenant\Turma;
use App\Models\Tenant\Turno;
use App\Models\Tenant\User;
use App\Services\Tenant\Pap\Consultas\PrepararFormularioGrupoPapService;
use App\Services\Tenant\Pap\Consultas\PrepararFormularioTemaPapService;
use App\Services\Tenant\Pap\DistribuicaoTutorPapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Artisan::call('migrate:fresh', [
        '--database' => 'sqlite',
        '--path' => database_path('migrations/tenant'),
        '--realpath' => true,
        '--no-interaction' => true,
    ]);
});

it('returns to minimum-load tutors after the five-group target and rejects higher loads', function (): void {
    $instituicao = Instituicao::create([
        'nome' => 'Instituição Teste',
        'sigla' => 'IT',
        'tipo' => 'colegio',
        'email' => 'teste@escola.test',
        'telefone' => '+244 999 999 999',
        'provincia' => 'Luanda',
        'endereco' => 'Rua Teste',
        'status' => 1,
        'descricao' => 'Instituição de teste',
    ]);
    $curso = Curso::create([
        'nome' => 'Curso Teste',
        'descricao' => 'Curso de teste',
        'duracao_anos' => 1,
        'status' => 1,
    ]);
    $instituicaoCurso = InstituicaoCurso::create([
        'curso_id' => $curso->id,
        'instituicao_id' => $instituicao->id,
        'duracao_anos' => 1,
    ]);
    $cursoTutelado = CursoTutelado::create([
        'instituicao_curso_id' => $instituicaoCurso->id,
        'instituicao_tutora_id' => $instituicao->id,
    ]);
    $cursoClasse = CursoClasse::create([
        'curso_tutelado_id' => $cursoTutelado->id,
        'classe_id' => Classe::create(['nome' => '13A', 'ordem' => 13])->id,
    ]);
    $cursoClasseTurno = CursoClasseTurno::create([
        'curso_classe_id' => $cursoClasse->id,
        'turno_id' => Turno::create(['nome' => 'Manhã'])->id,
    ]);
    $turma = Turma::create([
        'nome' => 'Turma PAP',
        'max_alunos' => 30,
        'curso_classe_turno_id' => $cursoClasseTurno->id,
    ]);

    $criarProfessor = function (string $tipo, bool $opap) use ($instituicao, $cursoTutelado): Professor {
        $professor = Professor::create([
            'user_id' => User::factory()->create(['instituicao_id' => $instituicao->id])->id,
        ]);
        $professor->cursosTutelados()->attach($cursoTutelado->id, [
            'tipo' => $tipo,
            'opap' => $opap,
        ]);

        return $professor;
    };

    $tutorMenorCarga = $criarProfessor('colaborador', true);
    $tutorMaiorCarga = $criarProfessor('principal', true);
    $tutorNoLimite = $criarProfessor('colaborador', true);
    $tutorNaoOpap = $criarProfessor('principal', false);

    GrupoPap::create([
        'turma_id' => $turma->id,
        'professor_tutor_id' => $tutorMenorCarga->id,
        'nome_grupo' => 'Grupo da menor carga',
    ]);
    GrupoPap::create([
        'turma_id' => $turma->id,
        'professor_tutor_id' => $tutorMaiorCarga->id,
        'nome_grupo' => 'Grupo concluído',
        'status' => 'concluido',
    ]);
    GrupoPap::create([
        'turma_id' => $turma->id,
        'professor_tutor_id' => $tutorMaiorCarga->id,
        'nome_grupo' => 'Outro grupo do tutor',
    ]);
    foreach (range(1, 5) as $numeroGrupo) {
        GrupoPap::create([
            'turma_id' => $turma->id,
            'professor_tutor_id' => $tutorNoLimite->id,
            'nome_grupo' => "Grupo no limite {$numeroGrupo}",
            'status' => $numeroGrupo === 1 ? 'concluido' : 'pendente',
        ]);
    }
    $grupoSemTutor = GrupoPap::create([
        'turma_id' => $turma->id,
        'professor_tutor_id' => null,
        'nome_grupo' => 'Grupo a atribuir',
    ]);
    $grupoComTutorForaDaLista = GrupoPap::create([
        'turma_id' => $turma->id,
        'professor_tutor_id' => $tutorNaoOpap->id,
        'nome_grupo' => 'Grupo com tutor actual não elegível',
    ]);

    $opcoesEdicao = app(PrepararFormularioGrupoPapService::class)
        ->opcoesEdicao($cursoTutelado, $turma, $grupoComTutorForaDaLista);

    expect($opcoesEdicao['professores']->modelKeys())->toContain($tutorNaoOpap->id);

    $professores = app(PrepararFormularioTemaPapService::class)
        ->professoresParaTema($cursoTutelado, $turma, $grupoSemTutor);

    $idsDisponiveis = $professores->modelKeys();

    expect($idsDisponiveis)->toContain($tutorMenorCarga->id)
        ->and($idsDisponiveis)->toContain($tutorMaiorCarga->id)
        ->and($idsDisponiveis)->not->toContain($tutorNoLimite->id)
        ->and($idsDisponiveis)->not->toContain($tutorNaoOpap->id);

    DB::transaction(fn () => app(DistribuicaoTutorPapService::class)->validarAtribuicao(
        $cursoTutelado,
        $turma,
        (string) $tutorMaiorCarga->id,
        $grupoSemTutor,
    ));

    $criarGrupos = function (Professor $professor, int $quantidade) use ($turma): void {
        foreach (range(1, $quantidade) as $numeroGrupo) {
            GrupoPap::create([
                'turma_id' => $turma->id,
                'professor_tutor_id' => $professor->id,
                'nome_grupo' => "Grupo adicional {$professor->id} {$numeroGrupo}",
            ]);
        }
    };

    $criarGrupos($tutorMenorCarga, 4);
    $criarGrupos($tutorMaiorCarga, 3);
    $tutorMaisCarregado = $criarProfessor('colaborador', true);
    $criarGrupos($tutorMaisCarregado, 6);

    $professoresDaRondaSeguinte = app(PrepararFormularioTemaPapService::class)
        ->professoresParaTema($cursoTutelado, $turma, $grupoSemTutor);
    $idsDaRondaSeguinte = $professoresDaRondaSeguinte->modelKeys();

    expect($idsDaRondaSeguinte)->toContain($tutorMenorCarga->id)
        ->and($idsDaRondaSeguinte)->toContain($tutorMaiorCarga->id)
        ->and($idsDaRondaSeguinte)->toContain($tutorNoLimite->id)
        ->and($idsDaRondaSeguinte)->not->toContain($tutorMaisCarregado->id)
        ->and($idsDaRondaSeguinte)->not->toContain($tutorNaoOpap->id);

    DB::transaction(fn () => app(DistribuicaoTutorPapService::class)->validarAtribuicao(
        $cursoTutelado,
        $turma,
        (string) $tutorNoLimite->id,
        $grupoSemTutor,
    ));

    Notification::fake();

    expect(fn () => app(DefinirTemaPap::class)->handle($grupoSemTutor, [
        'professor_tutor_id' => $tutorMaisCarregado->id,
        'tema_grupo' => 'Tema de teste',
        'problema' => 'Problema de teste',
        'objectivo_geral' => 'Objectivo geral de teste',
        'objectivos_especificos' => 'Objectivos específicos de teste',
        'estudo_caso' => 'Estudo de caso de teste',
    ]))->toThrow(ValidationException::class, 'menor carga');

    expect($grupoSemTutor->fresh()->professor_tutor_id)->toBeNull();

    Notification::assertNothingSent();
});
