import { usePage } from '@inertiajs/react';
import { AlertaBancaPap } from './alerta-banca-pap';
import { AlertaTemaPap } from './alerta-tema-pap';
import { AlertaTrabalhoPap } from './alerta-trabalho-pap';

export function AlertasGrupoPap({ grupoPap, banca, trabalho, can, params }) {
  const { papStatuses } = usePage().props;
  /** O alerta do trabalho só é relevante após a aprovação da coordenação. */
  const temaAprovado =
    grupoPap?.status_aprovacao === papStatuses.tema.aprovado.value;
  const trabalhoAprovado =
    trabalho?.status === papStatuses.trabalho.aprovado.value;

  return (
    <div className="space-y-3">
      {temaAprovado && trabalhoAprovado && (
        <AlertaBancaPap banca={banca} can={can} params={params} />
      )}

      <AlertaTemaPap grupoPap={grupoPap} can={can} params={params} />

      {temaAprovado && (
        <AlertaTrabalhoPap
          grupoPap={grupoPap}
          trabalho={trabalho}
          params={params}
          can={can}
        />
      )}
    </div>
  );
}
