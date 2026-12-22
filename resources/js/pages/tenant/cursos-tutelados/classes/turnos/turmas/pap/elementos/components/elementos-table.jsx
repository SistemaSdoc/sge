import {
  Table,
  TableBody,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table';
import { ElementoRow } from './elemento-row';

export function ElementosTable({
  elementos,
  notas,
  setNotas,
  editando,
  canAtualizarNota,
  canRemoverIntegrante,
  currentUserId,
  onSave,
  onEdit,
  onRemove,
}) {
  const hasActionsColumn = canAtualizarNota || canRemoverIntegrante;

  return (
    <Table>
      <TableHeader>
        <TableRow className="bg-muted/72">
          <TableHead className="px-4">Nome</TableHead>
          <TableHead className="text-center">Matrícula</TableHead>
          <TableHead className="text-center">Nota da defesa</TableHead>
          {hasActionsColumn && (
            <TableHead className="px-4 text-right">Acções</TableHead>
          )}
        </TableRow>
      </TableHeader>

      <TableBody>
        {elementos.map((elemento) => {
          const notaAtual =
            notas[elemento.id] ?? elemento.nota_individual ?? '';

          const notaVazia = String(notaAtual).trim() === '';

          const notaSalva =
            elemento.nota_individual !== null &&
            elemento.nota_individual !== undefined &&
            !editando[elemento.id];

          const mostrarAcoes =
            canRemoverIntegrante || (canAtualizarNota && notaSalva);

          return (
            <ElementoRow
              key={elemento.id}
              elemento={elemento}
              notaAtual={notaAtual}
              notaVazia={notaVazia}
              notaSalva={notaSalva}
              mostrarAcoes={mostrarAcoes}
              hasActionsColumn={hasActionsColumn}
              canAtualizarNota={canAtualizarNota}
              canRemoverIntegrante={canRemoverIntegrante}
              currentUserId={currentUserId}
              onNotaChange={(value) =>
                setNotas((prev) => ({ ...prev, [elemento.id]: value }))
              }
              onSave={() => onSave(elemento)}
              onEdit={() => onEdit(elemento)}
              onRemove={() => onRemove(elemento)}
            />
          );
        })}
      </TableBody>
    </Table>
  );
}
