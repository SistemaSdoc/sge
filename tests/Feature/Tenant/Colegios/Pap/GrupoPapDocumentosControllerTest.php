<?php

use App\Http\Controllers\Tenant\Pap\GrupoPapDocumentosController as InstituicaoGrupoPapDocumentosController;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Turma;
use App\Models\Tenant\User;
use App\Services\Tenant\Pap\Contexto\ExecutarAcaoNoGrupoPapTutelado;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

function mockColegioDocumentoAccess(
    GrupoPap $grupoPap,
): void {
    $mock = Mockery::mock(ExecutarAcaoNoGrupoPapTutelado::class);
    $mock->shouldReceive('executar')
        ->once()
        ->andReturnUsing(function (...$arguments) use ($grupoPap) {
            return $arguments[7]($grupoPap, 'tenant-tutor');
        });

    app()->instance(ExecutarAcaoNoGrupoPapTutelado::class, $mock);
}

function grupoPapComDocumento(string $caminho): GrupoPap
{
    $cursoTutelado = (new CursoTutelado)->forceFill([
        'criterios_pap_path' => $caminho,
    ]);

    $cursoClasse = new CursoClasse;
    $cursoClasse->setRelation('cursoTutelado', $cursoTutelado);

    $cursoClasseTurno = new CursoClasseTurno;
    $cursoClasseTurno->setRelation('cursoClasse', $cursoClasse);

    $turma = new Turma;
    $turma->setRelation('cursoClasseTurno', $cursoClasseTurno);

    $grupoPap = new GrupoPap;
    $grupoPap->setRelation('turma', $turma);

    return $grupoPap;
}

function parametrosDocumentoPap(string $documento): array
{
    return [
        'colegio' => 'colegio-id',
        'cursoTutelado' => 'curso-tutelado-id',
        'cursoClasse' => 'curso-classe-id',
        'cursoClasseTurno' => 'curso-classe-turno-id',
        'turma' => 'turma-id',
        'grupoPap' => 'grupo-pap-id',
        'documento' => $documento,
    ];
}

test('utilizador com acesso pode visualizar inline um documento PAP da instituição', function (): void {
    Storage::fake(config('filesystems.default'));

    $caminho = 'cursos-tutelados/curso/criterios-pap.pdf';
    Storage::disk(config('filesystems.default'))->put($caminho, '%PDF-1.7 conteúdo');
    $grupoPap = grupoPapComDocumento($caminho);

    $user = Mockery::mock(User::class);
    Auth::guard('tenant')->setUser($user);

    $gate = Mockery::mock(GateContract::class);
    $gate->shouldReceive('authorize')->once()->with('view', $grupoPap);
    Gate::shouldReceive('forUser')->once()->with($user)->andReturn($gate);

    $response = app(InstituicaoGrupoPapDocumentosController::class)
        ->visualizar($grupoPap, 'criterios-pap');

    expect($response->getStatusCode())->toBe(200);
    expect($response->headers->get('content-type'))->toBe('application/pdf');
    expect($response->headers->get('content-disposition'))->toBe('inline; filename="criterios-pap.pdf"');
    expect($response->getContent())->toBe('%PDF-1.7 conteúdo');
});

test('utilizador com acesso pode visualizar o documento PAP do colégio', function (): void {
    $this->withoutMiddleware();
    Storage::fake(config('filesystems.default'));

    $caminho = 'cursos-tutelados/curso/criterios-pap.pdf';
    Storage::disk(config('filesystems.default'))->put($caminho, '%PDF-1.7 conteúdo');
    mockColegioDocumentoAccess(grupoPapComDocumento($caminho));

    $user = Mockery::mock(User::class);
    $user->shouldReceive('can')->with('grupopap.view')->andReturn(true);
    Auth::guard('tenant')->setUser($user);

    $response = $this->get(route(
        'tenant.dashboard.colegios.cursos.classes.turnos.turmas.pap.documentos.visualizar',
        parametrosDocumentoPap('criterios-pap'),
    ));

    $response->assertOk()
        ->assertHeader('content-type', 'application/pdf')
        ->assertHeader('content-disposition', 'inline; filename="criterios-pap.pdf"');

    expect($response->getContent())->toBe('%PDF-1.7 conteúdo');
});

test('utilizador com acesso pode descarregar o documento PAP do colégio', function (): void {
    $this->withoutMiddleware();
    Storage::fake(config('filesystems.default'));

    $caminho = 'cursos-tutelados/curso/criterios-pap.pdf';
    Storage::disk(config('filesystems.default'))->put($caminho, '%PDF-1.7 conteúdo');
    mockColegioDocumentoAccess(grupoPapComDocumento($caminho));

    $user = Mockery::mock(User::class);
    $user->shouldReceive('can')->with('grupopap.view')->andReturn(true);
    Auth::guard('tenant')->setUser($user);

    $response = $this->get(route(
        'tenant.dashboard.colegios.cursos.classes.turnos.turmas.pap.documentos.download',
        parametrosDocumentoPap('criterios-pap'),
    ));

    $response->assertOk()
        ->assertDownload('criterios-pap.pdf')
        ->assertStreamed()
        ->assertHeader('content-type', 'application/pdf');

    expect($response->streamedContent())->toBe('%PDF-1.7 conteúdo');
});

test('devolve 404 para um tipo de documento PAP não suportado', function (): void {
    $this->withoutMiddleware();
    mockColegioDocumentoAccess(new GrupoPap);

    $user = Mockery::mock(User::class);
    $user->shouldReceive('can')->with('grupopap.view')->andReturn(true);
    Auth::guard('tenant')->setUser($user);

    $response = $this->get(route(
        'tenant.dashboard.colegios.cursos.classes.turnos.turmas.pap.documentos.visualizar',
        parametrosDocumentoPap('documento-desconhecido'),
    ));

    $response->assertNotFound();
});

test('impede a visualização de documentos PAP a utilizadores sem permissão', function (): void {
    $this->withoutMiddleware();

    $userSemAcesso = Mockery::mock(User::class);
    $userSemAcesso->shouldReceive('can')->with('grupopap.view')->andReturn(false);
    Auth::guard('tenant')->setUser($userSemAcesso);

    $response = $this->get(route(
        'tenant.dashboard.colegios.cursos.classes.turnos.turmas.pap.documentos.visualizar',
        parametrosDocumentoPap('criterios-pap'),
    ));

    $response->assertForbidden();
});
