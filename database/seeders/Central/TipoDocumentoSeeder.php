<?php

namespace Database\Seeders\Central;

use App\Models\Central\TipoDocumento;
use Illuminate\Database\Seeder;

class TipoDocumentoSeeder extends Seeder
{
    public function run(): void
    {
        $tipos = [
            [
                'codigo' => 'declaracao_sem_notas',
                'nome' => 'Declaração sem notas',
                'categoria' => 'sem_notas',
                'descricao' => 'Declaração escolar sem classificação ou notas.',
            ],
            [
                'codigo' => 'declaracao_com_notas',
                'nome' => 'Declaração com notas',
                'categoria' => 'com_notas',
                'descricao' => 'Declaração escolar com notas e resultados académicos.',
            ],
            [
                'codigo' => 'historico',
                'nome' => 'Histórico Académico',
                'categoria' => 'com_notas',
                'descricao' => 'Registo do percurso e dos resultados académicos do aluno.',
            ],
            [
                'codigo' => 'certificado',
                'nome' => 'Certificado de Habilitações',
                'categoria' => 'nao_aplicavel',
                'descricao' => 'Certificado de conclusão ou habilitações académicas.',
            ],
        ];

        foreach ($tipos as $tipo) {
            TipoDocumento::query()->updateOrCreate(
                ['codigo' => $tipo['codigo']],
                [
                    'nome' => $tipo['nome'],
                    'categoria' => $tipo['categoria'],
                    'descricao' => $tipo['descricao'],
                ],
            );
        }
    }
}
