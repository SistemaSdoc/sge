import PapGroupLayout from '@/layouts/pap-group/index';
import { usePagination } from '@/hooks/use-pagination';
import { BancaCard } from './components/banca-card';
import { CardDefesa } from './components/card-defesa';
import { useGrupoPapActions } from '../hooks/use-grupo-pap-actions';
import { show as mobileHeaderPapShow } from '@/routes/tenant/dashboard/instituicoes/cursos-tutelados/classes/turnos/turmas/pap';
import { usePage } from '@inertiajs/react';
import { setMobileHeader } from '@/utils/mobile-header';

function Banca({ grupoPap, params, banca, can }) {
  const bancaPagination = usePagination('banca');

  const { removerJurado } = useGrupoPapActions(params);

  const mobileHeaderPage = usePage().props;

  setMobileHeader({
    title: 'Banca',
    backUrl: mobileHeaderPapShow.url(
      mobileHeaderPage.grupoPap?.id ??
        mobileHeaderPage.form?.grupoPap?.id ??
        mobileHeaderPage.params?.grupoPap ??
        mobileHeaderPage.grupo?.id,
    ),
  });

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

Banca.layout = (props) => [PapGroupLayout, { grupo: props?.grupo ?? {} }];

export default Banca;
