import { useState } from 'react';
import { usePagination } from '@/hooks/use-pagination';
import PapGroupLayout from '@/layouts/pap-group-layout';
import { useGrupoPapActions } from '../hooks/use-grupo-pap-actions';
import { ElementosCard } from './components/elementos-card';

function Elementos({ params, elementos, can, currentUserId }) {
  const [notas, setNotas] = useState({});
  const elementosPagination = usePagination('elementos');
  const { actualizarNota, removerIntegrante } = useGrupoPapActions(params);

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

Elementos.layout = (page) => (
  <PapGroupLayout grupo={page.props?.grupo ?? {}}>{page}</PapGroupLayout>
);

export default Elementos;
