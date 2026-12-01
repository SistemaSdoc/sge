import { Head, usePage } from '@inertiajs/react';
import { SecurityData } from './components/security-data';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';
import { show as mobileHeaderDestination } from '@/actions/App/Http/Controllers/Tenant/UserProfileController';

export default function Security(props) {
  setMobileHeader({
    title: 'Segurança',
    backUrl: mobileHeaderDestination.url(usePage().props.user.id),
  });
  return (
    <>
      <Head title="Segurança" />

      <SecurityData {...props} />
    </>
  );
}
