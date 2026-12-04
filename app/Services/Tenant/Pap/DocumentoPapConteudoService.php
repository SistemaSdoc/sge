<?php

namespace App\Services\Tenant\Pap;

use App\Models\Central\CursoTuteladoShared;
use App\Models\Central\Tenant;
use App\Models\Tenant\CursoTutelado;
use Illuminate\Support\Facades\Storage;

class DocumentoPapConteudoService
{
    private const CAMPOS_DOCUMENTOS = [
        'criterios_pap_path',
        'manual_pt_path',
        'estrutura_trabalho_pap_path',
    ];

    /**
     * Lê o ficheiro no tenant que realmente o armazena.
     */
    public function obterConteudo(CursoTutelado $cursoTutelado, string $campo): string
    {
        abort_unless(\in_array($campo, self::CAMPOS_DOCUMENTOS, true), 404);

        $disco = Storage::disk(config('filesystems.default'));
        $caminhoLocal = $cursoTutelado->getAttribute($campo);

        if (\is_string($caminhoLocal) && $caminhoLocal !== '' && $disco->exists($caminhoLocal)) {
            return $disco->get($caminhoLocal);
        }

        abort_unless($cursoTutelado->tipo_tutela === 'externa', 404);

        $shared = $cursoTutelado->relationLoaded('cursoTuteladoShared')
            ? $cursoTutelado->cursoTuteladoShared
            : $cursoTutelado->cursoTuteladoShared()->first();

        abort_unless(
            $shared instanceof CursoTuteladoShared && $shared->tenant_tutor_id && $shared->curso_id,
            404,
        );

        $tenantTutor = Tenant::query()->find($shared->tenant_tutor_id);

        abort_unless($tenantTutor instanceof Tenant, 404);

        return $tenantTutor->run(function () use ($shared, $campo): string {
            $cursoTutor = CursoTutelado::query()
                ->where('tipo_tutela', 'propria')
                ->whereHas(
                    'instituicaoCurso',
                    fn ($query) => $query->where('curso_id', $shared->curso_id),
                )
                ->first([$campo]);

            $caminhoTutor = $cursoTutor?->getAttribute($campo);
            $discoTutor = Storage::disk(config('filesystems.default'));

            abort_unless(
                \is_string($caminhoTutor) && $caminhoTutor !== '' && $discoTutor->exists($caminhoTutor),
                404,
            );

            return $discoTutor->get($caminhoTutor);
        });
    }
}
