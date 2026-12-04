import { useState } from 'react';
import { usePagination } from '@/hooks/use-pagination';
import PapGroupLayout from '@/layouts/pap-group/index';
import { useGrupoPapActions } from '../hooks/use-grupo-pap-actions';
import { ElementosCard } from './components/elementos-card';
import { setMobileHeader } from '@/utils/mobile-header';
import { urlGrupoPap } from '@/utils/pap-group-routes';

function Elementos({
  params,
  elementos,
  can,
  currentUserId,
  routeContext = 'instituicao',
}) {
  const [notas, setNotas] = useState({});
  const elementosPagination = usePagination('elementos');
  const { actualizarNota, removerIntegrante } = useGrupoPapActions(
    params,
    routeContext,
  );

  setMobileHeader({
    title: 'Elementos',
    backUrl: urlGrupoPap('overview', routeContext, params),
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
