<?php

use App\Actions\Tenant\BancaJuriPap\PrepareBancaJuriPapForm;
use App\Actions\Tenant\CursoTutelado\CreateCursoTutelado;
use App\Actions\Tenant\CursoTutelado\UpdateCursoTutelado;
use App\Actions\Tenant\SolicitacaoDocumento\EncaminharCertificadosParaTutela;
use App\Enums\TutelaStatus;
use App\Http\Controllers\Tenant\ExportarPautaController;
use App\Http\Controllers\Tenant\NotificacaoController;
use App\Http\Resources\Tenant\GrupoPap\BancaResource;
use App\Http\Resources\Tenant\GrupoPap\ShowResource;
use App\Jobs\Tenant\Tutela\SincronizarAssociacaoTutela;
use App\Models\Central\AnoLectivo;
use App\Models\Central\CursoTuteladoShared;
use App\Models\Central\Tenant;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\BancaJuriPap;
use App\Models\Tenant\Candidato;
use App\Models\Tenant\Classe;
use App\Models\Tenant\Curso;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\CursoTuteladoProfessor;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Inscricao;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\InstituicaoCurso;
use App\Models\Tenant\NivelEnsino;
use App\Models\Tenant\Professor;
use App\Models\Tenant\SolicitacaoDocumento;
use App\Models\Tenant\Turma;
use App\Models\Tenant\Turno;
use App\Models\Tenant\User;
use App\Notifications\Pap\TemaSubmetidoCoordenacaoNotification;
use App\Services\Central\TenantService;
use App\Services\Tenant\AprovacaoTemaService;
use App\Services\Tenant\CrossTenantAccessService;
use App\Services\Tenant\CursoTuteladoViewService;
use App\Services\Tenant\ElegibilidadeDocumentoService;
use App\Services\Tenant\GrupoPapViewService;
use App\Services\Tenant\Pap\DocumentoPapConteudoService;
use App\Services\Tenant\Tutela\Data\InstituicaoTutoraData;
use App\Services\Tenant\Tutela\TutelaService;
use App\Services\Tenant\Tutela\TutelaTenantService;
use App\Traits\NotificaGrupoPap;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Excel;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class);

function createTenantForIsolationTest(string $id): Tenant
{
    $tenant = Tenant::create(['id' => $id, 'status' => 'active']);
    File::put(database_path($tenant->database()->getName()), '');

    Artisan::call('tenants:migrate', [
        '--tenants' => [$tenant->id],
        '--force' => true,
        '--no-interaction' => true,
    ]);

    return $tenant->refresh();
}

function createPapFixtureForIsolationTest(Tenant $tenant, string $sharedId, string $status = 'pendente'): array
{
    return $tenant->run(function () use ($sharedId, $status): array {
        $instituicao = Instituicao::create(['nome' => 'Colegio B', 'tipo' => 'colegio']);
        $curso = Curso::create(['nome' => 'Curso B', 'duracao_anos' => 3]);
        $instituicaoCurso = InstituicaoCurso::create([
            'curso_id' => $curso->id,
            'instituicao_id' => $instituicao->id,
            'duracao_anos' => 3,
        ]);
        $cursoTutelado = CursoTutelado::create([
            'instituicao_curso_id' => $instituicaoCurso->id,
            'instituicao_tutora_id' => $instituicao->id,
            'tipo_tutela' => 'externa',
            'curso_tutelado_shared_id' => $sharedId,
        ]);
        $classe = Classe::create(['nome' => '10A', 'nivel_ensino' => 'medio']);
        $nivel = NivelEnsino::create(['nome' => 'Médio']);
        $cursoClasse = CursoClasse::create([
            'curso_tutelado_id' => $cursoTutelado->id,
            'classe_id' => $classe->id,
            'nivel_ensino_id' => $nivel->id,
        ]);
        $turno = Turno::create(['nome' => 'Manhã']);
        $cursoClasseTurno = CursoClasseTurno::create([
            'curso_classe_id' => $cursoClasse->id,
            'turno_id' => $turno->id,
        ]);
        $ano = AnoLectivo::create([
            'nome' => '2026/2027',
            'data_inicio' => '2026-09-01',
            'data_fim' => '2027-07-31',
        ]);
        $user = User::create([
            'nome' => 'Professor B',
            'email' => 'professor-b@example.test',
            'password' => 'password',
            'instituicao_id' => $instituicao->id,
        ]);
        $professor = Professor::create(['user_id' => $user->id]);
        $turma = Turma::create([
            'nome' => 'A',
            'max_alunos' => 30,
            'curso_classe_turno_id' => $cursoClasseTurno->id,
            'ano_lectivo_id' => $ano->id,
        ]);
        $grupo = GrupoPap::create([
            'turma_id' => $turma->id,
            'professor_tutor_id' => $professor->id,
            'nome_grupo' => 'Grupo B',
            'tema_grupo' => 'Tema B',
            'status_aprovacao' => $status,
        ]);

        return compact('grupo', 'cursoTutelado', 'turma', 'curso');
    });
}

beforeEach(function (): void {
    Artisan::call('migrate:fresh', [
        '--database' => 'sqlite',
        '--path' => database_path('migrations'),
        '--realpath' => true,
        '--no-interaction' => true,
    ]);

    $this->tenantTutor = createTenantForIsolationTest('tenant-tutor-test');
    $this->tenantColegio = createTenantForIsolationTest('tenant-colegio-test');
    $this->vinculo = CursoTuteladoShared::create([
        'tenant_tutor_id' => $this->tenantTutor->id,
        'tenant_tutelado_id' => $this->tenantColegio->id,
        'curso_tutelado_tutelado_id' => 'curso-pendente',
        'tenant_tutor_nome' => 'Instituto A',
        'curso_nome' => 'Curso B',
        'duracao_anos' => 3,
        'status' => 'activo',
    ]);
    $this->tutor = $this->tenantTutor->run(fn (): User => User::create([
        'nome' => 'Tutor A',
        'email' => 'tutor-a@example.test',
        'password' => 'password',
    ]));
});

afterEach(function (): void {
    tenancy()->end();
    foreach ([$this->tenantTutor, $this->tenantColegio] as $tenant) {
        File::delete(database_path($tenant->database()->getName()));
    }
});

test('tutor de outro tenant nao consegue validar um vinculo que nao lhe pertence', function (): void {
    tenancy()->initialize($this->tenantColegio);
    $this->actingAs($this->tutor, 'tenant');

    $this->expectException(AuthorizationException::class);
    app(CrossTenantAccessService::class)->validarAcessoDoTutorAoColega(
        $this->tutor,
        $this->tenantColegio->id,
        $this->vinculo->id,
    );
});

test('tutor consegue validar acesso ao colegio com vinculo activo', function (): void {
    tenancy()->initialize($this->tenantTutor);
    $this->actingAs($this->tutor, 'tenant');

    $tenant = app(CrossTenantAccessService::class)->validarAcessoDoTutorAoColega(
        $this->tutor,
        $this->tenantColegio->id,
        $this->vinculo->id,
    );

    expect($tenant->id)->toBe($this->tenantColegio->id)
        ->and($this->vinculo->fresh()->status)->toBe(TutelaStatus::ACTIVO);
});

test('restores the original tenant when a cross-tenant operation fails', function (): void {
    tenancy()->initialize($this->tenantColegio);

    expect(fn () => $this->tenantTutor->runSafely(
        fn () => throw new RuntimeException('Falha simulada no tenant tutor.')
    ))->toThrow(RuntimeException::class, 'Falha simulada no tenant tutor.');

    expect(tenancy()->tenant->getTenantKey())->toBe($this->tenantColegio->id);
});

