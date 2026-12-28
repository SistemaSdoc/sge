import {
  Table,
  TableBody,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table';
import { BancaRow } from './banca-row';

export function BancaTable({
  jurados,
  params,
  hasActionsColumn,
  canAtualizarBanca,
  canRemoverBanca,
  routeContext = 'instituicao',
  onRemove,
}) {
  return (
    <Table>
      <TableHeader>
        <TableRow className="bg-muted/72">
          <TableHead className="px-4">Nome</TableHead>
          <TableHead className="text-center">Função</TableHead>
          {hasActionsColumn && (
            <TableHead className="px-4 text-right">Acções</TableHead>
          )}
        </TableRow>
      </TableHeader>

      <TableBody>
        {jurados.map((jurado) => (
          <BancaRow
            key={jurado.id}
            jurado={jurado}
            params={params}
            hasActionsColumn={hasActionsColumn}
            canAtualizarBanca={canAtualizarBanca}
            canRemoverBanca={canRemoverBanca}
            routeContext={routeContext}
            onRemove={() => onRemove(jurado)}
          />
        ))}
      </TableBody>
    </Table>
  );
}
