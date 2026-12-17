import { Button } from '@/components/ui/button';
import { CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { ExportarGrupos } from './exportar-grupos';

export function Header({
  can = {},
  instituicao,
  filtroInstituicao,
  filtroCurso,
  anoLectivoId,
  onAddGrupo,
  exportFilters,
  hasGroups = false,
}) {
  const isColegioSelecionado =
    can?.selecionarInstituicao &&
    filtroInstituicao &&
    filtroInstituicao !== 'todas' &&
    filtroInstituicao !== String(instituicao?.id ?? '');

  return (
    <CardHeader className="flex flex-col gap-3 border-b border-border pt-4 sm:flex-row sm:items-end sm:justify-between">
      <div className="min-w-0">
        <CardTitle>Grupos para a Prova de Aptidão Profissional</CardTitle>
        <CardDescription>
          Consulte os grupos e acompanhe os respetivos projetos, tutores e
          elementos.
        </CardDescription>
      </div>

      <div className="flex w-full flex-col gap-2 sm:w-auto sm:shrink-0 sm:flex-row">
        <ExportarGrupos
          filtroInstituicao={filtroInstituicao}
          filtroCurso={filtroCurso}
          anoLectivoId={anoLectivoId}
          exportFilters={exportFilters}
          hasGroups={hasGroups}
        />

        {can?.create && !isColegioSelecionado && (
          <Button
            size="sm"
            className="w-full hover:cursor-pointer sm:w-auto"
            onClick={onAddGrupo}
          >
            Adicionar grupo
          </Button>
        )}
      </div>
    </CardHeader>
  );
}