test('o colegio usa os documentos do curso tutelado da instituicao tutora quando o curso externo nao tem ficheiros locais', function (): void {
    $fixture = createPapFixtureForIsolationTest($this->tenantColegio, $this->vinculo->id, 'aprovado');
    $this->tenantColegio->run(fn () => $fixture['cursoTutelado']->update([
        'criterios_pap_path' => 'cursos-tutelados/colegio/copia-inexistente.pdf',
    ]));
    $this->vinculo->update([
        'curso_tutelado_tutelado_id' => $fixture['cursoTutelado']->id,
        'curso_id' => $fixture['curso']->id,
    ]);

    $this->tenantTutor->run(function () use ($fixture): void {
        $instituicaoTutora = Instituicao::create([
            'nome' => 'Instituto Tutor PAP',
            'tipo' => 'instituto',
        ]);
        $this->tenantTutor->forceFill(['instituicao_id' => $instituicaoTutora->id])->save();

        $instituicaoCurso = InstituicaoCurso::create([
            'curso_id' => $fixture['curso']->id,
            'instituicao_id' => $instituicaoTutora->id,
            'duracao_anos' => 3,
        ]);

        $cursoTuteladoTutor = CursoTutelado::create([
            'instituicao_curso_id' => $instituicaoCurso->id,
            'instituicao_tutora_id' => $instituicaoTutora->id,
            'tipo_tutela' => 'propria',
        ]);

        Storage::disk(config('filesystems.default'))->put('pap/criterios-pap.pdf', 'conteudo-criterios');
        Storage::disk(config('filesystems.default'))->put('pap/manual-pt.pdf', 'conteudo-manual');
        Storage::disk(config('filesystems.default'))->put('pap/estrutura-trabalho-pap.pdf', 'conteudo-estrutura');

        $cursoTuteladoTutor->update([
            'criterios_pap_path' => 'pap/criterios-pap.pdf',
            'manual_pt_path' => 'pap/manual-pt.pdf',
            'estrutura_trabalho_pap_path' => 'pap/estrutura-trabalho-pap.pdf',
        ]);
    });

    $this->tenantColegio->run(function () use ($fixture): void {
        $resource = new ShowResource($fixture['grupo']);
        $data = $resource->toArray(request());
        $conteudoDocumento = app(DocumentoPapConteudoService::class)
            ->obterConteudo($fixture['cursoTutelado'], 'criterios_pap_path');

        expect($data['criterios_pap_url'])->not->toBeNull()
            ->and($data['manual_pt_url'])->not->toBeNull()
            ->and($data['estrutura_trabalho_pap_url'])->not->toBeNull()
            ->and($conteudoDocumento)->toBe('conteudo-criterios');
    });
});

test('apenas o coordenador do curso central consegue operar no grupo remoto', function (): void {
    $fixture = createPapFixtureForIsolationTest($this->tenantColegio, $this->vinculo->id);
    $this->vinculo->update([
        'curso_tutelado_tutelado_id' => $fixture['cursoTutelado']->id,
        'curso_id' => $fixture['curso']->id,
    ]);

    $instituicaoTutora = $this->tenantTutor->run(function () use ($fixture): Instituicao {
        $instituicao = Instituicao::create([
            'nome' => 'Instituto Tutor',
            'tipo' => 'instituto',
        ]);
        $curso = InstituicaoCurso::create([
            'curso_id' => $fixture['curso']->id,
            'instituicao_id' => $instituicao->id,
            'duracao_anos' => 3,
        ]);
        $cursoTutelado = CursoTutelado::create([
            'instituicao_curso_id' => $curso->id,
            'instituicao_tutora_id' => $instituicao->id,
            'tipo_tutela' => 'propria',
        ]);
        $professor = Professor::create([
            'user_id' => $this->tutor->id,
        ]);
        CursoTuteladoProfessor::create([
            'curso_tutelado_id' => $cursoTutelado->id,
            'professor_id' => $professor->id,
            'coordenador' => true,
        ]);

        return $instituicao;
    });
    $this->tenantTutor->update(['instituicao_id' => $instituicaoTutora->id]);
    $this->tutor->update(['instituicao_id' => $instituicaoTutora->id]);

    tenancy()->initialize($this->tenantTutor);
    $this->actingAs($this->tutor, 'tenant');

    expect(app(TenantService::class)->tutorOffersCourse(
        $this->tenantTutor->id,
        $fixture['curso']->id,
    ))->toBeTrue();

    app(CrossTenantAccessService::class)->validarAcessoAoGrupoPap(
        $this->tutor,
        $this->tenantColegio,
        $fixture['grupo']->id,
        $this->vinculo->id,
    );

    expect(true)->toBeTrue();

    $outroProfessor = $this->tenantTutor->run(function () use ($instituicaoTutora): User {
        $curso = Curso::create([
            'nome' => 'Outro Curso',
            'duracao_anos' => 3,
        ]);
        $instituicaoCurso = InstituicaoCurso::create([
            'curso_id' => $curso->id,
            'instituicao_id' => $instituicaoTutora->id,
            'duracao_anos' => 3,
        ]);
        $cursoTutelado = CursoTutelado::create([
            'instituicao_curso_id' => $instituicaoCurso->id,
            'instituicao_tutora_id' => $instituicaoTutora->id,
            'tipo_tutela' => 'propria',
        ]);
        $user = User::create([
            'nome' => 'Outro Coordenador',
            'email' => 'outro-coordenador@example.test',
            'password' => 'password',
            'instituicao_id' => $instituicaoTutora->id,
        ]);
        $professor = Professor::create(['user_id' => $user->id]);
        CursoTuteladoProfessor::create([
            'curso_tutelado_id' => $cursoTutelado->id,
            'professor_id' => $professor->id,
            'coordenador' => true,
        ]);

        return $user->refresh();
    });

    $this->actingAs($outroProfessor, 'tenant');

    expect(fn (): mixed => app(CrossTenantAccessService::class)->validarAcessoAoGrupoPap(
        $outroProfessor,
        $this->tenantColegio,
        $fixture['grupo']->id,
        $this->vinculo->id,
    ))->toThrow(AuthorizationException::class);
});

test('curso externo pendente bloqueia operacoes de gestao e rejeitado permite reconfiguracao', function (): void {
    tenancy()->initialize($this->tenantColegio);

    $instituicaoColegio = Instituicao::create([
        'nome' => 'Colégio em Espera',
        'tipo' => 'colegio',
        'status' => 1,
    ]);
    $instituicaoTutora = Instituicao::create([
        'nome' => 'Instituto da Tutela',
        'tipo' => 'instituto',
        'status' => 1,
    ]);
    $curso = Curso::create(['nome' => 'Curso em Espera', 'duracao_anos' => 4]);
    $instituicaoCurso = InstituicaoCurso::create([
        'curso_id' => $curso->id,
        'instituicao_id' => $instituicaoColegio->id,
        'duracao_anos' => 4,
    ]);

    $cursoTutelado = CursoTutelado::create([
        'instituicao_curso_id' => $instituicaoCurso->id,
        'instituicao_tutora_id' => $instituicaoTutora->id,
        'tipo_tutela' => 'externa',
        'curso_tutelado_shared_id' => $this->vinculo->id,
    ]);

    $user = User::create([
        'nome' => 'Secretária do Colégio',
        'email' => 'secretaria-espera@example.test',
        'password' => 'password',
        'instituicao_id' => $instituicaoColegio->id,
    ]);

    $permissionView = Permission::create(['name' => 'curso-tutelado.view', 'guard_name' => 'tenant']);
    $permissionUpdate = Permission::create(['name' => 'curso-tutelado.update', 'guard_name' => 'tenant']);
    $role = Role::create(['name' => 'Secretaria', 'guard_name' => 'tenant']);
    $role->givePermissionTo([$permissionView, $permissionUpdate]);
    $user->assignRole($role);

    $this->vinculo->update(['status' => TutelaStatus::PENDENTE]);

    expect(Gate::forUser($user)->allows('view', $cursoTutelado))->toBeTrue()
        ->and(Gate::forUser($user)->allows('update', $cursoTutelado))->toBeFalse();

    $this->vinculo->update(['status' => TutelaStatus::REJEITADO]);

    expect(Gate::forUser($user)->allows('update', $cursoTutelado))->toBeTrue();
});

test('lista de cursos resolve para o tutor activo anterior mesmo quando o shared local aponta para um rejeitado', function (): void {
    tenancy()->initialize($this->tenantColegio);

    $instituicaoColegio = Instituicao::create([
        'nome' => 'Colégio com tutor antigo',
        'tipo' => 'colegio',
        'status' => 1,
    ]);
    $instituicaoAntiga = Instituicao::create([
        'nome' => 'Instituto Antigo',
        'tipo' => 'instituto',
        'status' => 1,
    ]);
    $instituicaoNova = Instituicao::create([
        'nome' => 'Instituto Novo',
        'tipo' => 'instituto',
        'status' => 1,
    ]);
    $curso = Curso::create(['nome' => 'Curso com troca rejeitada', 'duracao_anos' => 4]);
    $instituicaoCurso = InstituicaoCurso::create([
        'curso_id' => $curso->id,
        'instituicao_id' => $instituicaoColegio->id,
        'duracao_anos' => 4,
    ]);

    $tenantNovo = createTenantForIsolationTest('tenant-novo-tutor');

    $cursoTutelado = CursoTutelado::create([
        'instituicao_curso_id' => $instituicaoCurso->id,
        'instituicao_tutora_id' => $instituicaoNova->id,
        'tipo_tutela' => 'externa',
    ]);

    $sharedAntigo = CursoTuteladoShared::create([
        'tenant_tutor_id' => $this->tenantTutor->id,
        'tenant_tutelado_id' => $this->tenantColegio->id,
        'curso_tutelado_tutelado_id' => $cursoTutelado->id,
        'tenant_tutor_nome' => 'Instituto Antigo',
        'curso_nome' => 'Curso com troca rejeitada',
        'duracao_anos' => 4,
        'status' => TutelaStatus::ACTIVO,
    ]);

    $sharedNovo = CursoTuteladoShared::create([
        'tenant_tutor_id' => $tenantNovo->id,
        'tenant_tutelado_id' => $this->tenantColegio->id,
        'curso_tutelado_tutelado_id' => $cursoTutelado->id,
        'tenant_tutor_nome' => 'Instituto Novo',
        'curso_nome' => 'Curso com troca rejeitada',
        'duracao_anos' => 4,
        'status' => TutelaStatus::REJEITADO,
    ]);

    $cursoTutelado->forceFill([
        'curso_tutelado_shared_id' => $sharedNovo->id,
    ])->save();

    $user = User::create([
        'nome' => 'Diretor',
        'email' => 'diretor@example.test',
        'password' => 'password',
        'instituicao_id' => $instituicaoColegio->id,
    ]);

    $resultado = app(CursoTuteladoViewService::class)->index($instituicaoColegio, $user);

    expect($resultado->items())->toHaveCount(1)
        ->and($resultado->items()[0]['instituicao_tutora'])->toBe('Instituto Antigo');
});

