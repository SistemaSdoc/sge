import PapGroupLayout from '@/layouts/pap-group-layout';
import { usePagination } from '@/hooks/use-pagination';
import { BancaCard } from './components/banca-card';
import { CardDefesa } from './components/card-defesa';
import { useGrupoPapActions } from '../hooks/use-grupo-pap-actions';

function Banca({ grupoPap, params, banca, can }) {
  const bancaPagination = usePagination('banca');
  const { removerJurado } = useGrupoPapActions(params);

  return (
    <div className="mx-auto grid w-full max-w-6xl grid-cols-1 gap-4 p-4 sm:p-6 xl:grid-cols-10">
      <div className="min-w-0 xl:col-span-7">
        <BancaCard
          params={params}
          removerJuradoFn={removerJurado}
          pagination={banca}
          onPageChange={bancaPagination.handlePageChange}
          can={can}
        />
      </div>

      <div className="min-w-0 xl:col-span-3">
        <CardDefesa grupoPap={grupoPap} params={params} can={can} />
      </div>
    </div>
  );
}

Banca.layout = (page) => (
  <PapGroupLayout grupo={page.props?.grupo ?? {}}>{page}</PapGroupLayout>
);

export default Banca;
