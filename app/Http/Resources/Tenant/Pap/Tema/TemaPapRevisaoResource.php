<?php

namespace App\Http\Resources\Tenant\Pap\Tema;

use App\Models\Tenant\TemaPapCorrecao;
use App\Models\Tenant\TemaPapRevisao;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TemaPapRevisaoResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var TemaPapRevisao $revisao */
        $revisao = $this->resource;
        $ordemCampos = [
            'tema_grupo',
            'estudo_caso',
            'problema',
            'objectivo_geral',
            'objectivos_especificos',
        ];

        return [
            'id' => $revisao->id,
            'numero' => $revisao->numero,
            'origem' => $revisao->origem,
            'estado' => $revisao->estado,
            'solicitado_em' => $revisao->solicitado_em?->toIso8601String(),
            'correcoes' => $revisao->correcoes
                ->sortBy(fn (TemaPapCorrecao $correcao): int => (int) array_search(
                    $correcao->campo,
                    $ordemCampos,
                    true,
                ))
                ->map(fn (TemaPapCorrecao $correcao): array => [
                    'campo' => $correcao->campo,
                    'comentario' => $correcao->comentario,
                ])
                ->values(),
        ];
    }
}
