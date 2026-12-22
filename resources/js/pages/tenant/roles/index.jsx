import { Head, router } from '@inertiajs/react';
import {
  destroy,
  index,
} from '@/actions/App/Http/Controllers/Tenant/RoleController';
import { useDialog } from '@/hooks/use-dialog';
import { RoleTable } from './components/role-table';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Index({ roles, filters }) {
  const { deleteConfirm } = useDialog();

  const handleDelete = (role) => {
    deleteConfirm({
      title: 'Remover função?',
      description: `Esta acção removerá a função ${role.name} e permissões associadas.`,
      confirmLabel: 'Remover',
      confirmFn: () => router.delete(destroy(role.id).url),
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
    title: 'Funções e Permissões',
    backUrl: mobileHeaderParent().url,
  });

  return (
    <>
      <Head title="Funções e Permissões" />

      <div className="mx-auto w-full max-w-7xl p-4 md:p-6">
        <RoleTable
          roles={roles}
          filters={filters}
          pagination={roles}
          onPageChange={handlePageChange}
          deleteFn={handleDelete}
        />
      </div>
    </>
  );
}
