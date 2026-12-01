import { router } from '@inertiajs/react';

import {
  Card,
  CardAction,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table';
import { Minus } from 'lucide-react';

import { show } from '@/actions/App/Http/Controllers/Tenant/Colegios/CursoTuteladoController';
import { edit as editarPrazosLancamentoNotas } from '@/actions/App/Http/Controllers/Tenant/PeriodoLancamentoNotasController';
import TablePagination from '@/components/table-pagination';
import { TutelaStatusBadge } from '../cursos-tutelados/components/tutela-status-badge';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';
import { index as mobileHeaderDestination } from '@/routes/tenant/dashboard/colegios';

export default function Show({
  instituicao,
  colegio,
  cursos,
  can = {},
  pagination = {},
  onPageChange,
}) {
  const lista = cursos?.data ?? [];

  const handlePageChange = (page) => {
    router.get(
      route('colegios.show', {
        instituicao: instituicao.id,
        colegio: colegio.id,
        page,
      }),
    );
  };

  const handleBack = () => {
    router.get(
      route('colegios.index', {
        instituicao: instituicao.id,
      }),
    );
  };

  setMobileHeader({
    title: colegio?.nome ?? 'Colégio',
    backUrl: mobileHeaderDestination().url,
  });

  return (
    <div className="mx-auto w-full max-w-7xl space-y-4 p-6">
      <Card className="gap-0">
        <CardHeader className="border-b">
          <div>
            <CardTitle>{colegio.nome}</CardTitle>
            <CardDescription>Cursos tutelados do colégio</CardDescription>
          </div>
        </CardHeader>

        <CardContent className="p-0!">
          <Table>
            <TableHeader>
              <TableRow className="bg-muted/72">
                <TableHead className="px-4">Nome do Curso</TableHead>
                <TableHead className="text-center">Status</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {lista.map((curso) => (
                <TableRow
                  key={curso.id}
                  //className="cursor-pointer hover:bg-muted/50"
                  /*onClick={() =>
                    router.visit(
                      show({
                        instituicao: instituicao.id,
                        colegio: colegio.id,
                        cursoTutelado: curso.curso_tutelado_id,
                      }).url,
                    )
                  }*/
                >
                  <TableCell className="px-4 font-medium">
                    {curso.nome}
                  </TableCell>

                  <TableCell className="text-center">
                    {curso.status ? (
                      <TutelaStatusBadge status={curso.status} />
                    ) : (
                      <Minus size={15} className="text-muted-foreground" />
                    )}
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </CardContent>

        <TablePagination pagination={cursos} onPageChange={handlePageChange} />
      </Card>
    </div>
  );
}
