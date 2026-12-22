import { Head, Link } from '@inertiajs/react';
import { FileText } from 'lucide-react';
import { create, edit } from '@/actions/App/Http/Controllers/Central/TipoDocumentoController';
import { Button } from '@/components/ui/button';
import {
  Card,
  CardAction,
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
import { EmptyState } from '@/components/empty-state';
import TablePagination from '@/components/table-pagination';
import { TableSearch } from '@/components/table-search';
import { useTableSearch } from '@/hooks/use-table-search';

export default function Index({ tiposDocumentos, filters, categorias = {} }) {
  const { search, onChange, submit, applied } = useTableSearch(
    filters?.search,
    { only: ['tiposDocumentos', 'filters'] },
  );

  return (
    <>
      <Head title="Tipos de documentos" />
      <div className="mx-auto w-full max-w-7xl p-4 md:p-6">
        <Card className="gap-0 pb-0">
          <CardHeader className="border-b">
            <CardTitle>Tipos de documentos</CardTitle>
            <CardDescription>
              Catálogo central usado nos pedidos e nas configurações de emissão.
            </CardDescription>
            <CardAction>
              <Button asChild>
                <Link href={create().url}>Adicionar tipo</Link>
              </Button>
            </CardAction>
          </CardHeader>
          <CardContent className="p-0!">
            <TableSearch value={search} onChange={onChange} onSubmit={submit} />
            {tiposDocumentos.data.length === 0 ? (
              <EmptyState
                variant="table"
                icon={FileText}
                title={applied ? 'Nenhum tipo encontrado' : 'Sem tipos de documentos'}
                description={
                  applied
                    ? 'Ajuste a pesquisa e tente novamente.'
                    : 'Adicione um tipo ao catálogo central.'
                }
              />
            ) : (
              <Table>
                <TableHeader>
                  <TableRow className="bg-muted/72">
                    <TableHead className="px-4">Nome</TableHead>
                    <TableHead>Código</TableHead>
                    <TableHead>Categoria</TableHead>
                    <TableHead>Estado</TableHead>
                    <TableHead className="px-4 text-right">Acção</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {tiposDocumentos.data.map((tipo) => (
                    <TableRow key={tipo.id}>
                      <TableCell className="px-4 font-medium">{tipo.nome}</TableCell>
                      <TableCell>{tipo.codigo}</TableCell>
                      <TableCell>{categorias[tipo.categoria] ?? tipo.categoria}</TableCell>
                      <TableCell>{tipo.ativo ? 'Activo' : 'Inactivo'}</TableCell>
                      <TableCell className="px-4 text-right">
                        <Button asChild size="xs" variant="outline">
                          <Link href={edit(tipo.id).url}>Editar</Link>
                        </Button>
                      </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            )}
            <TablePagination data={tiposDocumentos} />
          </CardContent>
        </Card>
      </div>
    </>
  );
}