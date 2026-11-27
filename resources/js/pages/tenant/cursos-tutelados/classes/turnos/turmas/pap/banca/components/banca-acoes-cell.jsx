import { router } from '@inertiajs/react';
import { MoreHorizontalIcon } from 'lucide-react';
import { edit } from '@/actions/App/Http/Controllers/Tenant/Pap/BancaJuriPapController';
import { Button } from '@/components/ui/button';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { TableCell } from '@/components/ui/table';

export function BancaAcoesCell({
  jurado,
  params,
  canAtualizarBanca,
  canRemoverBanca,
  onRemove,
}) {
  return (
    <TableCell className="px-4 text-right">
      <DropdownMenu>
        <DropdownMenuTrigger asChild>
          <Button
            variant="outline"
            size="xs"
            className="hover:cursor-pointer"
            aria-label="Ações do jurado"
          >
            <MoreHorizontalIcon />
          </Button>
        </DropdownMenuTrigger>

        <DropdownMenuContent align="end">
          {canAtualizarBanca && (
            <DropdownMenuItem
              onClick={() =>
                router.visit(
                  edit.url({
                    ...params,
                    bancaJuriPap: jurado.id,
                  }),
                )
              }
              className="hover:cursor-pointer"
            >
              Editar
            </DropdownMenuItem>
          )}

          {canAtualizarBanca && canRemoverBanca && <DropdownMenuSeparator />}

          {canRemoverBanca && (
            <DropdownMenuItem
              variant="destructive"
              onClick={onRemove}
              className="hover:cursor-pointer"
            >
              Remover da banca
            </DropdownMenuItem>
          )}
        </DropdownMenuContent>
      </DropdownMenu>
    </TableCell>
  );
}
