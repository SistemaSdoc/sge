import PapGroupLayout from '@/layouts/pap-group/index';
import { HistoricoCard } from './components/historico-card';
import { setMobileHeader } from '@/utils/mobile-header';
import { urlGrupoPap } from '@/utils/pap-group-routes';

function Historico({
  historico,
  correcoesTemaHistorico = [],
  routeContext = 'instituicao',
  params,
}) {
  setMobileHeader({
    title: 'Histórico',
    backUrl: urlGrupoPap('overview', routeContext, params),
  });
  return (
    <div className="mx-auto w-full max-w-6xl p-4 sm:p-6">
      <HistoricoCard
        historico={historico}
        correcoesTemaHistorico={correcoesTemaHistorico}
      />
    </div>
  );
}

Historico.layout = (props) => [PapGroupLayout, { grupo: props?.grupo ?? {} }];

export default Historico;
