import PapGroupLayout from '@/layouts/pap-group/index';
import { TemaAprovacao } from './components/tema-aprovacao';
import { setMobileHeader } from '@/utils/mobile-header';
import { urlGrupoPap } from '@/utils/pap-group-routes';

function Tema({
  grupoPap,
  params,
  can,
  correcoesTema = [],
  routeContext = 'instituicao',
}) {
  setMobileHeader({
    title: 'Tema',
    backUrl: urlGrupoPap('overview', routeContext, params),
  });

  return (
    <div className="w-full max-w-none">
      <TemaAprovacao
        grupoPap={grupoPap}
        params={params}
        can={can}
        correcoesTema={correcoesTema}
        routeContext={routeContext}
        variant="editorial"
      />
    </div>
  );
}

Tema.layout = (props) => [PapGroupLayout, { grupo: props?.grupo ?? {} }];

export default Tema;
