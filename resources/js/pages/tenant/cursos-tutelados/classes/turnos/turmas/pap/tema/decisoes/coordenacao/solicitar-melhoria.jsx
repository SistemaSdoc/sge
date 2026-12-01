import PapGroupLayout from '@/layouts/pap-group/index';
import FormularioDecisaoPap from '../components/formulario-decisao-pap';
import { show as mobileHeaderPapShow } from '@/routes/tenant/dashboard/instituicoes/cursos-tutelados/classes/turnos/turmas/pap';
import { usePage } from '@inertiajs/react';
import { setMobileHeader } from '@/utils/mobile-header';

export default function SolicitarMelhoriaCoordenacao(props) {
  const mobileHeaderPage = usePage().props;
  setMobileHeader({
    title: 'Solicitar melhoria do tema',
    backUrl: mobileHeaderPapShow.url(
      mobileHeaderPage.grupoPap?.id ??
        mobileHeaderPage.form?.grupoPap?.id ??
        mobileHeaderPage.params?.grupoPap ??
        mobileHeaderPage.grupo?.id,
    ),
  });
  return (
    <FormularioDecisaoPap
      {...props}
      tipo="melhoriaCoordenacao"
      redirectAfterSuccess
    />
  );
}

SolicitarMelhoriaCoordenacao.layout = (props) => [
  PapGroupLayout,
  {
    grupo: {
      id: props?.grupoPap?.id,
      nome: props?.grupoPap?.nome_grupo,
      turma: props?.turma,
    },
  },
];