test('pauta final usa director real da instituicao e nome do curso como area de formacao', function (): void {
    tenancy()->initialize($this->tenantColegio);

    $instituicaoColegio = Instituicao::create([
        'nome' => 'Colégio Tutorado',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $curso = Curso::create(['nome' => 'Técnico de Informática', 'duracao_anos' => 4]);
    $instituicaoCurso = InstituicaoCurso::create([
        'curso_id' => $curso->id,
        'instituicao_id' => $instituicaoColegio->id,
        'duracao_anos' => 4,
    ]);

    $director = User::create([
        'nome' => 'Ana Maria da Silva',
        'email' => 'ana-diretora@example.test',
        'password' => 'password',
        'instituicao_id' => $instituicaoColegio->id,
    ]);
    $director->assignRole('Director');

    $user = User::create([
        'nome' => 'Secretária da Escola',
        'email' => 'secretaria@example.test',
        'password' => 'password',
        'instituicao_id' => $instituicaoColegio->id,
    ]);
    $user->assignRole('Secretaria');

    $cursoTutelado = CursoTutelado::create([
        'instituicao_curso_id' => $instituicaoCurso->id,
        'instituicao_tutora_id' => $instituicaoColegio->id,
        'tipo_tutela' => 'externa',
    ]);

    $classe = Classe::create(['nome' => '11A', 'nivel_ensino' => 'medio']);
    $nivel = NivelEnsino::create(['nome' => 'Médio']);
    $cursoClasse = CursoClasse::create([
        'curso_tutelado_id' => $cursoTutelado->id,
        'classe_id' => $classe->id,
        'nivel_ensino_id' => $nivel->id,
    ]);
    $turno = Turno::create(['nome' => 'Tarde']);
    $cursoClasseTurno = CursoClasseTurno::create([
        'curso_classe_id' => $cursoClasse->id,
        'turno_id' => $turno->id,
    ]);
    $ano = AnoLectivo::create([
        'nome' => '2026/2027',
        'data_inicio' => '2026-09-01',
        'data_fim' => '2027-07-31',
    ]);
    $turma = Turma::create([
        'nome' => 'A',
        'max_alunos' => 30,
        'curso_classe_turno_id' => $cursoClasseTurno->id,
        'ano_lectivo_id' => $ano->id,
    ]);

    Excel::fake();

    app(ExportarPautaController::class)->exportarExcel(
        $cursoTutelado->id,
        $turma->id,
        new Request,
        false,
        false,
        $user,
    );

    Excel::assertDownloaded('pauta_a_final.xlsx', function ($export) use ($curso, $director): bool {
        $ref = new ReflectionClass($export);

        $directorProperty = $ref->getProperty('director');
        $directorProperty->setAccessible(true);

        $areaProperty = $ref->getProperty('areaFormacao');
        $areaProperty->setAccessible(true);

        return $directorProperty->getValue($export) === $director->nome
            && $areaProperty->getValue($export) === $curso->nome;
    });
});

test('tutora consegue exportar pauta de curso remoto atraves do shared activo', function (): void {
    tenancy()->initialize($this->tenantColegio);

    $instituicaoColegio = Instituicao::create([
        'nome' => 'Colégio Tutorado',
        'tipo' => 'colegio',
        'status' => 1,
    ]);
    $curso = Curso::create(['nome' => 'Curso Remoto', 'duracao_anos' => 4]);
    $instituicaoCurso = InstituicaoCurso::create([
        'curso_id' => $curso->id,
        'instituicao_id' => $instituicaoColegio->id,
        'duracao_anos' => 4,
    ]);
    $cursoTutelado = CursoTutelado::create([
        'instituicao_curso_id' => $instituicaoCurso->id,
        'instituicao_tutora_id' => $instituicaoColegio->id,
        'tipo_tutela' => 'externa',
        'curso_tutelado_shared_id' => $this->vinculo->id,
    ]);
    $this->vinculo->update(['curso_tutelado_tutelado_id' => $cursoTutelado->id]);
    $classe = Classe::create(['nome' => '11A', 'nivel_ensino' => 'medio']);
    $nivel = NivelEnsino::create(['nome' => 'Médio']);
    $cursoClasse = CursoClasse::create([
        'curso_tutelado_id' => $cursoTutelado->id,
        'classe_id' => $classe->id,
        'nivel_ensino_id' => $nivel->id,
    ]);
    $turno = Turno::create(['nome' => 'Tarde']);
    $cursoClasseTurno = CursoClasseTurno::create([
        'curso_classe_id' => $cursoClasse->id,
        'turno_id' => $turno->id,
    ]);
    $ano = AnoLectivo::create([
        'nome' => '2026/2027',
        'data_inicio' => '2026-09-01',
        'data_fim' => '2027-07-31',
    ]);
    $turma = Turma::create([
        'nome' => 'A',
        'max_alunos' => 30,
        'curso_classe_turno_id' => $cursoClasseTurno->id,
        'ano_lectivo_id' => $ano->id,
    ]);

    tenancy()->initialize($this->tenantTutor);

    Permission::create(['name' => 'pautas.view', 'guard_name' => 'tenant']);
    $role = Role::create(['name' => 'Tutor', 'guard_name' => 'tenant']);
    $role->givePermissionTo('pautas.view');
    $this->tutor->assignRole($role);
    $this->actingAs($this->tutor, 'tenant');

    $response = app(ExportarPautaController::class)->exportarExcel(
        $cursoTutelado->id,
        $turma->id,
        new Request(['periodo' => '1']),
        true,
        false,
        $this->tutor,
    );

    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('Content-Type'))->toContain('text/csv');
});

test('solicitacao pendente bloqueia criacao de turno, turma e disciplina na gestao da classe', function (): void {
    tenancy()->initialize($this->tenantColegio);

    $instituicaoColegio = Instituicao::create([
        'nome' => 'Colégio com Tutela Pendente',
        'tipo' => 'colegio',
        'status' => 1,
    ]);
    $instituicaoTutora = Instituicao::create([
        'nome' => 'Instituto da Tutela',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $curso = Curso::create(['nome' => 'Curso em Gestão', 'duracao_anos' => 4]);
    $instituicaoCurso = InstituicaoCurso::create([
        'curso_id' => $curso->id,
        'instituicao_id' => $instituicaoColegio->id,
        'duracao_anos' => 4,
    ]);

    $cursoTutelado = CursoTutelado::create([
        'instituicao_curso_id' => $instituicaoCurso->id,
        'instituicao_tutora_id' => $instituicaoTutora->id,
        'tipo_tutela' => 'externa',
        'curso_tutelado_shared_id' => $this->vinculo->id,
    ]);

    $nivel = NivelEnsino::create(['nome' => 'Médio']);
    $classe = Classe::create(['nome' => '10A', 'nivel_ensino' => 'medio']);
    $cursoClasse = CursoClasse::create([
        'classe_id' => $classe->id,
        'curso_tutelado_id' => $cursoTutelado->id,
        'nivel_ensino_id' => $nivel->id,
    ]);

    $user = User::create([
        'nome' => 'Gestor do Colégio',
        'email' => 'gestor-tutela-pendente@example.test',
        'password' => 'password',
        'instituicao_id' => $instituicaoColegio->id,
    ]);

    Permission::create(['name' => 'curso-tutelado.update', 'guard_name' => 'tenant']);
    Permission::create(['name' => 'cursoclasseturno.create', 'guard_name' => 'tenant']);
    Permission::create(['name' => 'classeturnodisciplina.create', 'guard_name' => 'tenant']);
    Permission::create(['name' => 'turmas.create', 'guard_name' => 'tenant']);

    $role = Role::create(['name' => 'Gestor Curso', 'guard_name' => 'tenant']);
    $role->givePermissionTo([
        'curso-tutelado.update',
        'cursoclasseturno.create',
        'classeturnodisciplina.create',
        'turmas.create',
    ]);
    $user->assignRole($role);

    $this->vinculo->update(['status' => TutelaStatus::PENDENTE]);

    expect(Gate::forUser($user)->allows('update', $cursoTutelado))->toBeFalse()
        ->and(Gate::forUser($user)->allows('create', CursoClasseTurno::class))->toBeTrue();
});

test('reenvia a solicitacao quando o curso externo foi rejeitado e o tutor permanece o mesmo', function (): void {
    tenancy()->initialize($this->tenantColegio);

    $instituicaoTutora = $this->tenantTutor->run(fn (): Instituicao => Instituicao::create([
        'nome' => 'Instituto Reaberto',
        'tipo' => 'instituto',
        'status' => 1,
    ]));
    $this->tenantTutor->update(['instituicao_id' => $instituicaoTutora->id]);

    $instituicaoColegio = Instituicao::create([
        'nome' => 'Colégio Reaberto',
        'tipo' => 'colegio',
        'status' => 1,
    ]);
    $curso = Curso::create(['nome' => 'Curso Reaberto', 'duracao_anos' => 4]);
    $instituicaoCurso = InstituicaoCurso::create([
        'curso_id' => $curso->id,
        'instituicao_id' => $instituicaoColegio->id,
        'duracao_anos' => 4,
    ]);

    $cursoTutelado = CursoTutelado::create([
        'instituicao_curso_id' => $instituicaoCurso->id,
        'instituicao_tutora_id' => null,
        'tipo_tutela' => 'externa',
        'curso_tutelado_shared_id' => $this->vinculo->id,
    ]);

    $this->vinculo->update(['status' => TutelaStatus::REJEITADO]);

    app(UpdateCursoTutelado::class)->handle(
        $instituicaoColegio,
        $cursoTutelado,
        [
            'tenant_tutor_id' => (string) $this->tenantTutor->getTenantKey(),
            'duracao_anos' => 4,
            'classes' => [],
        ],
    );

    expect($this->vinculo->fresh()->status)->toBe(TutelaStatus::PENDENTE);
});

test('nao permite associar um vinculo a partir do tenant errado', function (): void {
    $fixture = createPapFixtureForIsolationTest($this->tenantColegio, $this->vinculo->id);

    tenancy()->initialize($this->tenantTutor);

    expect(fn (): mixed => app(TutelaTenantService::class)->associarTutelaExterna(
        $fixture['cursoTutelado'],
        $this->vinculo,
    ))->toThrow(LogicException::class, 'não pertence ao tenant actual');
});

test('tutor nao consegue validar acesso depois de encerrar o vinculo', function (): void {
    $this->vinculo->update(['status' => 'encerrado']);
    tenancy()->initialize($this->tenantTutor);
    $this->actingAs($this->tutor, 'tenant');

    $this->expectException(AuthorizationException::class);
    app(CrossTenantAccessService::class)->validarAcessoDoTutorAoColega(
        $this->tutor,
        $this->tenantColegio->id,
        $this->vinculo->id,
    );
});

test('aprovacao externa grava o actor no historico do colegio', function (): void {
    $fixture = createPapFixtureForIsolationTest($this->tenantColegio, $this->vinculo->id);
    $this->vinculo->update(['curso_tutelado_tutelado_id' => $fixture['cursoTutelado']->id]);
    tenancy()->initialize($this->tenantColegio);

    expect(app(AprovacaoTemaService::class)->aprovar(
        $fixture['grupo'],
        $this->tutor,
        'Aprovado pelo instituto.',
        $this->tenantTutor->id,
    ))->toBeTrue();

    $historico = $fixture['grupo']->historicoAprovacao()->first();
    expect($historico->utilizador_id)->toBeNull()
        ->and($historico->utilizador_externo_id)->toBe($this->tutor->id)
        ->and($historico->utilizador_externo_tenant_id)->toBe($this->tenantTutor->id)
        ->and($historico->utilizador_nome)->toBe($this->tutor->nome);
});

test('solicitacao de tutela grava a notificacao no tenant tutor', function (): void {
    $tenantTutorAdmin = $this->tenantTutor->run(function (): User {
        $instituicao = Instituicao::create(['nome' => 'Instituto Tutor', 'tipo' => 'instituto']);

        return User::create([
            'nome' => 'Administrador Tutor',
            'email' => 'sem-email',
            'instituicao_id' => $instituicao->id,
        ]);
    });
    $this->tenantTutor->update(['admin_user_id' => $tenantTutorAdmin->id]);

    $colegioInstituicaoId = $this->tenantColegio->run(function (): string {
        $instituicao = Instituicao::create(['nome' => 'Colégio Tutelado', 'tipo' => 'colegio']);
        $curso = Curso::create(['nome' => 'Contabilidade', 'duracao_anos' => 4]);
        $instituicaoCurso = InstituicaoCurso::create([
            'instituicao_id' => $instituicao->id,
            'curso_id' => $curso->id,
            'duracao_anos' => 4,
        ]);

        $instituicaoCurso->cursoTutelado()->create([
            'tipo_tutela' => 'externa',
        ]);

        return $instituicao->id;
    });
    $this->tenantColegio->update(['instituicao_id' => $colegioInstituicaoId]);

    $cursoTutelado = $this->tenantColegio->run(
        fn (): CursoTutelado => CursoTutelado::latest()->firstOrFail()
    );

    tenancy()->initialize($this->tenantColegio);

    $instituicaoTutora = $this->tenantTutor->run(
        fn (): Instituicao => Instituicao::findOrFail($tenantTutorAdmin->instituicao_id)
    );

    app(TutelaService::class)->publicarEAssociarCurso(
        $cursoTutelado,
        new InstituicaoTutoraData($this->tenantTutor, $instituicaoTutora),
    );

    $notificationCount = $this->tenantTutor->run(
        fn (): int => User::findOrFail($tenantTutorAdmin->id)->notifications()->count()
    );

    expect($notificationCount)->toBe(1);
});

test('troca de tutela notifica o tutor antigo primeiro e depois o novo apos aprovacao', function (): void {
    $instituicaoTutorAntigo = $this->tenantTutor->run(function (): Instituicao {
        return Instituicao::create([
            'nome' => 'Instituto Tutor Antigo',
            'tipo' => 'instituto',
            'status' => 1,
        ]);
    });
    $adminTutorAntigo = $this->tenantTutor->run(function () use ($instituicaoTutorAntigo): User {
        return User::create([
            'nome' => 'Administrador Antigo',
            'email' => 'admin-antigo@example.test',
            'password' => 'password',
            'instituicao_id' => $instituicaoTutorAntigo->id,
        ]);
    });
    $this->tenantTutor->update([
        'instituicao_id' => $instituicaoTutorAntigo->id,
        'admin_user_id' => $adminTutorAntigo->id,
    ]);

    $tenantNovoTutor = createTenantForIsolationTest('tenant-tutor-novo-test');
    $instituicaoTutorNovo = $tenantNovoTutor->run(function (): Instituicao {
        return Instituicao::create([
            'nome' => 'Instituto Tutor Novo',
            'tipo' => 'instituto',
            'status' => 1,
        ]);
    });
    $adminTutorNovo = $tenantNovoTutor->run(function () use ($instituicaoTutorNovo): User {
        return User::create([
            'nome' => 'Administrador Novo',
            'email' => 'admin-novo@example.test',
            'password' => 'password',
            'instituicao_id' => $instituicaoTutorNovo->id,
        ]);
    });
    $tenantNovoTutor->update([
        'instituicao_id' => $instituicaoTutorNovo->id,
        'admin_user_id' => $adminTutorNovo->id,
    ]);

    $instituicaoColegio = $this->tenantColegio->run(function (): Instituicao {
        return Instituicao::create([
            'nome' => 'Colégio Flow',
            'tipo' => 'colegio',
            'status' => 1,
        ]);
    });
    $this->tenantColegio->update(['instituicao_id' => $instituicaoColegio->id]);

    tenancy()->initialize($this->tenantColegio);

    $classe = Classe::create(['nome' => '12A', 'nivel_ensino' => 'medio']);
    $nivel = NivelEnsino::create(['nome' => 'Médio']);

    $cursoTutelado = app(CreateCursoTutelado::class)->handle($instituicaoColegio, [
        'nome' => 'Curso Troca',
        'duracao_anos' => 4,
        'nivel_ensino_id' => $nivel->id,
        'classe_ids' => [$classe->id],
        'tenant_tutor_id' => $this->tenantTutor->id,
    ]);

    $sharedInicial = $cursoTutelado->fresh()->cursoTuteladoShared;
    $sharedInicial->update(['status' => TutelaStatus::ACTIVO]);

    app(UpdateCursoTutelado::class)->handle($instituicaoColegio, $cursoTutelado->fresh(), [
        'nome' => 'Curso Troca',
        'duracao_anos' => 4,
        'classes' => [$classe->id],
        'nivel_ensino_id' => $nivel->id,
        'tenant_tutor_id' => $tenantNovoTutor->id,
    ]);

    $sharedTroca = $cursoTutelado->fresh()->cursoTuteladoShared;

    expect($sharedTroca->status)->toBe(TutelaStatus::PENDENTE)
        ->and($this->tenantTutor->run(fn (): int => User::findOrFail($adminTutorAntigo->id)->notifications()->where('data->tipo', 'troca_tutela')->count()))->toBe(1)
        ->and($tenantNovoTutor->run(fn (): int => User::findOrFail($adminTutorNovo->id)->notifications()->where('data->tipo', 'solicitacao_tutela')->count()))->toBe(0);

    $notificationOld = $this->tenantTutor->run(fn () => User::findOrFail($adminTutorAntigo->id)->notifications()->where('data->tipo', 'troca_tutela')->first());

    $request = new Request;
    $request->setUser($this->tenantTutor->run(fn () => User::findOrFail($adminTutorAntigo->id)));

    app(NotificacaoController::class)->aprovarTutela($request, $notificationOld->id);

    expect($sharedTroca->fresh()->status)->toBe(TutelaStatus::ACTIVO)
        ->and($tenantNovoTutor->run(fn (): int => User::findOrFail($adminTutorNovo->id)->notifications()->where('data->tipo', 'solicitacao_tutela')->count()))->toBe(1);
});

test('edicao de tutela propria para externa envia solicitacao ao instituto escolhido', function (): void {
    $instituicaoTutor = $this->tenantTutor->run(function (): Instituicao {
        return Instituicao::create([
            'nome' => 'Instituto Tutor Editar',
            'tipo' => 'instituto',
            'status' => 1,
        ]);
    });
    $adminTutor = $this->tenantTutor->run(function () use ($instituicaoTutor): User {
        return User::create([
            'nome' => 'Administrador Tutor Editar',
            'email' => 'admin-editar@example.test',
            'password' => 'password',
            'instituicao_id' => $instituicaoTutor->id,
        ]);
    });
    $this->tenantTutor->update([
        'instituicao_id' => $instituicaoTutor->id,
        'admin_user_id' => $adminTutor->id,
    ]);

    $instituicaoColegio = $this->tenantColegio->run(function (): Instituicao {
        return Instituicao::create([
            'nome' => 'Colégio Editar',
            'tipo' => 'colegio',
            'status' => 1,
        ]);
    });
    $this->tenantColegio->update(['instituicao_id' => $instituicaoColegio->id]);

    tenancy()->initialize($this->tenantColegio);

    $classe = Classe::create(['nome' => '11A', 'nivel_ensino' => 'medio']);
    $nivel = NivelEnsino::create(['nome' => 'Médio']);

    $cursoTutelado = app(CreateCursoTutelado::class)->handle($instituicaoColegio, [
        'nome' => 'Curso Editar Propria',
        'duracao_anos' => 4,
        'nivel_ensino_id' => $nivel->id,
        'classe_ids' => [$classe->id],
        'tenant_tutor_id' => null,
    ]);

    expect($cursoTutelado->tipo_tutela)->toBe('propria')
        ->and($cursoTutelado->curso_tutelado_shared_id)->toBeNull();

    app(UpdateCursoTutelado::class)->handle($instituicaoColegio, $cursoTutelado->fresh(), [
        'nome' => 'Curso Editar Propria',
        'duracao_anos' => 4,
        'classes' => [$classe->id],
        'nivel_ensino_id' => $nivel->id,
        'tenant_tutor_id' => $this->tenantTutor->id,
    ]);

    $cursoAtualizado = $cursoTutelado->fresh();
    $shared = $cursoAtualizado->cursoTuteladoShared;

    expect($cursoAtualizado->tipo_tutela)->toBe('externa')
        ->and($shared)->not->toBeNull()
        ->and($shared->status)->toBe(TutelaStatus::PENDENTE)
        ->and($this->tenantTutor->run(fn (): int => User::findOrFail($adminTutor->id)->notifications()->where('data->tipo', 'solicitacao_tutela')->count()))->toBe(1);
});

test('rejeicao de troca de tutela marca pedido como rejeitado e restaura tutor anterior', function (): void {
    $instituicaoTutorAntigo = $this->tenantTutor->run(function (): Instituicao {
        return Instituicao::create([
            'nome' => 'Instituto Tutor Antigo Rejeicao',
            'tipo' => 'instituto',
            'status' => 1,
        ]);
    });
    $adminTutorAntigo = $this->tenantTutor->run(function () use ($instituicaoTutorAntigo): User {
        return User::create([
            'nome' => 'Administrador Antigo Rejeicao',
            'email' => 'admin-antigo-rejeicao@example.test',
            'password' => 'password',
            'instituicao_id' => $instituicaoTutorAntigo->id,
        ]);
    });
    $this->tenantTutor->update([
        'instituicao_id' => $instituicaoTutorAntigo->id,
        'admin_user_id' => $adminTutorAntigo->id,
    ]);

    $tenantNovoTutor = createTenantForIsolationTest('tenant-tutor-novo-rejeicao-test');
    $instituicaoTutorNovo = $tenantNovoTutor->run(function (): Instituicao {
        return Instituicao::create([
            'nome' => 'Instituto Tutor Novo Rejeicao',
            'tipo' => 'instituto',
            'status' => 1,
        ]);
    });
    $adminTutorNovo = $tenantNovoTutor->run(function () use ($instituicaoTutorNovo): User {
        return User::create([
            'nome' => 'Administrador Novo Rejeicao',
            'email' => 'admin-novo-rejeicao@example.test',
            'password' => 'password',
            'instituicao_id' => $instituicaoTutorNovo->id,
        ]);
    });
    $tenantNovoTutor->update([
        'instituicao_id' => $instituicaoTutorNovo->id,
        'admin_user_id' => $adminTutorNovo->id,
    ]);

    $instituicaoColegio = $this->tenantColegio->run(function (): Instituicao {
        return Instituicao::create([
            'nome' => 'Colégio Rejeição',
            'tipo' => 'colegio',
            'status' => 1,
        ]);
    });
    $this->tenantColegio->update(['instituicao_id' => $instituicaoColegio->id]);

    tenancy()->initialize($this->tenantColegio);

    $classe = Classe::create(['nome' => '12B', 'nivel_ensino' => 'medio']);
    $nivel = NivelEnsino::create(['nome' => 'Médio']);

    $cursoTutelado = app(CreateCursoTutelado::class)->handle($instituicaoColegio, [
        'nome' => 'Curso Rejeicao',
        'duracao_anos' => 4,
        'nivel_ensino_id' => $nivel->id,
        'classe_ids' => [$classe->id],
        'tenant_tutor_id' => $this->tenantTutor->id,
    ]);

    $sharedInicial = $cursoTutelado->fresh()->cursoTuteladoShared;
    $sharedInicial->update(['status' => TutelaStatus::ACTIVO]);

    app(UpdateCursoTutelado::class)->handle($instituicaoColegio, $cursoTutelado->fresh(), [
        'nome' => 'Curso Rejeicao',
        'duracao_anos' => 4,
        'classes' => [$classe->id],
        'nivel_ensino_id' => $nivel->id,
        'tenant_tutor_id' => $tenantNovoTutor->id,
    ]);

    $sharedTroca = $cursoTutelado->fresh()->cursoTuteladoShared;
    expect($sharedTroca->status)->toBe(TutelaStatus::PENDENTE)
        ->and($sharedTroca->tenant_tutor_id)->toBe($tenantNovoTutor->id);

    $notificationOld = $this->tenantTutor->run(fn () => User::findOrFail($adminTutorAntigo->id)->notifications()->where('data->tipo', 'troca_tutela')->first());

    $request = new Request;
    $request->setUser($this->tenantTutor->run(fn () => User::findOrFail($adminTutorAntigo->id)));

    app(NotificacaoController::class)->rejeitarTutela($request, $notificationOld->id);

    expect($sharedTroca->fresh()->status)->toBe(TutelaStatus::REJEITADO)
        ->and($sharedTroca->fresh()->tenant_tutor_id)->toBe($this->tenantTutor->id)
        ->and($cursoTutelado->fresh()->tipo_tutela)->toBe('externa');
});

test('fluxo end-to-end de tutela publica, aprova e converte para propria', function (): void {
    $instituicaoTutor = $this->tenantTutor->run(function (): Instituicao {
        return Instituicao::create([
            'nome' => 'Instituto Tutor Flow',
            'tipo' => 'instituto',
            'status' => 1,
        ]);
    });
    $adminTutor = $this->tenantTutor->run(function () use ($instituicaoTutor): User {
        return User::create([
            'nome' => 'Administrador Tutor Flow',
            'email' => 'admin-flow@example.test',
            'password' => 'password',
            'instituicao_id' => $instituicaoTutor->id,
        ]);
    });
    $this->tenantTutor->update([
        'instituicao_id' => $instituicaoTutor->id,
        'admin_user_id' => $adminTutor->id,
    ]);

    $instituicaoColegio = $this->tenantColegio->run(function (): Instituicao {
        return Instituicao::create([
            'nome' => 'Colégio Flow',
            'tipo' => 'colegio',
            'status' => 1,
        ]);
    });
    $this->tenantColegio->update(['instituicao_id' => $instituicaoColegio->id]);

    tenancy()->initialize($this->tenantColegio);

    $classe = Classe::create(['nome' => '12A', 'nivel_ensino' => 'medio']);
    $nivel = NivelEnsino::create(['nome' => 'Médio']);

    $cursoTutelado = app(CreateCursoTutelado::class)->handle($instituicaoColegio, [
        'nome' => 'Curso Flow',
        'duracao_anos' => 4,
        'nivel_ensino_id' => $nivel->id,
        'classe_ids' => [$classe->id],
        'tenant_tutor_id' => $this->tenantTutor->id,
    ]);

    $shared = CursoTuteladoShared::on(config('tenancy.database.central_connection', config('database.default')))
        ->findOrFail($cursoTutelado->curso_tutelado_shared_id);

    expect($cursoTutelado->tipo_tutela)->toBe('externa')
        ->and($cursoTutelado->curso_tutelado_shared_id)->not->toBeNull()
        ->and($shared->status)->toBe(TutelaStatus::PENDENTE)
        ->and($this->tenantTutor->run(fn (): int => User::findOrFail($adminTutor->id)->notifications()->count()))->toBe(1);

    $shared->update(['status' => TutelaStatus::ACTIVO]);

    app(UpdateCursoTutelado::class)->handle($instituicaoColegio, $cursoTutelado->fresh(), [
        'duracao_anos' => 4,
        'classes' => [$classe->id],
        'tenant_tutor_id' => null,
    ]);

    expect($cursoTutelado->fresh()->tipo_tutela)->toBe('propria')
        ->and($cursoTutelado->fresh()->instituicao_tutora_id)->toBe($instituicaoColegio->id)
        ->and($cursoTutelado->fresh()->curso_tutelado_shared_id)->toBeNull();
});

test('lista cursos tutelados de instituto tutor mescla cursos locais e remotos sem quebrar merge', function (): void {
    tenancy()->initialize($this->tenantTutor);

    $instituicaoTutor = $this->tenantTutor->run(function (): Instituicao {
        return Instituicao::create([
            'nome' => 'Instituto Tutor',
            'tipo' => 'instituto',
            'email' => 'tutor@example.test',
            'telefone' => '+244 912 345 678',
            'provincia' => 'Luanda',
            'endereco' => 'Rua do Instituto',
            'status' => 1,
            'descricao' => 'Instituto tutor',
        ]);
    });

    $user = $this->tenantTutor->run(function () use ($instituicaoTutor): User {
        return User::create([
            'nome' => 'Tutor',
            'email' => 'admin-tutor@example.test',
            'password' => 'password',
            'instituicao_id' => $instituicaoTutor->id,
        ]);
    });

    $localCurso = $this->tenantTutor->run(function () use ($instituicaoTutor): CursoTutelado {
        $curso = Curso::create(['nome' => 'Curso Local', 'duracao_anos' => 3]);
        $instituicaoCurso = InstituicaoCurso::create([
            'curso_id' => $curso->id,
            'instituicao_id' => $instituicaoTutor->id,
            'duracao_anos' => 3,
        ]);

        return CursoTutelado::create([
            'instituicao_curso_id' => $instituicaoCurso->id,
            'instituicao_tutora_id' => $instituicaoTutor->id,
        ]);
    });

    $remoteCurso = $this->tenantColegio->run(function (): CursoTutelado {
        $curso = Curso::create(['nome' => 'Curso Remoto', 'duracao_anos' => 4]);
        $instituicao = Instituicao::create([
            'nome' => 'Colégio Remoto',
            'tipo' => 'colegio',
            'email' => 'colegio@example.test',
            'telefone' => '+244 922 345 678',
            'provincia' => 'Luanda',
            'endereco' => 'Rua do Colégio',
            'status' => 1,
            'descricao' => 'Colégio remoto',
        ]);
        $instituicaoCurso = InstituicaoCurso::create([
            'curso_id' => $curso->id,
            'instituicao_id' => $instituicao->id,
            'duracao_anos' => 4,
        ]);

        return CursoTutelado::create([
            'instituicao_curso_id' => $instituicaoCurso->id,
            'instituicao_tutora_id' => $instituicao->id,
            'tipo_tutela' => 'externa',
        ]);
    });

    $shared = CursoTuteladoShared::create([
        'tenant_tutor_id' => $this->tenantTutor->id,
        'tenant_tutelado_id' => $this->tenantColegio->id,
        'curso_tutelado_tutelado_id' => $remoteCurso->getKey(),
        'tenant_tutor_nome' => 'Instituto Tutor',
        'curso_nome' => 'Curso Remoto',
        'duracao_anos' => 4,
        'status' => 'activo',
    ]);

    $user->setRelation('instituicao', $instituicaoTutor);
    $result = app(GrupoPapViewService::class)->tutoredCourses($user);

    expect($result->pluck('nome')->all())
        ->toContain('Curso Local')
        ->toContain('Curso Remoto')
        ->and($result->pluck('id')->all())->toContain((string) $localCurso->getKey())
        ->and($result->pluck('id')->all())->toContain((string) $remoteCurso->getKey());
});

test('banca de tutela externa usa professores principais do curso tutor e apresenta jurados externos', function (): void {
    $fixture = createPapFixtureForIsolationTest($this->tenantColegio, $this->vinculo->id);

    $this->vinculo->update([
        'curso_tutelado_tutelado_id' => $fixture['cursoTutelado']->id,
        'curso_id' => $fixture['curso']->id,
    ]);

    $tutorData = $this->tenantTutor->run(function () use ($fixture): array {
        $instituicao = Instituicao::create(['nome' => 'Instituto Tutor Banca', 'tipo' => 'instituto']);
        $instituicaoCurso = InstituicaoCurso::create([
            'curso_id' => $fixture['curso']->id,
            'instituicao_id' => $instituicao->id,
            'duracao_anos' => 3,
        ]);
        $cursoTutelado = CursoTutelado::create([
            'instituicao_curso_id' => $instituicaoCurso->id,
            'instituicao_tutora_id' => $instituicao->id,
            'tipo_tutela' => 'propria',
        ]);

        $principalUser = User::create([
            'nome' => 'Professor Principal Tutor',
            'email' => 'principal-tutor@example.test',
            'password' => 'password',
        ]);
        $principal = Professor::create(['user_id' => $principalUser->id]);
        $cursoTutelado->professores()->attach($principal->id, ['tipo' => 'principal', 'coordenador' => false]);

        $secundarioUser = User::create([
            'nome' => 'Professor Secundário Tutor',
            'email' => 'secundario-tutor@example.test',
            'password' => 'password',
        ]);
        $secundario = Professor::create(['user_id' => $secundarioUser->id]);
        $cursoTutelado->professores()->attach($secundario->id, ['tipo' => 'secundario', 'coordenador' => false]);

        return ['principal' => $principal, 'cursoTutelado' => $cursoTutelado];
    });

    tenancy()->initialize($this->tenantColegio);
    $cursoTuteladoColegio = $fixture['cursoTutelado']->fresh();
    $professorLocal = Professor::create([
        'user_id' => User::create([
            'nome' => 'Professor do Colégio',
            'email' => 'professor-colegio@example.test',
            'password' => 'password',
        ])->id,
    ]);
    $cursoTuteladoColegio->professores()->attach($professorLocal->id, ['tipo' => 'principal', 'coordenador' => false]);

    $professores = app(PrepareBancaJuriPapForm::class)->handle(
        $fixture['turma'],
        $cursoTuteladoColegio,
        $fixture['grupo'],
    )['professores'];

    $banca = BancaJuriPap::create([
        'grupo_pap_id' => $fixture['grupo']->id,
        'professor_externo_id' => $tutorData['principal']->id,
        'professor_externo_tenant_id' => $this->tenantTutor->id,
        'funcao' => 'Presidente',
    ]);
    $bancaData = (new BancaResource($banca))->toArray(request());

    expect($professores->pluck('id')->all())->toBe([
        $tutorData['principal']->id,
        $fixture['grupo']->professor_tutor_id,
    ])
        ->and($professores->pluck('nome')->all())->toBe([
            'Professor Principal Tutor',
            'Professor B',
        ])
        ->and($professores->pluck('tenant_id')->all())->toBe([$this->tenantTutor->id, null])
        ->and($bancaData['professor_id'])->toBe($tutorData['principal']->id)
        ->and($bancaData['nome'])->toBe('Professor Principal Tutor')
        ->and($bancaData['email'])->toBe('principal-tutor@example.test')
        ->and($bancaData['can_view'])->toBeFalse();
});

test('publicarEAssociar nao perde o contexto da conexao do tenant', function (): void {
    $tutorData = $this->tenantTutor->run(function (): array {
        $instituicao = Instituicao::create(['nome' => 'Instituto Tutor', 'tipo' => 'instituto']);
        $admin = User::create([
            'nome' => 'Administrador Tutor',
            'email' => 'sem-email',
            'instituicao_id' => $instituicao->id,
        ]);

        return ['instituicao_id' => $instituicao->id, 'admin' => $admin];
    });
    $this->tenantTutor->update([
        'instituicao_id' => $tutorData['instituicao_id'],
        'admin_user_id' => $tutorData['admin']->id,
    ]);

    $colegioData = $this->tenantColegio->run(function (): array {
        $instituicao = Instituicao::create(['nome' => 'Colégio Tutelado', 'tipo' => 'colegio']);
        $classe = Classe::create(['nome' => '10A', 'nivel_ensino' => 'medio']);
        $nivel = NivelEnsino::create(['nome' => 'Médio']);

        return [
            'instituicao' => $instituicao,
            'classe_id' => $classe->id,
            'nivel_ensino_id' => $nivel->id,
        ];
    });
    $this->tenantColegio->update(['instituicao_id' => $colegioData['instituicao']->id]);

    tenancy()->initialize($this->tenantColegio);

    $cursoTutelado = app(CreateCursoTutelado::class)->handle(
        $colegioData['instituicao'],
        [
            'nome' => 'Contabilidade',
            'duracao_anos' => 4,
            'nivel_ensino_id' => $colegioData['nivel_ensino_id'],
            'classe_ids' => [$colegioData['classe_id']],
            'tenant_tutor_id' => $this->tenantTutor->id,
        ],
    );

    $shared = CursoTuteladoShared::findOrFail($cursoTutelado->curso_tutelado_shared_id);
    expect(DB::connection()->getName())->toBe('tenant')
        ->and(tenancy()->tenant->getTenantKey())->toBe($this->tenantColegio->id)
        ->and($cursoTutelado->fresh()->curso_tutelado_shared_id)->toBe($shared->id)
        ->and($shared->tenant_tutelado_id)->toBe($this->tenantColegio->id)
        ->and($shared->tenant_tutor_id)->toBe($this->tenantTutor->id)
        ->and($this->tenantTutor->run(
            fn (): int => User::findOrFail($tutorData['admin']->id)->notifications()->count()
        ))->toBe(1);

    $cursoTutelado->update(['curso_tutelado_shared_id' => null]);

    (new SincronizarAssociacaoTutela(
        tenantTuteladoId: $this->tenantColegio->id,
        cursoTuteladoId: $cursoTutelado->id,
        sharedId: $shared->id,
    ))->handle(app(TutelaTenantService::class));

    expect($cursoTutelado->fresh()->curso_tutelado_shared_id)->toBe($shared->id);
});

test('a submissao PAP remota notifica membros do grupo disciplinar do instituto tutor', function (): void {
    $fixture = createPapFixtureForIsolationTest($this->tenantColegio, $this->vinculo->id);
    $this->vinculo->update([
        'curso_tutelado_tutelado_id' => $fixture['cursoTutelado']->id,
        'curso_id' => $fixture['curso']->id,
    ]);

    $tutorData = $this->tenantTutor->run(function () use ($fixture): array {
        $instituicao = Instituicao::create([
            'nome' => 'Instituto Tutor PAP',
            'tipo' => 'instituto',
        ]);
        $instituicaoCurso = InstituicaoCurso::create([
            'curso_id' => $fixture['curso']->id,
            'instituicao_id' => $instituicao->id,
            'duracao_anos' => 3,
        ]);
        $cursoTutelado = CursoTutelado::create([
            'instituicao_curso_id' => $instituicaoCurso->id,
            'instituicao_tutora_id' => $instituicao->id,
            'tipo_tutela' => 'propria',
        ]);
        $coordenador = User::create([
            'nome' => 'Coordenadora do Curso',
            'email' => 'coordenadora@example.test',
            'password' => 'password',
            'instituicao_id' => $instituicao->id,
        ]);
        $professor = Professor::create(['user_id' => $coordenador->id]);
        $cursoTutelado->professores()->attach($professor->id, ['coordenador' => true]);

        $membro = User::create([
            'nome' => 'Membro Disciplinar',
            'email' => 'membro-disciplinar@example.test',
            'password' => 'password',
            'instituicao_id' => $instituicao->id,
        ]);
        $membro->assignRole(Role::findOrCreate(
            'Membro do Grupo Disciplinar',
            'tenant',
        ));

        return ['coordenador' => $coordenador, 'membro' => $membro];
    });

    Notification::fake();

    $notificador = new class
    {
        use NotificaGrupoPap;

        public function enviar(GrupoPap $grupoPap): void
        {
            $this->notificarCoordenadoresDoFluxo(
                $grupoPap,
                new TemaSubmetidoCoordenacaoNotification($grupoPap),
            );
        }
    };

    $this->tenantColegio->run(function () use ($fixture, $notificador): void {
        $notificador->enviar(GrupoPap::query()->findOrFail($fixture['grupo']->id));
    });

    Notification::assertSentTo(
        $tutorData['membro'],
        TemaSubmetidoCoordenacaoNotification::class,
    );
});

test('aluno de curso tutelado externo pode encaminhar documentos emitidos pela tutela', function (): void {
    $curso = Curso::create([
        'nome' => 'Curso Técnico Tutelado',
        'duracao_anos' => 3,
    ]);

    $cursoTutor = $this->tenantTutor->run(function () use ($curso): array {
        $instituto = Instituicao::create([
            'nome' => 'Instituto Tutor de Certificados',
            'tipo' => 'instituto',
            'status' => 1,
        ]);
        $instituicaoCurso = InstituicaoCurso::create([
            'curso_id' => $curso->id,
            'instituicao_id' => $instituto->id,
            'duracao_anos' => 3,
        ]);
        $tutelaPropria = CursoTutelado::create([
            'instituicao_curso_id' => $instituicaoCurso->id,
            'instituicao_tutora_id' => $instituto->id,
            'tipo_tutela' => 'propria',
        ]);
        $classe = Classe::create([
            'nome' => '12ª Classe',
            'nivel_ensino' => 'Secundário',
            'ordem' => 12,
            'emite_certificado' => true,
        ]);
        $nivel = NivelEnsino::create(['nome' => 'Secundário']);
        CursoClasse::create([
            'curso_tutelado_id' => $tutelaPropria->id,
            'classe_id' => $classe->id,
            'nivel_ensino_id' => $nivel->id,
        ]);

        return [
            'instituicao_id' => $instituto->id,
        ];
    });

    $shared = CursoTuteladoShared::create([
        'tenant_tutor_id' => $this->tenantTutor->id,
        'tenant_tutelado_id' => $this->tenantColegio->id,
        'curso_tutelado_tutelado_id' => 'curso-pendente',
        'curso_id' => $curso->id,
        'tenant_tutor_nome' => 'Instituto Tutor de Certificados',
        'curso_nome' => $curso->nome,
        'duracao_anos' => 3,
        'status' => 'activo',
    ]);

    $this->tenantColegio->run(function () use ($curso, $shared, $cursoTutor): void {
        $colegio = Instituicao::create([
            'nome' => 'Colégio Tutelado de Certificados',
            'tipo' => 'colegio',
            'status' => 1,
        ]);
        $instituicaoCurso = InstituicaoCurso::create([
            'curso_id' => $curso->id,
            'instituicao_id' => $colegio->id,
            'duracao_anos' => 3,
        ]);
        $cursoTutelado = CursoTutelado::create([
            'instituicao_curso_id' => $instituicaoCurso->id,
            'instituicao_tutora_id' => $colegio->id,
            'tipo_tutela' => 'externa',
            'curso_tutelado_shared_id' => $shared->id,
        ]);
        $shared->update(['curso_tutelado_tutelado_id' => $cursoTutelado->getKey()]);
        $classe = Classe::create([
            'nome' => '12ª Classe',
            'nivel_ensino' => 'Secundário',
            'ordem' => 12,
            'emite_certificado' => false,
        ]);
        $nivel = NivelEnsino::create(['nome' => 'Secundário']);
        $cursoClasse = CursoClasse::create([
            'curso_tutelado_id' => $cursoTutelado->id,
            'classe_id' => $classe->id,
            'nivel_ensino_id' => $nivel->id,
        ]);
        $turno = Turno::create(['nome' => 'Manhã']);
        $cursoClasseTurno = CursoClasseTurno::create([
            'curso_classe_id' => $cursoClasse->id,
            'turno_id' => $turno->id,
        ]);
        $anoLectivo = AnoLectivo::create([
            'nome' => '2026/2027',
            'data_inicio' => '2026-09-01',
            'data_fim' => '2027-07-31',
            'activo' => true,
            'estado' => 'activo',
        ]);
        $candidato = Candidato::create([
            'nome' => 'Aluno Finalista',
            'bi' => '123456789AA901',
            'numero_estudante' => 'EST-'.Str::uuid(),
            'telefone' => '999000111',
            'email' => 'finalista-tutelado@example.test',
        ]);
        $inscricao = Inscricao::create([
            'curso_classe_turno_id' => $cursoClasseTurno->id,
            'candidato_id' => $candidato->id,
            'ano_lectivo_id' => $anoLectivo->id,
            'status' => 'aprovado',
        ]);
        $user = User::factory()->create([
            'nome' => 'Aluno Finalista',
            'email' => 'aluno-finalista-tutelado@example.test',
            'instituicao_id' => $colegio->id,
        ]);
        $user->assignRole(Role::firstOrCreate(['name' => 'Aluno']));
        $aluno = Aluno::create([
            'user_id' => $user->id,
            'inscricao_id' => $inscricao->id,
            'situacao' => 'activo',
        ]);

        $this->actingAs($user, 'tenant');

        $this->get('/dashboard/solicitacoes-documentos')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/solicitacoes-documentos/aluno/index')
                ->where('pode_certificado', true)
                ->where('tipos.3.value', 'certificado')
            );

        $elegibilidade = app(ElegibilidadeDocumentoService::class);
        $contextoCertificado = $elegibilidade->contextoCertificado($aluno);

        expect($contextoCertificado)
            ->not->toBeNull()
            ->and($contextoCertificado['tenant_tutor_id'])->toBe($this->tenantTutor->id)
            ->and($contextoCertificado['instituicao_tutora_id'])->toBe($cursoTutor['instituicao_id']);

        $this->post('/dashboard/solicitacoes-documentos', [
            'tipo_documento' => 'certificado',
            'motivo' => 'Comprovar a conclusão do curso',
        ])->assertRedirect('/dashboard/solicitacoes-documentos');

        $solicitacao = SolicitacaoDocumento::query()
            ->where('aluno_id', $aluno->getKey())
            ->where('tipo_documento', 'certificado')
            ->firstOrFail();

        $solicitacao->aprovar($colegio->getKey());
        $solicitacao->forceFill([
            'estado_pagamento' => 'pago',
            'data_pagamento_confirmado' => now(),
        ])->save();

        expect($solicitacao->instituicao_tutora_id)->toBe($cursoTutor['instituicao_id'])
            ->and($solicitacao->instituicao_emissora_id)->toBe($cursoTutor['instituicao_id'])
            ->and($solicitacao->tenant_tutor_id)->toBe($this->tenantTutor->id)
            ->and($solicitacao->curso_tutelado_shared_id)->toBe($shared->id)
            ->and($solicitacao->fluxo_status)->toBe('pronto_tutela');

        $declaracao = SolicitacaoDocumento::create([
            'aluno_id' => $aluno->getKey(),
            'curso_id' => $curso->getKey(),
            'classe_id' => $classe->getKey(),
            'instituicao_origem_id' => $colegio->getKey(),
            'instituicao_tutora_id' => $cursoTutor['instituicao_id'],
            'instituicao_emissora_id' => $cursoTutor['instituicao_id'],
            'tenant_tutor_id' => $this->tenantTutor->id,
            'curso_tutelado_shared_id' => $shared->getKey(),
            'tipo_documento' => 'declaracao_com_notas',
            'motivo' => 'Declaração com notas para comprovar o percurso escolar',
            'status' => SolicitacaoDocumento::STATUS_APROVADO,
            'estado_pagamento' => 'pago',
            'data_aprovacao' => now(),
            'data_pagamento_confirmado' => now(),
        ]);

        $enviarCertificado = app(EnviarCertificadoParaTutela::class);
        $encaminharCertificados = app(EncaminharCertificadosParaTutela::class);

        expect($encaminharCertificados->handle($colegio->getKey()))->toBe(2);

        $solicitacao->refresh();
        $pedidoTutora = $this->tenantTutor->run(fn (): SolicitacaoDocumento => SolicitacaoDocumento::query()
            ->where('tenant_origem_id', $this->tenantColegio->id)
            ->where('solicitacao_origem_id', $solicitacao->id)
            ->firstOrFail());

        $this->tenantTutor->run(function () use ($pedidoTutora): void {
            $pedidoTutora->forceFill([
                'classe_id' => null,
                'status' => SolicitacaoDocumento::STATUS_PENDENTE,
                'estado_pagamento' => 'pendente',
                'data_aprovacao' => null,
                'data_pagamento_confirmado' => null,
            ])->save();
        });

        expect($enviarCertificado->handle($solicitacao->fresh()))->toBeFalse();

        $pedidoTutora = $this->tenantTutor->run(fn (): SolicitacaoDocumento => SolicitacaoDocumento::query()
            ->where('tenant_origem_id', $this->tenantColegio->id)
            ->where('solicitacao_origem_id', $solicitacao->id)
            ->firstOrFail());

        expect($solicitacao->data_encaminhamento)
            ->not->toBeNull()
            ->and($pedidoTutora->instituicao_tutora_id)->toBe($cursoTutor['instituicao_id'])
            ->and($pedidoTutora->data_encaminhamento)->not->toBeNull()
            ->and($pedidoTutora->aluno_nome_snapshot)->toBe('Aluno Finalista')
            ->and($pedidoTutora->estado_tutela)->toBe('solicitado')
            ->and($pedidoTutora->classe_id)->toBe($solicitacao->classe_id)
            ->and($pedidoTutora->tipo_documento)->toBe('certificado')
            ->and($pedidoTutora->estado_pagamento)->toBe('pago')
            ->and($pedidoTutora->status)->toBe(SolicitacaoDocumento::STATUS_PAGO);

        $pedidoTutoraDeclaracao = $this->tenantTutor->run(fn (): SolicitacaoDocumento => SolicitacaoDocumento::query()
            ->where('tenant_origem_id', $this->tenantColegio->id)
            ->where('solicitacao_origem_id', $declaracao->getKey())
            ->firstOrFail());

        $bloqueioTutela = $this->tenantTutor->run(function () use ($pedidoTutoraDeclaracao): ?string {
            return app(ElegibilidadeDocumentoService::class)
                ->bloqueioAprovacao($pedidoTutoraDeclaracao);
        });

        expect($bloqueioTutela)->not->toBe('Não é possível aprovar este pedido sem os dados académicos do aluno.')
            ->and($pedidoTutoraDeclaracao->classe_id)->toBe($declaracao->classe_id)
            ->and($pedidoTutoraDeclaracao->tipo_documento)->toBe('declaracao_com_notas')
            ->and($pedidoTutoraDeclaracao->estado_pagamento)->toBe('pago')
            ->and($pedidoTutoraDeclaracao->status)->toBe(SolicitacaoDocumento::STATUS_PAGO)
            ->and($pedidoTutoraDeclaracao->data_aprovacao)->not->toBeNull();

        $this->tenantTutor->run(function () use ($pedidoTutora): void {
            $pedidoTutora->emitirPelaTutela('REG/2026/0001');
        });

        $solicitacao->refresh();

        expect($solicitacao->status)->toBe(SolicitacaoDocumento::STATUS_APROVADO)
            ->and($solicitacao->estado_pagamento)->toBe('pago')
            ->and($solicitacao->estado_tutela)->toBe('emitido')
            ->and($solicitacao->numero_registro_tutora)->toBe('REG/2026/0001');

        $classeAnterior = Classe::create([
            'nome' => '11ª Classe',
            'nivel_ensino' => 'Secundário',
            'ordem' => 11,
            'emite_certificado' => false,
        ]);
        $cursoClasseAnterior = CursoClasse::create([
            'curso_tutelado_id' => $cursoTutelado->getKey(),
            'classe_id' => $classeAnterior->getKey(),
            'nivel_ensino_id' => $nivel->getKey(),
        ]);
        $cursoClasseTurnoAnterior = CursoClasseTurno::create([
            'curso_classe_id' => $cursoClasseAnterior->getKey(),
            'turno_id' => $turno->getKey(),
        ]);
        $inscricao->forceFill([
            'curso_classe_turno_id' => $cursoClasseTurnoAnterior->getKey(),
        ])->save();

        $contextoDeclaracao = app(ElegibilidadeDocumentoService::class)
            ->contextoCertificado($aluno->fresh(), 'declaracao_com_notas');

        expect($contextoDeclaracao)
            ->not->toBeNull()
            ->and($contextoDeclaracao['tenant_tutor_id'])->toBe($this->tenantTutor->id)
            ->and($contextoDeclaracao['instituicao_tutora_id'])->toBe($cursoTutor['instituicao_id']);
    });
});
