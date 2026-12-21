import { Badge } from '@/components/ui/badge';
import { solicitacaoDocumentoStatusClassNames } from '@/utils/solicitacao-documento-status';

export function EstadoBadge({ status, rotuloEstado }) {
  return (
    <Badge
      className={`shrink-0 border-transparent px-2 font-normal ${
        solicitacaoDocumentoStatusClassNames[status] ??
        'bg-slate-100 text-slate-700'
      }`}
    >
      {rotuloEstado(status)}
    </Badge>
  );
}
