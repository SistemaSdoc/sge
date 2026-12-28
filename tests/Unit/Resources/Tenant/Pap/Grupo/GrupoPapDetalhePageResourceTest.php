<?php

use App\Http\Resources\Tenant\Pap\Grupo\GrupoPapDetalhePageResource;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\TrabalhoPap;
use App\Models\Tenant\Turma;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

uses(TestCase::class);

it('returns the complete group detail page props contract', function (): void {
    $user = new class
    {
        public string $instituicao_id = 'instituicao-1';

        public array $permissions = [
            'grupopap.definirData',
            'grupopap.aprovar',
            'bancajuripap.create',
        ];

        public function getKey(): int
        {
            return 7;
        }

        public function hasRole(string $role): bool
        {
            return false;
        }

        public function can(string $ability, mixed $arguments = []): bool
        {
            if ($ability === 'viewInGroup') {
                return false;
            }

            return in_array($ability, $this->permissions, true);
        }
    };

    $grupoPap = (new GrupoPap)->forceFill([
        'id' => 12,
        'nome_grupo' => 'Grupo PAP',
        'tema_grupo' => 'Tema de teste',
        'status_aprovacao' => 'rascunho',
    ]);
    $grupoPap->setRelation('turma', null);
    $grupoPap->setRelation('professor', null);
    $grupoPap->setRelation('aprovadoPor', null);

    $request = Request::create('/');
    $dadosPagina = [
        'instituicao' => (new Instituicao)->forceFill(['id' => 'instituicao-1', 'nome' => 'Instituição']),
        'cursoTutelado' => (new CursoTutelado)->forceFill(['id' => 'curso-1']),
        'cursoClasse' => (new CursoClasse)->forceFill(['id' => 'classe-1']),
        'cursoClasseTurno' => (new CursoClasseTurno)->forceFill(['id' => 'turno-1']),
        'turma' => (new Turma)->forceFill(['id' => 'turma-1', 'nome' => 'Turma 1']),
        'anosLectivos' => collect(),
        'grupoPap' => $grupoPap,
        'user' => $user,
        'instituicaoTutora' => (new Instituicao)->forceFill(['id' => 'instituicao-1']),
        'historico' => collect(),
        'trabalho' => null,
        'canViewBanca' => true,
        'detalhes' => [
            'banca' => new LengthAwarePaginator(collect(), 0, 10, 1, ['path' => '/']),
            'elementos' => new LengthAwarePaginator(collect(), 0, 10, 1, ['path' => '/']),
        ],
        'canUpdateElementNotes' => false,
    ];
    $props = (new GrupoPapDetalhePageResource($dadosPagina))->resolve($request);

    expect(array_keys($props))->toBe([
        'instituicao',
        'cursoTutelado',
        'cursoClasse',
        'cursoClasseTurno',
        'turma',
        'anoLectivoId',
        'anosLectivos',
        'grupoPap',
        'currentUserId',
        'historico',
        'trabalho',
        'banca',
        'elementos',
        'cartoesResumo',
        'can',
    ])->and($props['grupoPap'])->toMatchArray([
        'id' => 12,
        'nome_grupo' => 'Grupo PAP',
        'tema_grupo' => 'Tema de teste',
    ])->and($props['banca']['data'])->toBe([])
        ->and($props['banca']['meta']['total'])->toBe(0)
        ->and($props['elementos']['data'])->toBe([])
        ->and($props['elementos']['meta']['total'])->toBe(0)
        ->and($props['cartoesResumo'])->toBe([
            [
                'chave' => 'tema',
                'titulo' => 'Tema',
                'descricao' => 'Rascunho',
            ],
            [
                'chave' => 'trabalho',
                'titulo' => 'Trabalho teórico',
                'descricao' => 'Ainda não submetido',
            ],
            [
                'chave' => 'integrantes',
                'titulo' => 'Integrantes',
                'descricao' => '0 alunos',
            ],
            [
                'chave' => 'banca',
                'titulo' => 'Defesa',
                'descricao' => 'Por definir',
            ],
        ])
        ->and(array_keys($props['can']))->toBe([
            'update',
            'definirData',
            'definirDataQuandoTemaAprovado',
            'delete',
            'corrigirTema',
            'aprovar',
            'reprovar',
            'solicitarMelhoria',
            'solicitarMelhoriaComoTutor',
            'definirTema',
            'aprovarComoTutor',
            'submeter',
            'aprovarTrabalhoComoTutor',
            'solicitarCorrecaoComoTutor',
            'aprovarComoCoordenacao',
            'solicitarCorrecaoComoCoordenacao',
            'coordenacaoTutora',
            'downloadVersao',
            'elementos',
            'verBanca',
            'banca',
        ]);

    expect($props['can']['definirData'])->toBeFalse()
        ->and($props['can']['coordenacaoTutora'])->toBeTrue()
        ->and($props['can']['verBanca'])->toBeTrue()
        ->and($props['can']['definirDataQuandoTemaAprovado'])->toBeTrue()
        ->and($props['can']['banca']['create'])->toBeFalse()
        ->and($props['can']['banca']['createQuandoDataDefinida'])->toBeTrue();

    $grupoPap->status_aprovacao = GrupoPap::APROVACAO_SUBMETIDO;
    $dadosPagina['historico'] = collect([
        ['estado_novo' => GrupoPap::APROVACAO_SUBMETIDO],
        ['estado_novo' => GrupoPap::APROVACAO_SUBMETIDO],
    ]);
    $dadosPagina['trabalho'] = [
        'status' => TrabalhoPap::STATUS_PENDENTE_ENTREGA,
        'versoes' => collect([['id' => 1]]),
    ];
    $grupoPap->data_defesa = '2026-11-27 14:30:00';
    $grupoPap->local_defesa = 'Auditório Principal';
    $dadosPagina['detalhes']['elementos'] = new LengthAwarePaginator(collect(), 4, 10, 1, ['path' => '/']);
    $dadosPagina['detalhes']['banca'] = new LengthAwarePaginator(collect(), 1, 10, 1, ['path' => '/']);

    $propsComDados = (new GrupoPapDetalhePageResource($dadosPagina))->resolve($request);

    expect($propsComDados['cartoesResumo'])->toBe([
        [
            'chave' => 'tema',
            'titulo' => 'Tema',
            'descricao' => 'Em análise — Tutor',
        ],
        [
            'chave' => 'trabalho',
            'titulo' => 'Trabalho teórico',
            'descricao' => '1 ficheiro entregue',
        ],
        [
            'chave' => 'integrantes',
            'titulo' => 'Integrantes',
            'descricao' => '4 alunos',
        ],
        [
            'chave' => 'banca',
            'titulo' => 'Defesa',
            'descricao' => '27/11/2026 às 14:30 · Auditório Principal',
        ],
    ]);
});
