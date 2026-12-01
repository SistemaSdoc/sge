import { useState } from 'react';
import { usePagination } from '@/hooks/use-pagination';
import PapGroupLayout from '@/layouts/pap-group/index';
import { useGrupoPapActions } from '../hooks/use-grupo-pap-actions';
import { ElementosCard } from './components/elementos-card';
import { show as mobileHeaderPapShow } from '@/routes/tenant/dashboard/instituicoes/cursos-tutelados/classes/turnos/turmas/pap';
import { usePage } from '@inertiajs/react';
import { setMobileHeader } from '@/utils/mobile-header';

function Elementos({ params, elementos, can, currentUserId }) {
  const [notas, setNotas] = useState({});
  const elementosPagination = usePagination('elementos');
  const { actualizarNota, removerIntegrante } = useGrupoPapActions(params);

  const mobileHeaderPage = usePage().props;
  setMobileHeader({
    title: 'Elementos',
    backUrl: mobileHeaderPapShow.url(
      mobileHeaderPage.grupoPap?.id ??
        mobileHeaderPage.form?.grupoPap?.id ??
        mobileHeaderPage.params?.grupoPap ??
        mobileHeaderPage.grupo?.id,
    ),
  });
  return (
    <div className="mx-auto w-full max-w-6xl p-4 sm:p-6">
      <ElementosCard
        params={params}
        notas={notas}
        setNotas={setNotas}
        pagination={elementos}
        onPageChange={elementosPagination.handlePageChange}
        actualizarNotaFn={actualizarNota}
        removerIntegranteFn={removerIntegrante}
        can={can}
        currentUserId={currentUserId}
      />
    </div>
  );
}

Elementos.layout = (props) => [PapGroupLayout, { grupo: props?.grupo ?? {} }];

export default Elementos;
