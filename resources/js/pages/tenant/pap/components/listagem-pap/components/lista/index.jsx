import { FileText, Lightbulb } from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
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
import { PapItemCard } from './item-card';

export function ListaPap({
  items,
  emptyReason,
  filters,
  search,
  statusOptions,
  isTemas,
  onSearchChange,
  onSearchSubmit,
  onPageChange,
  onFilterChange,
  onClearFilters,
}) {
  const rows = items?.data ?? [];
  const total = items?.total ?? 0;
  const titulo = isTemas
    ? `Lista de temas (${total})`
    : `Lista de trabalhos (${total})`;
  const descricao = isTemas
    ? 'Consulte os temas que correspondem aos filtros seleccionados.'
    : 'Consulte os trabalhos que correspondem aos filtros seleccionados.';
  const Icon = isTemas ? Lightbulb : FileText;
  const subject = isTemas ? 'tema' : 'trabalho';
  const subjects = isTemas ? 'temas' : 'trabalhos';
  const statusOptionsByKey = Object.fromEntries(
    statusOptions.map((option) => [option.value.replace(/-/g, '_'), option]),
  );
  const filaLabels = {
    'a-tratar': 'a tratar',
    'aguarda-aluno': 'a aguardar o aluno',
    concluidos: 'concluídos',
  };
  const emptyStates = {
    'sem-dados': {
      title: `Ainda não há ${subjects} para listar`,
      description: `Não existem ${subjects} com estado válido no contexto selecionado.`,
    },
    pesquisa: {
      title: `Nenhum ${subject} corresponde à pesquisa`,
      description: filters?.search
        ? `Não encontrámos ${subjects} para “${filters.search}”.`
        : 'Tente alterar o termo de pesquisa.',
    },
    fila: {
      title: `Não há ${subjects} ${filaLabels[filters?.fila] ?? 'nesta fila'}`,
      description: `Não existem ${subjects} ${filaLabels[filters?.fila] ?? 'na fila selecionada'} para o contexto atual.`,
    },
    filtros: {
      title: `Nenhum ${subject} corresponde aos filtros`,
      description:
        'Ajuste a turma, o tutor, o estado ou o contexto, ou limpe os filtros selecionados.',
    },
    pagina: {
      title: `Não há ${subjects} nesta página`,
      description:
        'Existem resultados na lista, mas a página pedida não contém itens.',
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
      : emptyReason === 'fila'
        ? {
            label: `Ver todos os ${subjects}`,
            onClick: () => onFilterChange('fila', 'todos'),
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
            <CardTitle>{titulo}</CardTitle>
            <CardDescription>{descricao}</CardDescription>
          </div>

          <CardAction className="w-full sm:w-auto">
            <TableSearch
              value={search}
              onChange={onSearchChange}
              onSubmit={onSearchSubmit}
              placeholder={
                isTemas
                  ? 'Pesquisar grupo ou tema...'
                  : 'Pesquisar grupo ou versão...'
              }
              bare
              buttonGroupClassName="w-full max-w-none sm:w-64"
            />
          </CardAction>
        </div>
      </CardHeader>

      <CardContent className="flex min-h-0 flex-1 flex-col p-0!">
        {rows.length === 0 ? (
          <div className="flex min-h-0 flex-1 items-center justify-center">
            <EmptyState
              icon={Icon}
              title={emptyState.title}
              description={emptyState.description}
              action={emptyAction}
              variant="compact"
            />
          </div>
        ) : (
          <ScrollArea className="min-h-0 flex-1 [&>[data-slot=scroll-area-scrollbar][data-orientation=vertical]]:w-2">
            <div>
              {rows.map((item) => (
                <PapItemCard
                  key={item.id}
                  item={item}
                  isTemas={isTemas}
                  statusOptions={statusOptionsByKey}
                  showInstitution={filters.instituicao_id === 'todas'}
                  showCourse={filters.curso_id === 'todos'}
                />
              ))}
            </div>
          </ScrollArea>
        )}
      </CardContent>

      <TablePagination pagination={items} onPageChange={onPageChange} />
    </Card>
  );
}
