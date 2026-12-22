import { Head, router } from '@inertiajs/react';
import { ColegioTable } from './components/colegio-table';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Index({ instituicao, colegios, filters }) {
  const handlePageChange = (page) => {
    router.get(
      route('colegios.index', {
        ...Object.fromEntries(new URLSearchParams(window.location.search)),
        page,
      }),
    );
  };

  setMobileHeader({
    title: 'Colégios Tutelados',
    backUrl: mobileHeaderParent().url,
  });

  return (
    <>
      <Head title="Colégios Tutelados" />

      <ColegioTable
        instituicao={instituicao}
        colegios={colegios}
        filters={filters}
        pagination={{
          current_page: colegios.current_page,
          last_page: colegios.last_page,
        }}
        onPageChange={handlePageChange}
      />
    </>
  );
}
