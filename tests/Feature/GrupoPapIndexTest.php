<?php

use App\Models\Central\AnoLectivo;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\Candidato;
use App\Models\Tenant\Classe;
use App\Models\Tenant\Curso;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Inscricao;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\InstituicaoCurso;
use App\Models\Tenant\NivelEnsino;
use App\Models\Tenant\Professor;
use App\Models\Tenant\Turma;
use App\Models\Tenant\Turno;
use App\Models\Tenant\User;
use App\Services\Tenant\GrupoPap\GrupoPapService;
use App\Services\Tenant\GrupoPapViewService;
use App\Services\Tenant\Menu\ServicoMenuLateral;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    while (DB::transactionLevel() > 0) {
        DB::rollBack();
    }

    Artisan::call('migrate:fresh', [
        '--database' => 'sqlite',
        '--path' => database_path('migrations/tenant'),
        '--realpath' => true,
        '--no-interaction' => true,
    ]);
});

test('grupo pap index returns accessible courses and filters groups by course', function () {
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

    $criarCursoComGrupo = function (string $nome) use ($instituicao): CursoTutelado {
        $curso = Curso::create([
            'nome' => $nome,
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
            'classe_id' => Classe::create(['nome' => '10A', 'ordem' => 1])->id,
        ]);

        $turno = Turno::create(['nome' => 'Manhã']);
        $cursoClasseTurno = CursoClasseTurno::create([
            'curso_classe_id' => $cursoClasse->id,
            'turno_id' => $turno->id,
        ]);
        $turma = Turma::create([
            'nome' => 'Turma 1',
            'max_alunos' => 30,
            'curso_classe_turno_id' => $cursoClasseTurno->id,
        ]);

        GrupoPap::create([
            'turma_id' => $turma->id,
            'nome_grupo' => "Grupo {$nome}",
            'tema_grupo' => 'Tema',
            'status' => 'Em análise',
        ]);

        return $cursoTutelado;
    };

    $cursoA = $criarCursoComGrupo('Curso A');
    $cursoB = $criarCursoComGrupo('Curso B');
    $user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $service = app(GrupoPapViewService::class);

    $cursos = $service->courses($user, null);
    $todosGrupos = $service->index($user, null);
    $gruposDoCursoA = $service->index($user, null, $cursoA->id);

    expect($cursos->pluck('id')->all())
        ->toEqualCanonicalizing([$cursoA->id, $cursoB->id])
        ->and($todosGrupos->total())->toBe(2)
        ->and($gruposDoCursoA->total())->toBe(1)
        ->and($gruposDoCursoA->first()->turma->cursoClasseTurno->cursoClasse->cursoTutelado->id)
        ->toBe($cursoA->id);
});

