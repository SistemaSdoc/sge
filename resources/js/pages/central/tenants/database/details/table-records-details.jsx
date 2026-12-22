import { show as tenantShow } from '@/actions/App/Http/Controllers/Central/TenantController';
import { setMobileHeader } from '@/utils/mobile-header';
import { DatabaseRecordsChart } from './components/charts/database/database-records-chart';
import { Header } from './components/header';

export default function TableRegistersDetails({ tenant, metrics = {} }) {
  setMobileHeader({
    title: 'Tabelas por registos',
    backUrl: tenantShow({ tenant: tenant.id }).url,
  });

  return (
    <div className="mx-auto w-full max-w-6xl space-y-4 p-6">
      {/* Info do tenant */}
      <Header tenant={tenant} title="Tabelas por registos" />

      {/* Métricas */}
      <DatabaseRecordsChart tenant={tenant} registos={metrics} />
    </div>
  );
}
