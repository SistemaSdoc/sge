import { Head, router } from '@inertiajs/react';
import {
  index,
  destroy,
} from '@/actions/App/Http/Controllers/Central/UserController';
import { useDialog } from '@/hooks/use-dialog';
import { dashboard } from '@/routes/central';
import { setMobileHeader } from '@/utils/mobile-header';
import UserTable from './components/user-table';

export default function Index({ users, can, filters }) {
  setMobileHeader({ title: 'Usuários', backUrl: dashboard().url });
  const { deleteConfirm } = useDialog();

  const handleDelete = (userId) => {
    deleteConfirm({
      title: 'Tens a certeza?',
      description:
        'Esta acção é irreversível. O usuário será eliminado permanentemente.',
      confirmLabel: 'Eliminar',
      confirmFn: () => router.delete(destroy(userId).url),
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

  return (
    <div className="mx-auto w-full max-w-7xl p-4 md:p-6">
      <Head title="Usuários" />
      <UserTable
        can={can}
        users={users.data}
        filters={filters}
        deleteFn={handleDelete}
        pagination={{
          current_page: users.current_page,
          last_page: users.last_page,
        }}
        onPageChange={handlePageChange}
      />
    </div>
  );
}
