import { usePage } from '@inertiajs/react';
import { PapStatusBadge } from '@/pages/tenant/pap/components/pap-status-badge';
import { getStatusHistorico } from '@/pages/tenant/pap/config/status-historico';

const formatDate = (date) => {
  if (!date) {
    return 'Data não disponível';
  }

  const parsedDate = new Date(date);

  if (Number.isNaN(parsedDate.getTime())) {
    return 'Data não disponível';
  }

  return parsedDate.toLocaleString('pt-PT', {
    day: '2-digit',
    month: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  });
};

export function HistoricoVersaoItem({ item }) {
  const { papStatuses } = usePage().props;
  const config = getStatusHistorico(
    item.estado_novo,
    papStatuses.temaHistorico,
  );

  return (
    <article className="flex flex-col items-start gap-2 border-b border-sidebar-border p-4 text-sm leading-tight last:border-b-0">
      <div className="flex w-full items-center gap-2">
        <PapStatusBadge config={config} />

        <time className="ml-auto shrink-0 text-xs text-muted-foreground">
          {formatDate(item.created_at)}
        </time>
      </div>

      <span className="font-medium wrap-anywhere">
        {item.utilizador?.nome ?? '—'}
      </span>

      {item.comentario && (
        <span className="w-full text-xs whitespace-pre-line text-muted-foreground">
          {item.comentario}
        </span>
      )}
    </article>
  );
}
