import { Head, router } from '@inertiajs/react';
import {
  index,
  destroy,
  recreateDatabase,
} from '@/actions/App/Http/Controllers/Central/TenantController';
import { useDialog } from '@/hooks/use-dialog';
import { dashboard } from '@/routes/central';
import { setMobileHeader } from '@/utils/mobile-header';
import { AlterarStatusDialog } from './components/alterar-status-dialog';
import { TenantTable } from './components/tenant-table';

export default function Index({ tenants, can, filters }) {
  setMobileHeader({ title: 'Instituições', backUrl: dashboard().url });
  const { deleteConfirm, openForm, closeDialog } = useDialog();

  const handleToggleStatus = (tenant, e) => {
    e.stopPropagation();

    openForm({
      title: `Alterar Status - ${tenant.instituicao?.nome || tenant.id}`,
      description:
        'Selecione uma opcão abaixo para alterar o status desta instituição.',
      size: 'sm',
      content: (
        <AlterarStatusDialog
          tenant={tenant}
          availableTransitions={tenant.availableTransitions || {}}
          onCancel={() => closeDialog()}
          onSuccess={() => closeDialog()}
        />
      ),
    });
  };

  const handleDelete = (tenantId) => {
    deleteConfirm({
      title: 'Tens a certeza?',
      description:
        'Esta acção é irreversível. A instituição será eliminada permanentemente.',
      confirmLabel: 'Eliminar',
      confirmFn: () => router.delete(destroy(tenantId).url),
    });
  };

  const handleRecreateDatabase = (tenant) => {
    deleteConfirm({
      title: 'Recriar base de dados?',
      description:
        'Esta acção apaga todos os dados deste tenant e recria a base de dados. Esta operação não pode ser desfeita.',
      confirmLabel: 'Recriar base',
      confirmFn: () => router.post(recreateDatabase(tenant.id).url),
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
    <>
      <Head title="Instituições" />

      <TenantTable
        can={can}
        tenants={tenants.data ?? []}
        filters={filters}
        deleteFn={handleDelete}
        pagination={tenants.meta}
        onPageChange={handlePageChange}
        handleToggleStatus={handleToggleStatus}
        recreateDatabaseFn={handleRecreateDatabase}
      />
    </>
  );
}
