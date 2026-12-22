import PapGroupLayout from '@/layouts/pap-group/index';
import FormularioDecisaoPap from '../components/formulario-decisao-pap';
import { usePage } from '@inertiajs/react';
import { setMobileHeader } from '@/utils/mobile-header';
import {
  obterGrupoPapLayout,
  urlGrupoPapDaPagina,
} from '@/utils/pap-group-routes';

export default function AprovarTemaCoordenacao(props) {
  const mobileHeaderPage = usePage().props;
  setMobileHeader({
    title: 'Aprovar tema do PAP',
    backUrl: urlGrupoPapDaPagina(mobileHeaderPage),
  });
  return (
    <FormularioDecisaoPap
      {...props}
      tipo="aprovarCoordenacao"
      redirectAfterSuccess
    />
  );
}

AprovarTemaCoordenacao.layout = (props) => [
  PapGroupLayout,
  { grupo: obterGrupoPapLayout(props) },
];
