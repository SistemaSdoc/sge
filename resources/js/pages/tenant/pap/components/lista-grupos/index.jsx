import TablePagination from '@/components/table-pagination';
import { TableSearch } from '@/components/table-search';
import {
  Card,
  CardAction,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import { ScrollArea } from '@/components/ui/scroll-area';
import { GrupoPapCards } from '../grupo-pap-cards';

export function ListaGrupos({
  gruposPap,
  emptyReason,
  filters,
  search,
  onSearchChange,
  onSearchSubmit,
  onPageChange,
  onClearFilters,
}) {
  const grupos = gruposPap?.data ?? [];
  const searchTerm = filters?.search;
  const emptyStates = {
    'sem-dados': {
      title: 'Ainda não há grupos PAP neste contexto',
      description:
        'Não existem grupos para a instituição, curso ou ano letivo selecionado.',
    },
    pesquisa: {
      title: 'Nenhum grupo corresponde à pesquisa',
      description: searchTerm
        ? `Não encontrámos grupos para “${searchTerm}”.`
        : 'Tente alterar o termo de pesquisa.',
    },
    filtros: {
      title: 'Nenhum grupo corresponde aos filtros',
      description:
        'Ajuste os filtros de turma ou tutor, ou limpe os filtros selecionados.',
    },
    estado: {
      title: 'Nenhum grupo corresponde aos estados selecionados',
      description: 'Altere os filtros de estado para ver outros grupos.',
    },
    pagina: {
      title: 'Não há grupos nesta página',
      description:
        'Existem grupos na lista, mas a página pedida não contém resultados.',
    },
  };
  const emptyState = emptyStates[emptyReason] ?? emptyStates.filtros;
  const emptyAction =
    emptyReason === 'pagina'
      ? {
          label: 'Voltar à primeira página',
          onClick: () => onPageChange(1),
          variant: 'outline',
        }
      : emptyReason !== 'sem-dados'
        ? {
            label: 'Limpar filtros',
            onClick: onClearFilters,
            variant: 'outline',
          }
        : undefined;

  return (
    <Card className="h-full min-h-0 w-full gap-0 rounded-none border-0 bg-transparent shadow-none ring-0">
      <CardHeader className="border-b">
        <div className="flex w-full flex-col items-start justify-between gap-2 sm:flex-row sm:items-center">
          <div className="min-w-0">
            <CardTitle>Lista de grupos ({gruposPap?.total ?? 0})</CardTitle>
            <CardDescription>
              Consulte os grupos que correspondem aos filtros selecionados.
            </CardDescription>
          </div>

          <CardAction className="w-full sm:w-auto">
            <TableSearch
              value={search}
              onChange={onSearchChange}
              onSubmit={onSearchSubmit}
              placeholder="Pesquisar grupos..."
              bare
              buttonGroupClassName="w-full max-w-none sm:w-64"
            />
          </CardAction>
        </div>
      </CardHeader>

      <CardContent className="flex min-h-0 flex-1 flex-col p-0!">
        {grupos.length === 0 ? (
          <div className="flex min-h-0 flex-1 items-center justify-center">
            <GrupoPapCards
              grupos={grupos}
              emptyTitle={emptyState.title}
              emptyDescription={emptyState.description}
              emptyAction={emptyAction}
            />
          </div>
        ) : (
          <ScrollArea className="min-h-0 flex-1 [&>[data-slot=scroll-area-scrollbar][data-orientation=vertical]]:w-2">
            <GrupoPapCards
              grupos={grupos}
              emptyTitle={emptyState.title}
              emptyDescription={emptyState.description}
              emptyAction={emptyAction}
            />
          </ScrollArea>
        )}
      </CardContent>

      <TablePagination pagination={gruposPap} onPageChange={onPageChange} />
    </Card>
  );
}
