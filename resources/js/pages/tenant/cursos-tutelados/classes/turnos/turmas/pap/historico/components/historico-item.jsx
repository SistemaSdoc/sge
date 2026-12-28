import { usePage } from '@inertiajs/react';
import { PapStatusBadge } from '@/pages/tenant/pap/components/pap-status-badge';
import { getStatusHistorico } from '@/pages/tenant/pap/config/status-historico';
import { HistoricoTema } from './historico-tema';

const formatDate = (date) =>
  date
    ? new Date(date).toLocaleDateString('pt-PT', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
      }) +
      ' · ' +
      new Date(date).toLocaleTimeString('pt-PT', {
        hour: '2-digit',
        minute: '2-digit',
      })
    : null;

export function HistoricoItem({ item }) {
  const { papStatuses } = usePage().props;
  const config = getStatusHistorico(
    item.estado_novo,
    papStatuses.temaHistorico,
  );

  return (
    <div className="px-6 py-4">
      <div className="flex items-start justify-between gap-4">
        <PapStatusBadge config={config} />

        <span className="shrink-0 text-xs text-muted-foreground">
          {formatDate(item.created_at)}
        </span>
      </div>

      <div className="mt-2.5 space-y-2">
        <p className="text-sm font-medium">{item.utilizador?.nome ?? '—'}</p>

        {item.comentario && (
          <p className="text-sm text-muted-foreground">{item.comentario}</p>
        )}

        {item.tema && <HistoricoTema item={item} />}
      </div>
    </div>
  );
}
