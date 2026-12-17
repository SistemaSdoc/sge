// resources/js/pages/tenant/diretor/prazos/lista.jsx
import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import {
  Breadcrumb,
  BreadcrumbItem,
  BreadcrumbLink,
  BreadcrumbList,
  BreadcrumbPage,
  BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
import FiltrosPrazos from './components/filtros-prazos';
import PrazosTable from './components/prazos-table';
import { ArrowLeft } from 'lucide-react';

import { Button } from '@/components/ui/button';
import {
  Card,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
const normalizar = (v) => (!v || v === 'todos' || v === 'todas' ? '' : v);

const buildQuery = (obj) => {
  const params = new URLSearchParams();
  Object.keys(obj).forEach((key) => {
    const v = obj[key];
    if (v && v !== 'todos' && v !== 'todas') params.append(key, v);
  });
  const qs = params.toString();
  return qs ? `?${qs}` : '';
};

export default function Lista({ prazos, filters, periodos = [] }) {
  const [filtros, setFiltros] = useState({
    status: normalizar(filters?.status),
    periodo: normalizar(filters?.periodo),
  });

  const aplicarFiltros = (novos) => {
    router.visit('/dashboard/diretor/prazos/lista' + buildQuery(novos), {
      preserveScroll: true,
    });
  };

  const handlePageChange = (page) => {
    router.visit(
      '/dashboard/diretor/prazos/lista' + buildQuery({ page, ...filtros }),
      { preserveScroll: true },
    );
  };

  const abrirCriarPrazo = () =>
    router.visit('/dashboard/diretor/prazos/create');

  const fecharPrazo = (id) => {
    if (confirm('Tem certeza que deseja encerrar este prazo?')) {
      router.post(`/dashboard/diretor/prazos/${id}/fechar`);
    }
  };

  return (
    <>
      <Head title="Prazos de Provas" />

      <div className="mx-auto w-full max-w-7xl space-y-4 p-4 sm:p-6">
        <Card className="gap-0! overflow-visible pb-0">
          <CardHeader className="border-b border-foreground/10">
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
              <div className="min-w-0 space-y-2">
                <Breadcrumb>
                  <BreadcrumbList className="flex-wrap">
                    <BreadcrumbItem className="min-w-0">
                      <BreadcrumbLink asChild>
                        <span className="line-clamp-2 text-sm font-semibold text-primary">
                          Direção
                        </span>
                      </BreadcrumbLink>
                    </BreadcrumbItem>

                    <BreadcrumbSeparator />

                    <BreadcrumbItem className="min-w-0">
                      <BreadcrumbPage className="line-clamp-2 text-sm font-semibold text-secondary">
                        Prazos de Provas
                      </BreadcrumbPage>
                    </BreadcrumbItem>
                  </BreadcrumbList>
                </Breadcrumb>

                <CardTitle>Prazos de Provas</CardTitle>

                <CardDescription>
                  Consulte os prazos criados ou filtre a lista por período.
                </CardDescription>
              </div>

              <Button
                type="button"
                variant="outline"
                onClick={() => router.visit('/dashboard/diretor/prazos')}
                className="w-full shrink-0 sm:w-auto"
              >
                <ArrowLeft className="mr-2 size-4" />
                Voltar
              </Button>
            </div>
          </CardHeader>

          <div className="px-4 py-3">
            <FiltrosPrazos
              filtros={filtros}
              periodos={periodos}
              onChange={(novos) => {
                setFiltros(novos);
                aplicarFiltros(novos);
              }}
            />
          </div>
        </Card>

        <PrazosTable
          prazos={prazos.data}
          periodos={periodos}
          pagination={{
            current_page: prazos.current_page,
            last_page: prazos.last_page,
            total: prazos.total,
          }}
          onPageChange={handlePageChange}
          onFechar={fecharPrazo}
          onCreate={abrirCriarPrazo}
        />
      </div>
    </>
  );
}
