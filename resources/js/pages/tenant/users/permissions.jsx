import { Head, useForm } from '@inertiajs/react';
import { update } from '@/actions/App/Http/Controllers/Tenant/UserPermissionController';
import { UserPermissionsForm } from './components/user-permission-form';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';
import { index as mobileHeaderDestination } from '@/routes/tenant/dashboard/users';

export default function Permissions({
  user,
  allPermissions,
  groupedPermissions,
  currentUser,
}) {
  const inheritedPermissions = new Set(user?.inheritedPermissions ?? []);
  const delegablePermissions = new Set(
    (allPermissions ?? []).map((permission) => permission.value),
  );

  const form = useForm({
    permissions: Array.from(
      new Set(
        [
          ...(user.directPermissions ?? []),
          ...(user.inheritedPermissions ?? []),
        ].filter((permission) => delegablePermissions.has(permission)),
      ),
    ),
  });

  const submit = (event) => {
    event.preventDefault();

    form.transform((data) => ({
      ...data,
      permissions: data.permissions.filter(
        (permission) => !inheritedPermissions.has(permission),
      ),
    }));

    form.put(update(user.id).url, {
      preserveScroll: true,
    });
  };

  setMobileHeader({
    title: 'Gerir permissões',
    backUrl: mobileHeaderDestination().url,
  });
  return (
    <>
      <Head title="Gerir permissões" />

      <UserPermissionsForm
        {...form}
        currentUser={currentUser}
        user={{
          ...user,
          inheritedPermissions: user.inheritedPermissions ?? [],
          directPermissions: user.directPermissions ?? [],
        }}
        permissions={allPermissions}
        groupedPermissions={groupedPermissions}
        submitLabel="Salvar permissões"
        processingLabel="Salvando permissões"
        submit={submit}
      />
    </>
  );
}
