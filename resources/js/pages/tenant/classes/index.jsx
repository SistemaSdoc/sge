import { Head, router } from '@inertiajs/react';
import { ClasseTable } from './components/classe-table';
import {
  index,
  destroy,
} from '@/actions/App/Http/Controllers/Tenant/ClasseController';
import { useDialog } from '@/hooks/use-dialog';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Index({ classes, can, filters }) {
  const { deleteConfirm } = useDialog();

  const handleDelete = (classeId) => {
    deleteConfirm({
      title: 'Tens a certeza?',
      description:
        'Esta acção é irreversível. A classe será eliminada permanentemente.',
      confirmLabel: 'Eliminar',
      confirmFn: () => router.delete(destroy(classeId).url),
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

  setMobileHeader({ title: 'Classes', backUrl: mobileHeaderParent().url });

  return (
    <>
      <Head title="Classes" />
      <ClasseTable
        classes={classes}
        can={can}
        filters={filters}
        deleteFn={handleDelete}
        pagination={{
          current_page: classes.current_page,
          last_page: classes.last_page,
        }}
        onPageChange={handlePageChange}
      />
    </>
  );
}
