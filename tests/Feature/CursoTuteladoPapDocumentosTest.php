<?php

use App\Http\Resources\Tenant\CursoTutelado\CursoTuteladoResourceShow;
use App\Models\Tenant\Curso;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\InstituicaoCurso;
use App\Models\Tenant\SugestaoTemaPap;
use App\Models\Tenant\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('o curso mantém pendentes na página e pesquisa o histórico sem observações internas', function (): void {
    Storage::fake(config('filesystems.default'));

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
        'sugestoes_temas_pap_path' => 'pap/sugestoes-temas-pap.pdf',
    ]);

    $cursoTutelado->setRelation('instituicaoCurso', $instituicaoCurso->load(['curso', 'instituicao']));
    $cursoTutelado->setRelation('cursoClasses', collect());
    $cursoTutelado->setRelation('professores', collect());
    $cursoTutelado->setRelation('sugestoesTemas', collect([
        [
            'id' => 'sugestao-1',
            'titulo' => 'Energia Solar',
            'descricao' => 'Painéis fotovoltaicos',
            'ativo' => true,
            'estado_aprovacao' => 'pendente',
        ],
        [
            'id' => 'sugestao-2',
            'titulo' => 'Agricultura',
            'descricao' => 'Cultivo sustentável',
            'ativo' => true,
            'estado_aprovacao' => 'pendente',
        ],
        [
            'id' => 'sugestao-3',
            'titulo' => 'Gestão de água',
            'descricao' => 'Reaproveitamento de água',
            'ativo' => false,
            'estado_aprovacao' => 'rejeitada',
            'aprovado_em' => '2026-10-21T10:30:00+00:00',
            'aprovadoPor' => ['nome' => 'Ana Costa'],
        ],
    ]));

    Storage::disk(config('filesystems.default'))->put('pap/sugestoes-temas-pap.pdf', '%PDF-1.7');

    $resource = (new CursoTuteladoResourceShow($cursoTutelado))->toArray(Request::create('/'));

    expect($resource)
        ->toHaveKey('sugestoes_temas_pap_url')
        ->and($resource['sugestoes_temas_pap_url'])->not->toBeNull();

    expect($resource['sugestoes_temas']['total'])->toBe(2)
        ->and($resource)->not->toHaveKey('historico_sugestoes_temas');

    $filteredResource = (new CursoTuteladoResourceShow($cursoTutelado))->toArray(
        Request::create('/', 'GET', ['search_sugestoes' => 'solar'])
    );

    expect($filteredResource['sugestoes_temas']['total'])->toBe(1)
        ->and($filteredResource['sugestoes_temas']['data'][0]['titulo'])->toBe('Energia Solar');

    $aprovador = User::factory()->create(['nome' => 'Ana Costa']);
    SugestaoTemaPap::create([
        'curso_tutelado_id' => $cursoTutelado->id,
        'titulo' => 'Gestão de água',
        'descricao' => 'Detalhe interno da sugestão',
        'ativo' => false,
        'estado_aprovacao' => 'rejeitada',
        'observacao_aprovacao' => 'Observação interna',
        'aprovado_por' => $aprovador->id,
        'aprovado_em' => '2026-10-21 10:30:00',
    ]);
    SugestaoTemaPap::create([
        'curso_tutelado_id' => $cursoTutelado->id,
        'titulo' => 'Tema ainda pendente',
        'estado_aprovacao' => 'pendente',
    ]);
    for ($index = 1; $index <= 5; $index++) {
        SugestaoTemaPap::create([
            'curso_tutelado_id' => $cursoTutelado->id,
            'titulo' => "Tema aprovado {$index}",
            'estado_aprovacao' => 'aprovada',
        ]);
    }

    $historico = $cursoTutelado->resolverHistoricoSugestoesTemas();
    $sugestaoHistorica = $cursoTutelado
        ->resolverHistoricoSugestoesTemas('gestão de água')
        ->items()[0];

    expect($historico->total())->toBe(6)
        ->and($historico->count())->toBe(5)
        ->and($sugestaoHistorica)->toMatchArray([
            'titulo' => 'Gestão de água',
            'estado_aprovacao' => 'rejeitada',
            'aprovado_por' => 'Ana Costa',
        ])
        ->and($sugestaoHistorica)->not->toHaveKey('descricao')
        ->and($sugestaoHistorica)->not->toHaveKey('observacao_aprovacao');

    expect($cursoTutelado->resolverHistoricoSugestoesTemas('gestão de água')->total())
        ->toBe(1)
        ->and($cursoTutelado->resolverHistoricoSugestoesTemas('rejeitada')->total())
        ->toBe(1)
        ->and($cursoTutelado->resolverHistoricoSugestoesTemas('aprovada')->total())
        ->toBe(5)
        ->and($cursoTutelado->resolverHistoricoSugestoesTemas('Ana Costa')->total())
        ->toBe(1);
});
