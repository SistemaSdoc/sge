<?php

use App\Models\Tenant\Classe;
use App\Models\Tenant\Curso;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\InstituicaoCurso;
use App\Models\Tenant\Turma;
use App\Models\Tenant\Turno;
use App\Models\Tenant\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Artisan::call('migrate:fresh', [
        '--database' => 'sqlite',
        '--path' => database_path('migrations/tenant'),
        '--realpath' => true,
        '--no-interaction' => true,
    ]);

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

    $this->cursoTutelado = CursoTutelado::create([
        'instituicao_curso_id' => $instituicaoCurso->id,
        'instituicao_tutora_id' => $instituicao->id,
    ]);

    $cursoClasse = CursoClasse::create([
        'curso_tutelado_id' => $this->cursoTutelado->id,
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

    $this->grupoPap = GrupoPap::create([
        'turma_id' => $turma->id,
        'nome_grupo' => 'Grupo PAP',
        'tema_grupo' => 'Tema',
        'status' => 'Em análise',
    ]);

    $this->user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $this->user->assignRole(Role::findOrCreate('Director', 'tenant'));
});

test('utilizador com acesso ao grupo pode descarregar um documento PAP', function (): void {
    Storage::fake(config('filesystems.default'));

    $caminho = 'cursos-tutelados/grupo/criterios-pap.pdf';
    Storage::disk(config('filesystems.default'))->put($caminho, '%PDF-1.7 conteúdo');
    $this->cursoTutelado->update(['criterios_pap_path' => $caminho]);

    $response = $this->actingAs($this->user, 'tenant')
        ->get(route('tenant.dashboard.pap.grupos.documentos.download', [
            'grupoPap' => $this->grupoPap->id,
            'documento' => 'criterios-pap',
        ]));

    $response->assertOk()
        ->assertDownload('criterios-pap.pdf')
        ->assertStreamed()
        ->assertHeader('content-type', 'application/pdf');

    expect($response->streamedContent())->toBe('%PDF-1.7 conteúdo');
});

test('devolve 404 para um tipo de documento não suportado', function (): void {
    $response = $this->actingAs($this->user, 'tenant')
        ->get(route('tenant.dashboard.pap.grupos.documentos.download', [
            'grupoPap' => $this->grupoPap->id,
            'documento' => 'documento-desconhecido',
        ]));

    $response->assertNotFound();
});

test('devolve 404 quando o documento ainda não está disponível', function (): void {
    $response = $this->actingAs($this->user, 'tenant')
        ->get(route('tenant.dashboard.pap.grupos.documentos.download', [
            'grupoPap' => $this->grupoPap->id,
            'documento' => 'criterios-pap',
        ]));

    $response->assertNotFound();
});

test('impede o download quando o utilizador não pode consultar o grupo', function (): void {
    $userSemAcesso = User::factory()->create();
    $userSemAcesso->assignRole(Role::findOrCreate('Professor', 'tenant'));

    $response = $this->actingAs($userSemAcesso, 'tenant')
        ->get(route('tenant.dashboard.pap.grupos.documentos.download', [
            'grupoPap' => $this->grupoPap->id,
            'documento' => 'criterios-pap',
        ]));

    $response->assertForbidden();
});
