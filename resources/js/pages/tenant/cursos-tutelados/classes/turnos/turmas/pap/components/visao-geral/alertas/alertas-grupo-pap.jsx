import { AlertaBancaPap } from './alerta-banca-pap';
import { AlertaTemaPap } from './alerta-tema-pap';
import { AlertaTrabalhoPap } from './alerta-trabalho-pap';

export function AlertasGrupoPap({
  grupoPap,
  banca,
  historico,
  trabalho,
  can,
  params,
}) {
  return (
    <div className="space-y-3">
      <AlertaBancaPap banca={banca} can={can} params={params} />

      <AlertaTemaPap
        grupoPap={grupoPap}
        historico={historico}
        can={can}
        params={params}
      />

      <AlertaTrabalhoPap trabalho={trabalho} params={params} />
    </div>
  );
}
