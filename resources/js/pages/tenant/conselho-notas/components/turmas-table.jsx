import { BookOpen } from 'lucide-react';
import { router } from '@inertiajs/react';
import { EmptyState } from '@/components/empty-state';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table';
import TablePagination from '@/components/table-pagination';
import { TableSearch } from '@/components/table-search';
import { useTableSearch } from '@/hooks/use-table-search';
import { Link } from '@inertiajs/react';
import { show as showTurma } from '@/routes/tenant/dashboard/conselho-notas/turmas';

export function TurmasTable({
  turmas = [],
  filtros = {},
  pagination = {},
  onPageChange,
}) {
  const { search, onChange, submit, applied } = useTableSearch(
    filtros?.search,
    {
      only: ['turmas', 'filtros'],
    },
  );

  return (
    <Card className="gap-0">
      <CardHeader className="border-b">
        <CardTitle>Turmas</CardTitle>
        <CardDescription>
          Turmas disponíveis para consulta no Conselho de Notas.
        </CardDescription>
      </CardHeader>

      <CardContent className="p-0!">
        <TableSearch value={search} onChange={onChange} onSubmit={submit} />

        {turmas.length === 0 ? (
          <EmptyState
            variant="table"
            icon={BookOpen}
            title={
              applied ? 'Nenhuma turma encontrada' : 'Nenhuma turma disponível'
            }
            description={
              applied
                ? 'Tente ajustar os termos da pesquisa.'
                : 'Não existem turmas para os filtros seleccionados.'
            }
          />
        ) : (
          <div className="w-full overflow-x-auto">
            <Table>
              <TableHeader>
                <TableRow className="bg-muted/72">
                  <TableHead className="px-4">Turma</TableHead>
                  <TableHead className="px-4">Classe</TableHead>
                  <TableHead className="px-4">Turno</TableHead>
                  <TableHead className="px-4">Curso</TableHead>
                </TableRow>
              </TableHeader>

              <TableBody>
                {turmas.map((turma) => (
                  <TableRow
                    key={turma.id}
                    className="cursor-pointer hover:bg-muted/50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                    role="link"
                    tabIndex={0}
                    aria-label={`Consultar Conselho de Notas da turma ${turma.nome ?? ''}`}
                    onClick={() => router.visit(showTurma(turma.id).url)}
                    onKeyDown={(event) => {
                      if (event.key === 'Enter') {
                        router.visit(showTurma(turma.id).url);
                      }
                    }}
                  >
                    <TableCell className="px-4 font-medium text-primary">
                      {turma.nome ?? '—'}
                    </TableCell>

                    <TableCell className="px-4">
                      {turma.classe ?? '—'}
                    </TableCell>

                    <TableCell className="px-4">
                      {turma.turno ?? '—'}
                    </TableCell>

                    <TableCell className="px-4">
                      {turma.curso ?? '—'}
                    </TableCell>
                  </TableRow>

                ))}
              </TableBody>
            </Table>
          </div>
        )}
      </CardContent>

      <TablePagination pagination={pagination} onPageChange={onPageChange} />
    </Card>
  );
}
