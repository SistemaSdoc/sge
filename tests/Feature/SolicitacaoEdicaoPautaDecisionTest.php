<?php

use App\Models\Central\AnoLectivo;
use App\Models\Tenant\Classe;
use App\Models\Tenant\ClasseTurnoDisciplina;
use App\Models\Tenant\Curso;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\Disciplina;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\InstituicaoCurso;
use App\Models\Tenant\Professor;
use App\Models\Tenant\SolicitacaoEdicaoPauta;
use App\Models\Tenant\Turma;
use App\Models\Tenant\TurmaDisciplinaProfessor;
use App\Models\Tenant\Turno;
use App\Models\Tenant\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function () {
    /** @var TestCase $test */
    $test = $this;
    prepareSolicitacaoDocumentoTestTenant($test);
});

afterEach(function () {
    /** @var TestCase $test */
    $test = $this;
    cleanupSolicitacaoDocumentoTestTenant($test);
});

function createSolicitacaoEdicaoPautaContext(array $attributes = []): array
{
    $instituicao = Instituicao::create([
        'nome' => 'Instituição Teste',
        'sigla' => 'IT',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $curso = Curso::create([
        'nome' => 'Curso Teste',
        'duracao_anos' => 3,
        'status' => 1,
    ]);

    $instituicaoCurso = InstituicaoCurso::create([
        'instituicao_id' => $instituicao->id,
        'curso_id' => $curso->id,
        'duracao_anos' => 3,
    ]);

    $cursoTutelado = CursoTutelado::create([
        'instituicao_curso_id' => $instituicaoCurso->id,
        'instituicao_tutora_id' => $instituicao->id,
        'tipo_tutela' => 'propria',
    ]);

    $classe = Classe::create(['nome' => '12ª']);
    $cursoClasse = CursoClasse::create([
        'curso_tutelado_id' => $cursoTutelado->id,
        'classe_id' => $classe->id,
    ]);

    $turno = Turno::create(['nome' => 'Manhã']);
    $cursoClasseTurno = CursoClasseTurno::create([
        'curso_classe_id' => $cursoClasse->id,
        'turno_id' => $turno->id,
    ]);

    $anoLectivo = AnoLectivo::create([
        'data_inicio' => now()->startOfYear(),
        'data_fim' => now()->endOfYear(),
        'activo' => true,
    ]);

    $turma = Turma::create([
        'curso_classe_turno_id' => $cursoClasseTurno->id,
        'ano_lectivo_id' => $anoLectivo->id,
        'nome' => 'Turma A',
        'max_alunos' => 30,
    ]);

    $disciplina = Disciplina::create([
        'nome' => 'Matemática',
        'sigla' => 'MAT',
    ]);

    $classeTurnoDisciplina = ClasseTurnoDisciplina::create([
        'curso_classe_turno_id' => $cursoClasseTurno->id,
        'disciplina_id' => $disciplina->id,
        'ano_lectivo_id' => $anoLectivo->id,
        'carga_horaria' => '4',
        'tem_professor' => true,
    ]);

    $professorUser = User::factory()->create([
        'instituicao_id' => $instituicao->id,
    ]);
    $professor = Professor::create([
        'user_id' => $professorUser->id,
        'especialidade' => 'Matemática',
    ]);

    $tdp = TurmaDisciplinaProfessor::create([
        'classe_turno_disciplina_id' => $classeTurnoDisciplina->id,
        'turma_id' => $turma->id,
        'professor_id' => $professor->id,
    ]);

    $solicitacao = SolicitacaoEdicaoPauta::create(array_replace([
        'turma_disciplina_professor_id' => $tdp->id,
        'periodo' => 1,
        'tipo' => 'reabertura_edicao',
        'professor_user_id' => $professorUser->id,
        'motivo' => 'Necessidade de correção',
        'status' => 'pendente',
    ], $attributes));

    $director = User::factory()->create([
        'instituicao_id' => $instituicao->id,
    ]);
    Role::findOrCreate('Director');
    $director->assignRole('Director');

    return compact('director', 'solicitacao');
}

test('a segunda decisão não altera uma solicitação já decidida', function () {
    $context = createSolicitacaoEdicaoPautaContext();

    $this->actingAs($context['director'], 'tenant')->post(
        "/dashboard/pautas/solicitacoes/{$context['solicitacao']->id}/decidir",
        [
            'decisao' => 'rejeitada',
            'observacao' => 'Primeira decisão',
        ],
    )->assertRedirect();

    $context['solicitacao']->refresh();
    $primeiraDecisao = $context['solicitacao']->only([
        'status',
        'decidido_por',
        'decidido_em',
        'observacao',
    ]);

    $this->actingAs($context['director'], 'tenant')->post(
        "/dashboard/pautas/solicitacoes/{$context['solicitacao']->id}/decidir",
        [
            'decisao' => 'aprovada',
            'observacao' => 'Segunda decisão',
            'prazo_edicao_ate' => now()->addDay()->format('Y-m-d\TH:i'),
        ],
    )->assertSessionHasErrors();

    $context['solicitacao']->refresh();

    expect($context['solicitacao']->status)->toBe('rejeitada')
        ->and($context['solicitacao']->only([
            'status',
            'decidido_por',
            'decidido_em',
            'observacao',
        ]))->toBe($primeiraDecisao);
});
