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
        ->get(route('tenant.dashboard.pap.temas'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant/pap/filas/index')
            ->where('tipo', 'temas')
            ->where('items.total', 1)
            ->where('items.data.0.nome_grupo', 'Grupo em revisão')
            ->where('items.data.0.status', 'Em análise — Tutor')
        );

    $this->get(route('tenant.dashboard.pap.trabalhos'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant/pap/filas/index')
            ->where('tipo', 'trabalhos')
            ->where('items.total', 1)
            ->where('items.data.0.nome_grupo', 'Grupo em revisão')
            ->where('items.data.0.status', 'Em análise — Tutor')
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
