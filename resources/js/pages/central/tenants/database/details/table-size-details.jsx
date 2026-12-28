import { show as tenantShow } from '@/actions/App/Http/Controllers/Central/TenantController';
import { setMobileHeader } from '@/utils/mobile-header';
import { DatabaseSizeChart } from './components/charts/database/database-size-chart';
import { Header } from './components/header';

export default function TableSizeDetails({ tenant, metrics = {} }) {
  setMobileHeader({
    title: 'Tabelas por tamanho',
    backUrl: tenantShow({ tenant: tenant.id }).url,
  });

  return (
    <div className="mx-auto w-full max-w-6xl space-y-4 p-6">
      {/* Info do tenant */}
      <Header tenant={tenant} title="Tabelas por tamanho" />

      {/* Métricas */}
      <DatabaseSizeChart tenant={tenant} tabelas={metrics} />
    </div>
  );
}
