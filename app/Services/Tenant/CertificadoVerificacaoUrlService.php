<?php

namespace App\Services\Tenant;

use App\Models\Central\Tenant;
use App\Models\Tenant\CursoTutelado;
use LogicException;

class CertificadoVerificacaoUrlService
{
    public function __construct(private readonly TenantUrlGenerator $tenantUrlGenerator) {}

    public function gerar(string $alunoId, CursoTutelado $cursoTutelado): string
    {
        $tenantOrigem = tenant();
        $tenantOrigemId = $tenantOrigem?->getTenantKey();

        if (! $tenantOrigemId) {
            throw new LogicException('Não foi possível determinar o tenant de origem do certificado.');
        }

        $parametros = ['aluno' => $alunoId];
        $dominioTutor = null;

        if ($cursoTutelado->tipo_tutela === 'externa') {
            $vinculo = $cursoTutelado->relationLoaded('cursoTuteladoShared')
                ? $cursoTutelado->cursoTuteladoShared
                : $cursoTutelado->cursoTuteladoShared()->first();

            if (! $vinculo?->tenant_tutor_id) {
                throw new LogicException('A tutela externa não tem tenant tutor associado.');
            }

            $tenantTutor = Tenant::query()->find($vinculo->tenant_tutor_id);

            if (! $tenantTutor) {
                throw new LogicException('O tenant tutor associado à tutela não existe.');
            }

            $dominioTutor = $tenantTutor->domains()->value('domain');

            if (! $dominioTutor) {
                throw new LogicException('O tenant tutor não tem um domínio registado.');
            }

            $parametros['origem'] = (string) $tenantOrigemId;
        }

        return $this->tenantUrlGenerator->route(
            'certificados.verificar',
            $parametros,
            $dominioTutor,
        );
    }
}
