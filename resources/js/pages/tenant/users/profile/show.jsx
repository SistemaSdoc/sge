import { Head } from '@inertiajs/react';
import { PersonalData } from './components/personal-data';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Show({ user, personalData }) {
  setMobileHeader({ title: 'Meu Perfil', backUrl: mobileHeaderParent().url });
  return (
    <>
      <Head title="Meu Perfil" />

      <PersonalData user={user} data={personalData} />
    </>
  );
}
