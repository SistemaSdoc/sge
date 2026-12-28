import { TableCell, TableRow } from '@/components/ui/table';
import { ElementoAcoesCell } from './elemento-acoes-cell';
import { ElementoIdentificacaoCell } from './elemento-identificacao-cell';
import { ElementoNotaCell } from './elemento-nota-cell';

export function ElementoRow({
  elemento,
  notaAtual,
  notaVazia,
  notaSalva,
  mostrarAcoes,
  hasActionsColumn,
  canAtualizarNota,
  canRemoverIntegrante,
  currentUserId,
  onNotaChange,
  onSave,
  onEdit,
  onRemove,
}) {
  return (
    <TableRow className="group">
      <ElementoIdentificacaoCell
        elemento={elemento}
        currentUserId={currentUserId}
      />

      <TableCell className="text-center text-xs text-muted-foreground">
        {elemento.matricula ?? '—'}
      </TableCell>

      <ElementoNotaCell
        elemento={elemento}
        notaAtual={notaAtual}
        notaVazia={notaVazia}
        notaSalva={notaSalva}
        canAtualizarNota={canAtualizarNota}
        onNotaChange={onNotaChange}
        onSave={onSave}
      />

      {hasActionsColumn && (
        <ElementoAcoesCell
          mostrarAcoes={mostrarAcoes}
          canAtualizarNota={canAtualizarNota}
          canRemoverIntegrante={canRemoverIntegrante}
          notaSalva={notaSalva}
          onEdit={onEdit}
          onRemove={onRemove}
        />
      )}
    </TableRow>
  );
}
