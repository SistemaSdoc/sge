import { Head, router } from '@inertiajs/react';
import ItensTable from './components/itens-table';
import { index } from '@/actions/App/Http/Controllers/Tenant/ItemPagavelController';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Index({ itens, can, filters }) {
  const handlePageChange = (page) => {
    router.visit(index().url, {
      data: {
        ...Object.fromEntries(new URLSearchParams(window.location.search)),
        page,
      },
      preserveScroll: true,
    });
  };

  setMobileHeader({
    title: 'Elementos Pagáveis',
    backUrl: mobileHeaderParent().url,
  });

  return (
    <div className="mx-auto w-full max-w-7xl p-4 md:p-6">
      <Head title="Elementos Pagáveis" />

      <ItensTable
        itens={itens?.data ?? []}
        can={can}
        filters={filters}
        pagination={itens}
        onPageChange={handlePageChange}
      />
    </div>
  );
}
