import { PapStatusBadge } from '@/pages/tenant/pap/components/pap-status-badge';
import { getStatusTrabalho } from '@/pages/tenant/pap/config/status-trabalho';

export function EstadoTrabalho({ status, estados }) {
  const statusConfig = getStatusTrabalho(status, estados);

  return (
    <div className="flex flex-wrap items-center gap-2">
      <span className="text-sm text-muted-foreground">Estado actual:</span>
      <PapStatusBadge config={statusConfig} />
    </div>
  );
}
