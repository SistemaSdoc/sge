import { Head, router } from '@inertiajs/react';
import { RegraTable } from './components/regras-table';
import {
  index,
  destroy,
} from '@/actions/App/Http/Controllers/Tenant/RegraAvaliacaoController';
import { useDialog } from '@/hooks/use-dialog';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Index({ regrasAvaliacao, filters }) {
  const { deleteConfirm } = useDialog();

  const handleDelete = (regraId) => {
    deleteConfirm({
      title: 'Tens a certeza?',
      description:
        'Esta acção é irreversível. A regra será eliminada permanentemente.',
      confirmLabel: 'Eliminar',
      confirmFn: () => router.delete(destroy(regraId).url),
    });
  };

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
    title: 'Regras de Avaliação',
    backUrl: mobileHeaderParent().url,
  });
  return (
    <>
      <Head title="Regras de Avaliação" />
      <RegraTable
        regras={regrasAvaliacao}
        filters={filters}
        deleteFn={handleDelete}
        pagination={regrasAvaliacao}
        onPageChange={handlePageChange}
      />
    </>
  );
}
