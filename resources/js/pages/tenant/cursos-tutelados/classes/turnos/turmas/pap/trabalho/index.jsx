import PapGroupLayout from '@/layouts/pap-group/index';
import { setMobileHeader } from '@/utils/mobile-header';
import { urlGrupoPap } from '@/utils/pap-group-routes';
import { TrabalhoPap } from './components/trabalho-pap';

function Trabalho({ routeContext = 'instituicao', params, ...props }) {
  setMobileHeader({
    title: 'Trabalho',
    backUrl: urlGrupoPap('overview', routeContext, params),
  });

  return <TrabalhoPap {...props} params={params} contexto={routeContext} />;
}

Trabalho.layout = (props) => [PapGroupLayout, { grupo: props?.grupo ?? {} }];

export default Trabalho;
