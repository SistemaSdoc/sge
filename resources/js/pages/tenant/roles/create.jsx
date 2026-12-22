import { Head, useForm } from '@inertiajs/react';
import {
  store,
  index as mobileHeaderParent,
} from '@/actions/App/Http/Controllers/Tenant/RoleController';
import { RoleForm } from './components/role-form';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Create({ permissions, groupedPermissions }) {
  const form = useForm({ name: '', permissions: [] });

  setMobileHeader({ title: 'Nova função', backUrl: mobileHeaderParent().url });
  return (
    <>
      <Head title="Nova função" />

      <RoleForm
        {...form}
        permissions={permissions}
        groupedPermissions={groupedPermissions}
        title="Nova função"
        description="Preencha os campos abaixo para criar uma nova função."
        submitLabel="Adicionar função"
        processingLabel="Adicionando função"
        submit={(event) => {
          event.preventDefault();
          form.post(store().url);
        }}
      />
    </>
  );
}
