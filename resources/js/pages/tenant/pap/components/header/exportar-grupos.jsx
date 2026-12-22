import { ChevronDown } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuGroup,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { exportarLista } from '@/routes/tenant/dashboard/grupos-pap';

export function ExportarGrupos({
  filtroInstituicao,
  filtroCurso,
  anoLectivoId,
  exportFilters,
  hasGroups,
}) {
  const canExport = Boolean(
    hasGroups && filtroInstituicao && filtroCurso && anoLectivoId,
  );

  const handleExportarLista = (formato) => {
    window.location.assign(
      exportarLista({
        query: {
          instituicao_id: filtroInstituicao,
          curso_id: filtroCurso,
          ano_lectivo_id: anoLectivoId,
          search: exportFilters?.search,
          formato,
        },
      }).url,
    );
  };

  return (
    <DropdownMenu>
      <DropdownMenuTrigger asChild>
        <Button
          size="sm"
          variant="outline"
          className="w-full hover:cursor-pointer sm:w-auto"
          disabled={!canExport}
          title={
            hasGroups
              ? 'Escolher formato de exportação'
              : 'Não existem grupos para os filtros selecionados'
          }
        >
          Exportar
          <ChevronDown data-icon="inline-end" />
        </Button>
      </DropdownMenuTrigger>

      <DropdownMenuContent align="end">
        <DropdownMenuGroup>
          <DropdownMenuItem
            onSelect={() => handleExportarLista('pdf')}
            className="hover:cursor-pointer"
          >
            Exportar PDF
          </DropdownMenuItem>
        </DropdownMenuGroup>
        <DropdownMenuSeparator />
        <DropdownMenuGroup>
          <DropdownMenuItem
            onSelect={() => handleExportarLista('excel')}
            className="hover:cursor-pointer"
          >
            Exportar Excel
          </DropdownMenuItem>
        </DropdownMenuGroup>
      </DropdownMenuContent>
    </DropdownMenu>
  );
}
