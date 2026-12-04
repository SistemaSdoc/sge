import PapGroupLayout from '@/layouts/pap-group/index';
import { TemaAprovacao } from './components/tema-aprovacao';
import { show as mobileHeaderPapShow } from '@/routes/tenant/dashboard/instituicoes/cursos-tutelados/classes/turnos/turmas/pap';
import { usePage } from '@inertiajs/react';
import { setMobileHeader } from '@/utils/mobile-header';

function Tema({ grupoPap, params, can, correcoesTema = [] }) {
  const mobileHeaderPage = usePage().props;

  setMobileHeader({
    title: 'Tema',
    backUrl: mobileHeaderPapShow.url(
      mobileHeaderPage.grupoPap?.id ??
        mobileHeaderPage.form?.grupoPap?.id ??
        mobileHeaderPage.params?.grupoPap ??
        mobileHeaderPage.grupo?.id,
    ),
  });

  return (
    <div className="w-full max-w-none">
      <TemaAprovacao
        grupoPap={grupoPap}
        params={params}
        can={can}
        correcoesTema={correcoesTema}
        variant="editorial"
      />
    </div>
  );
}

Tema.layout = (props) => [PapGroupLayout, { grupo: props?.grupo ?? {} }];

export default Tema;
