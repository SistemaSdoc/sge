import { index } from '@/actions/App/Http/Controllers/Central/TenantController';
import { setMobileHeader } from '@/utils/mobile-header';
import { DatabaseMetrics } from './components/database-metrics';
import { Header } from './components/tenant-header';
import { UsersMetrics } from './components/users-metrics';

export default function Show({ tenant, metrics = {} }) {
  setMobileHeader({
    title: tenant.instituicao?.nome ?? tenant.id,
    backUrl: index().url,
  });

  return (
    <div className="mx-auto w-full max-w-6xl space-y-4 p-4 md:p-6">
      {/* Info do tenant */}
      <Header tenant={tenant} />

      {/* Métricas */}
      <UsersMetrics data={metrics} tenantId={tenant.id} />

      <DatabaseMetrics tenant={tenant} metrics={metrics.database} />
    </div>
  );
}
