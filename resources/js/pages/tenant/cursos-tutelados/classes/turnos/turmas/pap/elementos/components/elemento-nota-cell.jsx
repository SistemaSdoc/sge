import { LockIcon } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { TableCell } from '@/components/ui/table';

export function ElementoNotaCell({
  elemento,
  notaAtual,
  notaVazia,
  notaSalva,
  canAtualizarNota,
  onNotaChange,
  onSave,
}) {
  return (
    <TableCell className="text-center">
      {canAtualizarNota && !notaSalva ? (
        <div className="flex items-center justify-center gap-2">
          <Input
            type="number"
            min="0"
            max="20"
            step="1"
            className="h-8 w-20"
            value={notaAtual}
            required
            onChange={(event) => onNotaChange(event.target.value)}
          />
          <Button
            size="sm"
            variant="outline"
            className="h-8 hover:cursor-pointer"
            disabled={notaVazia}
            onClick={onSave}
          >
            Salvar
          </Button>
        </div>
      ) : elemento.nota_individual != null ? (
        <span className="text-xs font-medium tabular-nums">
          {elemento.nota_individual}
        </span>
      ) : (
        <div className="flex items-center justify-center gap-1.5 text-xs text-muted-foreground">
          <LockIcon
            aria-hidden="true"
            className="size-3.5 transition-colors group-hover:text-secondary"
          />
          <span>Após defesa</span>
        </div>
      )}
    </TableCell>
  );
}
