import { usePage } from '@inertiajs/react';
import PapGroupLayout from '@/layouts/pap-group/index';
import { show as mobileHeaderPapShow } from '@/routes/tenant/dashboard/instituicoes/cursos-tutelados/classes/turnos/turmas/pap';
import { setMobileHeader } from '@/utils/mobile-header';
import { TrabalhoPap } from './components/trabalho-pap';

function Trabalho(props) {
  const mobileHeaderPage = usePage().props;

  setMobileHeader({
    title: 'Trabalho PAP',
    backUrl: mobileHeaderPapShow.url(
      mobileHeaderPage.grupoPap?.id ??
        mobileHeaderPage.form?.grupoPap?.id ??
        mobileHeaderPage.params?.grupoPap ??
        mobileHeaderPage.grupo?.id,
    ),
  });

  return <TrabalhoPap {...props} contexto="instituicao" />;
}

Trabalho.layout = (props) => [PapGroupLayout, { grupo: props?.grupo ?? {} }];

export default Trabalho;