test('grupo pap index paginates and filters groups by class tutor and state', function () {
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
    $anoLectivo = AnoLectivo::create([
        'nome' => 'Ano lectivo de teste',
        'data_inicio' => now()->subMonth(),
        'data_fim' => now()->addMonths(9),
        'activo' => true,
        'estado' => 'em_curso',
    ]);
    $turma = Turma::create([
        'nome' => 'Turma PAP',
        'max_alunos' => 30,
        'curso_classe_turno_id' => $cursoClasseTurno->id,
        'ano_lectivo_id' => $anoLectivo->id,
    ]);
    $outraTurma = Turma::create([
        'nome' => 'Turma Alternativa',
        'max_alunos' => 30,
        'curso_classe_turno_id' => $cursoClasseTurno->id,
        'ano_lectivo_id' => $anoLectivo->id,
    ]);
    $tutorUser = User::factory()->create([
        'instituicao_id' => $instituicao->id,
        'nome' => 'Tutor PAP',
    ]);
    $professor = Professor::create(['user_id' => $tutorUser->id]);

    foreach (range(1, 11) as $numero) {
        GrupoPap::create([
            'turma_id' => $turma->id,
            'nome_grupo' => "Grupo {$numero}",
            'tema_grupo' => in_array($numero, [1, 3], true) ? "Tema {$numero}" : null,
            'professor_tutor_id' => in_array($numero, [2, 3], true) ? $professor->id : null,
            'status_aprovacao' => $numero === 3
                ? GrupoPap::APROVACAO_APROVADO
                : GrupoPap::APROVACAO_RASCUNHO,
            'data_defesa' => $numero === 3 ? now()->addWeek() : null,
            'status' => 'Em análise',
        ]);
    }

    $grupoCompleto = GrupoPap::query()
        ->where('nome_grupo', 'Grupo 3')
        ->firstOrFail();

    $grupoOutraTurma = GrupoPap::create([
        'turma_id' => $outraTurma->id,
        'nome_grupo' => 'Grupo Outra Turma',
        'tema_grupo' => 'Tema alternativo',
        'professor_tutor_id' => $professor->id,
        'status_aprovacao' => GrupoPap::APROVACAO_APROVADO,
        'status' => 'Em análise',
    ]);

    $avatarUrl = 'https://cdn.example.test/alunos/aluno-pap.png';
    $candidato = Candidato::create([
        'nome' => 'Aluno com avatar',
        'bi' => '020619207LA055',
        'numero_estudante' => 'EST-001',
    ]);
    $inscricao = Inscricao::create([
        'curso_classe_turno_id' => $cursoClasseTurno->id,
        'candidato_id' => $candidato->id,
        'ano_lectivo_id' => $anoLectivo->id,
        'status' => 'aprovado',
    ]);
    $alunoUser = User::factory()->create([
        'instituicao_id' => $instituicao->id,
        'avatar' => $avatarUrl,
    ]);
    $aluno = Aluno::create([
        'user_id' => $alunoUser->id,
        'inscricao_id' => $inscricao->id,
        'instituicao_id' => $instituicao->id,
        'matricula' => 'MAT-001',
        'situacao' => 'activo',
    ]);
    $grupoComAvatar = GrupoPap::query()
        ->where('nome_grupo', 'Grupo 11')
        ->firstOrFail();
    $grupoComAvatar->elementos()->create(['aluno_id' => $aluno->id]);

    $user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $user->givePermissionTo(
        Permission::findOrCreate('grupopap.viewAny', 'tenant'),
        Permission::findOrCreate('grupopap.view', 'tenant'),
    );
    $filters = http_build_query([
        'search' => 'grupo',
        'ano_lectivo_id' => $anoLectivo->id,
    ]);

    $this->actingAs($user, 'tenant')
        ->get("/dashboard/pap?{$filters}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant/pap/index')
            ->where('gruposPap.current_page', 1)
            ->where('gruposPap.per_page', 10)
            ->where('gruposPap.total', 12)
            ->has('gruposPap.data', 10)
            ->where('gruposPap.resumo.semTutor', 9)
            ->where('gruposPap.resumo.semProjeto', 9)
            ->where('gruposPap.resumo.prontosParaDefesa', 2)
            ->where('filters.instituicao_id', (string) $instituicao->id)
            ->where('filters.curso_id', '')
            ->where('filters.turma_id', '')
            ->where('filters.tutor_id', '')
            ->where('filters.sem_tutor', false)
            ->where('filters.sem_projeto', false)
            ->where('filters.prontos_para_defesa', false)
            ->has('turmasFiltro', 2)
            ->where('tutoresFiltro.0.id', (string) $professor->id)
            ->where(
                'gruposPap.data',
                fn ($grupos) => $grupos->contains(
                    fn ($grupo) => $grupo['id'] === $grupoComAvatar->id
                        && $grupo['elementos'][0]['avatar'] === $avatarUrl,
                ),
            )
        );

    $this->get("/dashboard/pap?{$filters}&page=2")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.search', 'grupo')
            ->where('gruposPap.current_page', 2)
            ->where('gruposPap.total', 12)
            ->has('gruposPap.data', 2)
        );

    $this->get("/dashboard/pap?{$filters}&page=99")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('gruposPap.total', 12)
            ->where('gruposPap.emptyReason', 'pagina')
            ->has('gruposPap.data', 0)
        );

    $this->get("/dashboard/pap?{$filters}&tutor_id={$professor->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.tutor_id', (string) $professor->id)
            ->where('gruposPap.total', 3)
        );

    $this->get("/dashboard/pap?{$filters}&turma_id={$outraTurma->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.turma_id', (string) $outraTurma->id)
            ->where('gruposPap.total', 1)
            ->where('gruposPap.data.0.id', $grupoOutraTurma->id)
        );

    $this->get("/dashboard/pap?{$filters}&sem_tutor=1&sem_projeto=1")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.sem_tutor', true)
            ->where('filters.sem_projeto', true)
            ->where('gruposPap.total', 10)
            ->where(
                'gruposPap.data',
                fn ($grupos) => ! $grupos->contains(
                    fn ($grupo) => $grupo['id'] === $grupoCompleto->id,
                ),
            )
        );

    $this->get("/dashboard/pap?{$filters}&prontos_para_defesa=1")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.prontos_para_defesa', true)
            ->where('gruposPap.total', 2)
            ->where(
                'gruposPap.data',
                fn ($grupos) => $grupos->contains(
                    fn ($grupo) => $grupo['id'] === $grupoCompleto->id,
                ) && $grupos->contains(
                    fn ($grupo) => $grupo['id'] === $grupoOutraTurma->id,
                ),
            )
        );

    $this->get('/dashboard/pap?'.http_build_query([
        'ano_lectivo_id' => $anoLectivo->id,
        'search' => 'grupo-inexistente',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('gruposPap.total', 0)
            ->where('gruposPap.emptyReason', 'pesquisa')
            ->has('turmasFiltro', 2)
        );

    $this->get('/dashboard/pap?'.http_build_query([
        'ano_lectivo_id' => $anoLectivo->id,
        'turma_id' => '999999',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('gruposPap.total', 0)
            ->where('gruposPap.emptyReason', 'filtros')
        );

    $this->get('/dashboard/pap?'.http_build_query([
        'ano_lectivo_id' => '999999',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('gruposPap.total', 0)
            ->where('gruposPap.emptyReason', 'sem-dados')
        );

    $this->get('/dashboard/pap?'.http_build_query([
        'ano_lectivo_id' => $anoLectivo->id,
        'turma_id' => $outraTurma->id,
        'sem_projeto' => '1',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('gruposPap.total', 0)
            ->where('gruposPap.emptyReason', 'estado')
        );
});

test('aluno can open the direct link to their own grupo pap', function () {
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
        'classe_id' => Classe::create(['nome' => '13ª', 'ordem' => 13])->id,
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
    $grupoPap = GrupoPap::create([
        'turma_id' => $turma->id,
        'nome_grupo' => 'Grupo do Aluno',
        'tema_grupo' => 'Tema',
        'status' => 'Em análise',
    ]);

    $user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $user->assignRole(Role::findOrCreate('Aluno', 'tenant'));
    $user->givePermissionTo(
        Permission::findOrCreate('bancajuripap.viewAny', 'tenant'),
        Permission::findOrCreate('bancajuripap.view', 'tenant'),
    );
    $aluno = $user->aluno()->create([
        'inscricao_id' => null,
        'instituicao_id' => $instituicao->id,
        'matricula' => 'AL-001',
        'numero_processo' => 'AL-001',
        'situacao' => 'activo',
    ]);
    $grupoPap->elementos()->create(['aluno_id' => $aluno->id]);

    $this->actingAs($user, 'tenant');

    $sidebar = app(ServicoMenuLateral::class)->build();
    $papItem = collect($sidebar)
        ->flatMap(fn (array $group) => $group['items'])
        ->firstWhere('key', 'grupos-pap');

    expect($papItem)->not->toBeNull()
        ->and($papItem['title'])->toBe('Meu Grupo PAP');

    $response = $this->get($papItem['href']);

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('can.verBanca', false)
            ->where('banca', [])
            ->where('grupo.can.verBanca', false)
            ->where('grupo.can.verListaGrupos', false)
        );

    $this->get(route('tenant.dashboard.pap.grupos.banca', ['grupoPap' => $grupoPap]))
        ->assertForbidden();
});

test('grupo pap independente pode ser criado sem professor tutor', function () {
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

    $classe = Classe::create(['nome' => '13A', 'ordem' => 13]);
    $cursoClasse = CursoClasse::create([
        'curso_tutelado_id' => $cursoTutelado->id,
        'classe_id' => $classe->id,
    ]);

    $turno = Turno::create(['nome' => 'Manhã']);
    $cursoClasseTurno = CursoClasseTurno::create([
        'curso_classe_id' => $cursoClasse->id,
        'turno_id' => $turno->id,
    ]);
    $turma = Turma::create([
        'nome' => 'Turma PAP',
        'max_alunos' => 30,
        'curso_classe_turno_id' => $cursoClasseTurno->id,
    ]);

    $user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $user->givePermissionTo('grupopap.create');

    $aluno =
        Aluno::create([
            'user_id' => User::factory()->create(['instituicao_id' => $instituicao->id])->id,
            'inscricao_id' => null,
            'instituicao_id' => $instituicao->id,
            'matricula' => 'MAT-001',
            'situacao' => 'activo',
        ]);

    $response = $this->actingAs($user, 'tenant')->post(route('tenant.dashboard.instituicoes.pap.store', ['instituicao' => $instituicao->id]), [
        'curso_tutelado_id' => $cursoTutelado->id,
        'turma_id' => $turma->id,
        'nome_grupo' => 'Grupo inválido',
        'alunos' => [$aluno->id],
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('grupo_pap', [
        'turma_id' => $turma->id,
        'nome_grupo' => 'Grupo inválido',
    ]);
});

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});

test('turmas are filtered by the selected academic year', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Instituição Teste',
        'sigla' => 'IT',
        'tipo' => 'colegio',
    ]);
    $curso = Curso::create([
        'nome' => 'Curso Teste',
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
        'classe_id' => Classe::create(['nome' => '13ª', 'ordem' => 13])->id,
        'nivel_ensino_id' => NivelEnsino::firstOrCreate(['nome' => 'Secundário'])->id,
    ]);
    $cursoClasseTurno = CursoClasseTurno::create([
        'curso_classe_id' => $cursoClasse->id,
        'turno_id' => Turno::create(['nome' => 'Manhã'])->id,
    ]);
    $anoActual = AnoLectivo::create([
        'nome' => 'Ano actual',
        'data_inicio' => now()->subMonth(),
        'data_fim' => now()->addMonths(9),
        'activo' => true,
        'estado' => 'em_curso',
    ]);
    $anoAnterior = AnoLectivo::create([
        'nome' => 'Ano anterior',
        'data_inicio' => now()->subYears(2),
        'data_fim' => now()->subYear(),
        'activo' => false,
        'estado' => 'encerrado',
    ]);

    Turma::create([
        'nome' => 'Turma actual',
        'max_alunos' => 30,
        'curso_classe_turno_id' => $cursoClasseTurno->id,
        'ano_lectivo_id' => $anoActual->id,
    ]);
    Turma::create([
        'nome' => 'Turma anterior',
        'max_alunos' => 30,
        'curso_classe_turno_id' => $cursoClasseTurno->id,
        'ano_lectivo_id' => $anoAnterior->id,
    ]);

    $turmas = app(GrupoPapService::class)->turmas($cursoClasseTurno->id, $anoActual->id);

    expect($turmas->pluck('nome')->all())->toBe(['Turma actual']);
});
