import { MoreHorizontalIcon } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { TableCell } from '@/components/ui/table';

export function ElementoAcoesCell({
  mostrarAcoes,
  canAtualizarNota,
  canRemoverIntegrante,
  notaSalva,
  onEdit,
  onRemove,
}) {
  return (
    <TableCell className="px-4 text-right">
      {mostrarAcoes && (
        <DropdownMenu>
          <DropdownMenuTrigger asChild>
            <Button
              variant="outline"
              size="xs"
              className="hover:cursor-pointer"
              aria-label="Ações do integrante"
            >
              <MoreHorizontalIcon />
            </Button>
          </DropdownMenuTrigger>

          <DropdownMenuContent align="end">
            {canAtualizarNota && notaSalva && (
              <DropdownMenuItem
                onClick={onEdit}
                className="hover:cursor-pointer"
              >
                Editar nota
              </DropdownMenuItem>
            )}

            {canAtualizarNota && notaSalva && canRemoverIntegrante && (
              <DropdownMenuSeparator />
            )}

            {canRemoverIntegrante && (
              <DropdownMenuItem
                variant="destructive"
                onClick={onRemove}
                className="hover:cursor-pointer"
              >
                Remover do grupo
              </DropdownMenuItem>
            )}
          </DropdownMenuContent>
        </DropdownMenu>
      )}
    </TableCell>
  );
}
