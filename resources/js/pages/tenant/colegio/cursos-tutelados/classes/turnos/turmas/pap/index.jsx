import { GrupoPapCards } from './components/grupo-pap-cards';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';
import { show as mobileHeaderDestination } from '@/routes/tenant/dashboard/colegios/cursos/classes/turnos/turmas';
import { usePage } from '@inertiajs/react';

export default function Index({ gruposPap = [], can }) {
  const mobileHeaderPage = usePage().props;
  setMobileHeader({
    title: 'Grupo PAP',
    backUrl: mobileHeaderDestination.url(
      mobileHeaderPage.params ?? mobileHeaderPage,
    ),
  });
  return <GrupoPapCards grupos={gruposPap} can={can} />;
}
