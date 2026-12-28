<?php

use App\Enums\TemaPapStatus;
use App\Enums\TrabalhoPapStatus;
use App\Models\Tenant\Classe;
use App\Models\Tenant\Curso;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\InstituicaoCurso;
use App\Models\Tenant\Professor;
use App\Models\Tenant\TrabalhoPap;
use App\Models\Tenant\Turma;
use App\Models\Tenant\Turno;
use App\Models\Tenant\User;
use App\Services\Tenant\AnoLectivo\AnoLectivoResolverService;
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

    $anoLectivoResolver = Mockery::mock(AnoLectivoResolverService::class);
    $anoLectivoResolver->shouldReceive('obterAnoLectivoDefault')->andReturn(null);
    $this->app->instance(AnoLectivoResolverService::class, $anoLectivoResolver);
});

it('shows only reviews the current tutor can act on in both queues', function (): void {
    $contexto = criarContextoFilaPap();
    $grupoEmRevisao = criarGrupoFilaPap(
        $contexto,
        'Grupo em revisão',
        'Tema submetido',
        TemaPapStatus::SUBMETIDO,
    );
    $grupoConcluido = criarGrupoFilaPap(
        $contexto,
        'Grupo concluído',
        'Tema aprovado',
        TemaPapStatus::APROVADO,
    );

    TrabalhoPap::create([
        'grupo_pap_id' => $grupoEmRevisao->id,
        'status' => TrabalhoPapStatus::EM_ANALISE_TUTOR,
    ]);
    TrabalhoPap::create([
        'grupo_pap_id' => $grupoConcluido->id,
        'status' => TrabalhoPapStatus::APROVADO,
    ]);

    $this->actingAs($contexto['user'], 'tenant')
        ->get(route('tenant.dashboard.pap.temas', ['fila' => 'a-tratar']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant/pap/temas/index')
            ->where('tipo', 'temas')
            ->where('items.total', 1)
            ->where('items.data.0.nome_grupo', 'Grupo em revisão')
            ->where('items.data.0.status', 'Em análise — Tutor')
        );

    $this->get(route('tenant.dashboard.pap.trabalhos', ['fila' => 'a-tratar']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant/pap/trabalhos/index')
            ->where('tipo', 'trabalhos')
            ->where('items.total', 1)
            ->where('items.data.0.nome_grupo', 'Grupo em revisão')
            ->where('items.data.0.status', 'Em análise — Tutor')
        );

    $this->get(route('tenant.dashboard.pap.temas', [
        'fila' => 'a-tratar',
        'page' => 99,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.total', 1)
            ->where('emptyReason', 'pagina')
            ->has('items.data', 0)
        );

    $this->get(route('tenant.dashboard.pap.temas', ['fila' => 'aguarda-aluno']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.total', 0)
            ->where('emptyReason', 'fila')
        );

    $this->get(route('tenant.dashboard.pap.trabalhos', ['fila' => 'aguarda-aluno']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.total', 0)
            ->where('emptyReason', 'fila')
        );

    $this->get(route('tenant.dashboard.pap.temas', [
        'fila' => 'todos',
        'search' => 'grupo-inexistente',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.total', 0)
            ->where('emptyReason', 'pesquisa')
        );

    $this->get(route('tenant.dashboard.pap.trabalhos', [
        'fila' => 'todos',
        'search' => 'grupo-inexistente',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.total', 0)
            ->where('emptyReason', 'pesquisa')
        );
});

it('starts themes and works with unfiltered list filters', function (): void {
    $contexto = criarContextoFilaPap();
    $grupoEmRevisao = criarGrupoFilaPap(
        $contexto,
        'Grupo em revisão',
        'Tema submetido',
        TemaPapStatus::SUBMETIDO,
    );
    $grupoConcluido = criarGrupoFilaPap(
        $contexto,
        'Grupo concluído',
        'Tema aprovado',
        TemaPapStatus::APROVADO,
    );

    TrabalhoPap::create([
        'grupo_pap_id' => $grupoEmRevisao->id,
        'status' => TrabalhoPapStatus::EM_ANALISE_TUTOR,
    ]);
    TrabalhoPap::create([
        'grupo_pap_id' => $grupoConcluido->id,
        'status' => TrabalhoPapStatus::APROVADO,
    ]);

    $this->actingAs($contexto['user'], 'tenant')
        ->get(route('tenant.dashboard.pap.temas'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.total', 2)
            ->where('filters.instituicao_id', (string) $contexto['instituicao']->id)
            ->where('filters.curso_id', 'todos')
            ->where('filters.turma_id', 'todas')
            ->where('filters.tutor_id', 'todos')
            ->where('filters.fila', 'todos')
            ->where('filters.status', 'todos')
        );

    $this->get(route('tenant.dashboard.pap.trabalhos'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.total', 2)
            ->where('filters.instituicao_id', (string) $contexto['instituicao']->id)
            ->where('filters.curso_id', 'todos')
            ->where('filters.turma_id', 'todas')
            ->where('filters.tutor_id', 'todos')
            ->where('filters.fila', 'todos')
            ->where('filters.status', 'todos')
        );
});

it('separates items waiting for students from the review queue', function (): void {
    $contexto = criarContextoFilaPap();
    $grupoDevolvido = criarGrupoFilaPap(
        $contexto,
        'Grupo devolvido',
        'Tema com melhorias',
        TemaPapStatus::MELHORIA_SOLICITADA_TUTOR,
    );

    TrabalhoPap::create([
        'grupo_pap_id' => $grupoDevolvido->id,
        'status' => TrabalhoPapStatus::CORRECAO_TUTOR,
    ]);

    $this->actingAs($contexto['user'], 'tenant')
        ->get(route('tenant.dashboard.pap.temas', ['fila' => 'aguarda-aluno']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.total', 1)
            ->where('items.data.0.status', 'Correção solicitada — Tutor')
        );

    $this->get(route('tenant.dashboard.pap.trabalhos', ['fila' => 'aguarda-aluno']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.total', 1)
            ->where('items.data.0.status', 'Correção solicitada — Tutor')
        );
});

it('filters themes and works by class and tutor', function (): void {
    $contexto = criarContextoFilaPap();
    $grupoDaTurmaActual = criarGrupoFilaPap(
        $contexto,
        'Grupo da turma actual',
        'Tema submetido',
        TemaPapStatus::SUBMETIDO,
    );

    $outraTurma = Turma::create([
        'nome' => 'Turma PAP 2',
        'max_alunos' => 30,
        'curso_classe_turno_id' => $contexto['turma']->curso_classe_turno_id,
    ]);
    $outroContexto = $contexto;
    $outroContexto['turma'] = $outraTurma;
    $grupoDaOutraTurma = criarGrupoFilaPap(
        $outroContexto,
        'Grupo da outra turma',
        'Outro tema submetido',
        TemaPapStatus::SUBMETIDO,
    );

    TrabalhoPap::create([
        'grupo_pap_id' => $grupoDaTurmaActual->id,
        'status' => TrabalhoPapStatus::EM_ANALISE_TUTOR,
    ]);
    TrabalhoPap::create([
        'grupo_pap_id' => $grupoDaOutraTurma->id,
        'status' => TrabalhoPapStatus::EM_ANALISE_TUTOR,
    ]);

    $filtros = [
        'turma_id' => (string) $contexto['turma']->id,
        'tutor_id' => (string) $contexto['professor']->id,
    ];

    $this->actingAs($contexto['user'], 'tenant')
        ->get(route('tenant.dashboard.pap.temas', $filtros))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.turma_id', $filtros['turma_id'])
            ->where('filters.tutor_id', $filtros['tutor_id'])
            ->where('items.total', 1)
            ->where('items.data.0.nome_grupo', 'Grupo da turma actual')
        );

    $this->get(route('tenant.dashboard.pap.trabalhos', $filtros))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.turma_id', $filtros['turma_id'])
            ->where('filters.tutor_id', $filtros['tutor_id'])
            ->where('items.total', 1)
            ->where('items.data.0.nome_grupo', 'Grupo da turma actual')
        );

    $this->get(route('tenant.dashboard.pap.temas', [
        'tutor_id' => '999999',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.total', 0)
            ->where('emptyReason', 'filtros')
        );
});

it('explains when no themes or works are registered in the current context', function (): void {
    $contexto = criarContextoFilaPap();

    $this->actingAs($contexto['user'], 'tenant')
        ->get(route('tenant.dashboard.pap.temas'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.total', 0)
            ->where('emptyReason', 'sem-dados')
        );

    $this->get(route('tenant.dashboard.pap.trabalhos'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.total', 0)
            ->where('emptyReason', 'sem-dados')
        );
});

it('forbids users without PAP list permission from opening the queues', function (): void {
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
    $user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $user->assignRole(Role::findOrCreate('Professor', 'tenant'));

    $this->actingAs($user, 'tenant')
        ->get(route('tenant.dashboard.pap.temas'))
        ->assertForbidden();
});

/**
 * @return array{user: User, professor: Professor, instituicao: Instituicao, turma: Turma}
 */
function criarContextoFilaPap(): array
{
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
    $user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $professor = Professor::create(['user_id' => $user->id]);

    $user->assignRole(Role::findOrCreate('Professor', 'tenant'));
    $user->givePermissionTo(Permission::findOrCreate('grupopap.viewAny', 'tenant'));

    return compact('user', 'professor', 'instituicao', 'turma');
}

/**
 * @param  array{user: User, professor: Professor, instituicao: Instituicao, turma: Turma}  $contexto
 */
function criarGrupoFilaPap(
    array $contexto,
    string $nome,
    string $tema,
    TemaPapStatus $estado,
): GrupoPap {
    return GrupoPap::create([
        'turma_id' => $contexto['turma']->id,
        'professor_tutor_id' => $contexto['professor']->id,
        'nome_grupo' => $nome,
        'tema_grupo' => $tema,
        'status_aprovacao' => $estado,
        'status' => 'pendente',
    ]);
}
