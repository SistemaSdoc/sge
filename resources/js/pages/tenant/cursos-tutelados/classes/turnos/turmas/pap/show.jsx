import PapGroupLayout from '@/layouts/pap-group/index';
import { GrupoPapCabecalho } from './components/grupo-pap-cabecalho';
import { GrupoPapVisaoGeral } from './components/grupo-pap-visao-geral';
import { useGrupoPapActions } from './hooks/use-grupo-pap-actions';
import { setMobileHeader } from '@/utils/mobile-header';
import { urlGrupoPap } from '@/utils/pap-group-routes';

export default function Show({
  grupoPap,
  banca,
  historico,
  trabalho,
  cartoesResumo,
  can,
  params,
  routeContext = 'instituicao',
}) {
  const { editarGrupo, definirTema, removerGrupo } = useGrupoPapActions(
    params,
    routeContext,
  );

  setMobileHeader({
    title: 'Visão Geral',
    backUrl: urlGrupoPap('overview', routeContext, params),
  });

  return (
    <div className="mx-auto w-full max-w-6xl space-y-4 p-4 sm:p-6">
      <GrupoPapCabecalho
        grupoPap={grupoPap}
        can={can}
        onDefinirTema={definirTema}
      />

      <GrupoPapVisaoGeral
        grupoPap={grupoPap}
        banca={banca}
        historico={historico}
        trabalho={trabalho}
        cartoesResumo={cartoesResumo}
        can={can}
        params={params}
        routeContext={routeContext}
        onEdit={editarGrupo}
        onDefinirTema={definirTema}
        onDelete={removerGrupo}
      />
    </div>
  );
}

Show.layout = (props) => [PapGroupLayout, { grupo: props?.grupo ?? {} }];
