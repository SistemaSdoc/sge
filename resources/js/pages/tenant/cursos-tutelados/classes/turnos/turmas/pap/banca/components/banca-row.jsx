import { TableCell, TableRow } from '@/components/ui/table';
import { BancaAcoesCell } from './banca-acoes-cell';
import { BancaIdentificacaoCell } from './banca-identificacao-cell';

export function BancaRow({
  jurado,
  params,
  hasActionsColumn,
  canAtualizarBanca,
  canRemoverBanca,
  routeContext = 'instituicao',
  onRemove,
}) {
  return (
    <TableRow className="group">
      <BancaIdentificacaoCell jurado={jurado} />

      <TableCell className="text-center capitalize">{jurado.funcao}</TableCell>

      {hasActionsColumn && (
        <BancaAcoesCell
          jurado={jurado}
          params={params}
          canAtualizarBanca={canAtualizarBanca}
          canRemoverBanca={canRemoverBanca}
          routeContext={routeContext}
          onRemove={onRemove}
        />
      )}
    </TableRow>
  );
}
