import { Head, Link, router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
  CardAction,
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
import {
  index,
  create,
  destroy,
  edit,
  restore,
} from '@/actions/App/Http/Controllers/Central/CursoController';
import { useDialog } from '@/hooks/use-dialog';
import { TableSearch } from '@/components/table-search';
import { useTableSearch } from '@/hooks/use-table-search';
import { EmptyState } from '@/components/empty-state';
import { BookOpen } from 'lucide-react';
import { dashboard } from '@/routes/central';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Index({ cursos, filters }) {
  setMobileHeader({ title: 'Cursos', backUrl: dashboard().url });
  const { deleteConfirm } = useDialog();
  const { search, onChange, submit, applied } = useTableSearch(
    filters?.search,
    {
      only: ['cursos', 'filters'],
    },
  );

  const handleDelete = (curso) => {
    deleteConfirm({
      title: 'Tens a certeza?',
      description: 'O curso será suspenso do catálogo central.',
      confirmLabel: 'Suspender',
      confirmFn: () => router.delete(destroy(curso.id).url),
    });
  };

  const handleRestore = (curso) => {
    router.post(restore(curso.id).url);
  };

  const handlePageChange = (page) => {
    router.visit(index().url, {
      data: {
        ...Object.fromEntries(new URLSearchParams(window.location.search)),
        page,
      },
      preserveScroll: true,
    });
  };

  return (
    <>
      <Head title="Cursos" />
      <div className="mx-auto w-full max-w-7xl p-4 md:p-6">
        <Card className="gap-0 pb-0">
          <CardHeader className="border-b">
            <CardTitle>Cursos</CardTitle>
            <CardDescription>
              Cursos disponíveis para associação às instituições.
            </CardDescription>

            <CardAction>
              <Button asChild>
                <Link href={create().url}>Adicionar curso</Link>
              </Button>
            </CardAction>
          </CardHeader>

          <CardContent className="p-0!">
            <TableSearch value={search} onChange={onChange} onSubmit={submit} />
            {cursos.data.length === 0 ? (
              <EmptyState
                variant="table"
                icon={BookOpen}
                title={
                  applied
                    ? 'Nenhum curso encontrado'
                    : 'Nenhum curso cadastrado'
                }
                description={
                  applied
                    ? 'Tenta ajustar a pesquisa.'
                    : 'Adicione um curso ao catálogo central.'
                }
              />
            ) : (
              <Table>
                <TableHeader>
                  <TableRow className="bg-muted/72">
                    <TableHead className="px-4">Nome</TableHead>
                    <TableHead>Duração</TableHead>
                    <TableHead>Status</TableHead>
                    <TableHead className="px-4 text-right">Acções</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {cursos.data.map((curso) => (
                    <TableRow key={curso.id}>
                      <TableCell className="px-4 font-medium">
                        {curso.nome}
                      </TableCell>

                      <TableCell>{curso.duracao_anos} anos</TableCell>

                      <TableCell>
                        {curso.deleted_at
                          ? 'Arquivado'
                          : curso.status === 1
                            ? 'Activo'
                            : 'Inactivo'}
                      </TableCell>

                      <TableCell className="px-4 text-right">
                        <div className="flex justify-end gap-2">
                          {!curso.deleted_at && (
                            <>
                              <Button asChild variant="outline" size="xs">
                                <Link href={edit(curso.id).url}>Editar</Link>
                              </Button>

                              <Button
                                variant="destructive"
                                size="xs"
                                onClick={() => handleDelete(curso)}
                                className="hover:cursor-pointer"
                              >
                                Suspender
                              </Button>
                            </>
                          )}

                          {curso.deleted_at && (
                            <Button
                              variant="outline"
                              size="xs"
                              onClick={() => handleRestore(curso)}
                              className="hover:cursor-pointer"
                            >
                              Restaurar
                            </Button>
                          )}
                        </div>
                      </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            )}
          </CardContent>

          <TablePagination
            pagination={cursos}
            onPageChange={handlePageChange}
          />
        </Card>
      </div>
    </>
  );
}
