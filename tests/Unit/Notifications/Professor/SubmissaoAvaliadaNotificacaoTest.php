<?php

use App\Models\Tenant\Classe;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\Disciplina;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\PrazoProva;
use App\Models\Tenant\SubmissaoProva;
use App\Models\Tenant\Turma;
use App\Models\Tenant\User;
use App\Notifications\Professor\SubmissaoAvaliadaNotificacao;
use App\Services\Tenant\TenantUrlGenerator;
use Tests\TestCase;

uses(TestCase::class);

it('uses submission details in the database and email notification', function (): void {
    $urlGenerator = Mockery::mock(TenantUrlGenerator::class);
    $urlGenerator->shouldReceive('route')
        ->twice()
        ->andReturn('https://tenant.test/professor/provas');
    app()->instance(TenantUrlGenerator::class, $urlGenerator);

    $prazo = new PrazoProva;
    $prazo->setAttribute('titulo', 'Prova final');
    $prazo->setRelation('disciplina', (new Disciplina)->setAttribute('nome', 'Disciplina do prazo'));
    $prazo->setRelation('classe', (new Classe)->setAttribute('nome', 'Classe do prazo'));

    $submissao = new SubmissaoProva;
    $submissao->setRawAttributes([
        'id' => 'submissao-teste',
        'estado' => 'rejeitado',
        'versao' => 2,
    ]);
    $submissao->setRelation('prazo', $prazo);
    $submissao->setRelation('disciplina', (new Disciplina)->setAttribute('nome', 'Matemática'));
    $submissao->setRelation('classe', (new Classe)->setAttribute('nome', '10.ª classe'));
    $submissao->setRelation('turma', (new Turma)->setAttribute('nome', 'Turma A'));

    $notificacao = new SubmissaoAvaliadaNotificacao($submissao, ['Disciplina atribuída']);
    $user = new User;
    $user->setRelation('instituicao', new Instituicao);
    $dados = $notificacao->toArray($user);
    $dadosEmail = $notificacao->toMail($user)->viewData;

    expect($dados)->toMatchArray([
        'disciplina' => 'Matemática',
        'classe' => '10.ª classe',
        'turma' => 'Turma A',
        'mensagem' => 'A sua submissão para "Prova final" foi rejeitada. Consulte o parecer do director. Disciplina: Matemática; Classe: 10.ª classe; Turma: Turma A.',
    ])->and($dadosEmail)->toMatchArray([
        'disciplina' => 'Matemática',
        'classe' => '10.ª classe',
        'turmaNome' => 'Turma A',
    ]);
});

it('uses the professor assignments and turma context when submission details are missing', function (): void {
    $urlGenerator = Mockery::mock(TenantUrlGenerator::class);
    $urlGenerator->shouldReceive('route')
        ->once()
        ->andReturn('https://tenant.test/professor/provas');
    app()->instance(TenantUrlGenerator::class, $urlGenerator);

    $classe = (new Classe)->setAttribute('nome', '10.ª classe');
    $cursoClasse = new CursoClasse;
    $cursoClasse->setRelation('classe', $classe);
    $cursoClasseTurno = new CursoClasseTurno;
    $cursoClasseTurno->setRelation('cursoClasse', $cursoClasse);
    $turma = (new Turma)->setAttribute('nome', 'ATC');
    $turma->setRelation('cursoClasseTurno', $cursoClasseTurno);

    $prazo = new PrazoProva;
    $prazo->setAttribute('titulo', 'Prova Trimestral');
    $prazo->setRelation('disciplina', null);
    $prazo->setRelation('classe', null);

    $submissao = new SubmissaoProva;
    $submissao->setRawAttributes([
        'id' => 'submissao-teste',
        'estado' => 'rejeitado',
        'versao' => 3,
    ]);
    $submissao->setRelation('prazo', $prazo);
    $submissao->setRelation('disciplina', null);
    $submissao->setRelation('classe', null);
    $submissao->setRelation('turma', $turma);

    $dados = (new SubmissaoAvaliadaNotificacao($submissao, ['Matemática']))
        ->toArray(new User);

    expect($dados)->toMatchArray([
        'disciplina' => 'Matemática',
        'classe' => '10.ª classe',
        'turma' => 'ATC',
    ]);
});
