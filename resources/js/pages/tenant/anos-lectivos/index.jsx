import { Head, router } from '@inertiajs/react';
import AnoLectivoTable from './components/ano-lectivo-table';
import { index } from '@/actions/App/Http/Controllers/Tenant/AnoLectivoController';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Index({ anosLectivos = {}, filters }) {
  setMobileHeader({
    title: 'Anos Lectivos',
    backUrl: mobileHeaderParent().url,
  });

  const handlePageChange = (page) => {
    router.visit(index().url, {
      data: {
        ...Object.fromEntries(new URLSearchParams(window.location.search)),
        page,
      },
      preserveScroll: true,
    });
  };

  return (
    <div className="mx-auto w-full max-w-7xl p-4 md:p-6">
      <Head title="Anos Lectivos" />

      <AnoLectivoTable
        anosLectivos={anosLectivos.data}
        filters={filters}
        pagination={{
          current_page: anosLectivos.current_page,
          last_page: anosLectivos.last_page,
        }}
        onPageChange={handlePageChange}
      />
    </div>
  );
}
