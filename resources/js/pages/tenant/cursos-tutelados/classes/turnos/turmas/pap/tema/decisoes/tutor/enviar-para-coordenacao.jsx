import PapGroupLayout from '@/layouts/pap-group/index';
import FormularioDecisaoPap from '../components/formulario-decisao-pap';
import { usePage } from '@inertiajs/react';
import { setMobileHeader } from '@/utils/mobile-header';
import {
  obterGrupoPapLayout,
  urlGrupoPapDaPagina,
} from '@/utils/pap-group-routes';

export default function EnviarParaCoordenacao(props) {
  const mobileHeaderPage = usePage().props;
  setMobileHeader({
    title: 'Enviar tema para coordenação',
    backUrl: urlGrupoPapDaPagina(mobileHeaderPage),
  });
  return <FormularioDecisaoPap {...props} tipo="coordenacao" />;
}

EnviarParaCoordenacao.layout = (props) => [
  PapGroupLayout,
  { grupo: obterGrupoPapLayout(props) },
];
