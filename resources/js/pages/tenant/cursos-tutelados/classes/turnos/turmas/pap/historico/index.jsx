import PapGroupLayout from '@/layouts/pap-group/index';
import { HistoricoCard } from './components/historico-card';
import { show as mobileHeaderPapShow } from '@/routes/tenant/dashboard/instituicoes/cursos-tutelados/classes/turnos/turmas/pap';
import { usePage } from '@inertiajs/react';
import { setMobileHeader } from '@/utils/mobile-header';

function Historico({ historico, correcoesTemaHistorico = [] }) {
  const mobileHeaderPage = usePage().props;
  setMobileHeader({
    title: 'Histórico',
    backUrl: mobileHeaderPapShow.url(
      mobileHeaderPage.grupoPap?.id ??
        mobileHeaderPage.form?.grupoPap?.id ??
        mobileHeaderPage.params?.grupoPap ??
        mobileHeaderPage.grupo?.id,
    ),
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
