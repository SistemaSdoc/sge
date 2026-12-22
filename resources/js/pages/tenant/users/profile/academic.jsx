import { Head, usePage } from '@inertiajs/react';
import { AcademicData } from './components/academic-data';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';
import { show as mobileHeaderDestination } from '@/actions/App/Http/Controllers/Tenant/UserProfileController';

export default function Academic({ user, academicData }) {
  setMobileHeader({
    title: 'Dados académicos',
    backUrl: mobileHeaderDestination.url(usePage().props.user.id),
  });
  return (
    <>
      <Head title="Dados académicos" />

      <AcademicData user={user} data={academicData} />
    </>
  );
}
