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

import { Card, CardDescription, CardHeader } from '@/components/ui/card';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';

import FiltrosSubmissoes from './components/filtros-submissoes';
import SubmissoesTable from './components/submissoes-table';   // ← troca

const normalizar = (v) => {
  if (!v || v === 'todos' || v === 'todas') return '';
  return String(v);
};

const buildQuery = (obj) => {
  const params = new URLSearchParams();

  Object.keys(obj).forEach((key) => {
    const value = obj[key];

    if (value && value !== 'todos' && value !== 'todas') {
      params.append(key, value);
    }
  });

  const queryString = params.toString();

  return queryString ? `?${queryString}` : '';
};

export default function Index({
  submissoes,
  totais = {},
  filters = {},
  disciplinas = [],
  classes = [],
}) {
  const [filtros, setFiltros] = useState({
    status: normalizar(filters?.status),
    disciplina_id: normalizar(filters?.disciplina_id),
    classe_id: normalizar(filters?.classe_id),
    ano_letivo: normalizar(filters?.ano_letivo),
  });

  const aplicarFiltros = (novosFiltros) => {
    router.visit(
      '/dashboard/diretor/prazos' + buildQuery(novosFiltros),
      { preserveScroll: true, preserveState: true },
    );
  };

  const handlePageChange = (page) => {
    router.visit(
      '/dashboard/diretor/prazos' + buildQuery({ ...filtros, page }),
      { preserveScroll: true, preserveState: true },
    );
  };

  const abrirCriarPrazo = () => {
    router.visit('/dashboard/diretor/prazos/create');
  };

  const abrirListaPrazos = () => {
    router.visit('/dashboard/diretor/prazos/lista');
  };

  setMobileHeader({
    title: 'Gestão de Prazos de Provas',
    backUrl: mobileHeaderParent().url,
  });
  return (
    <>
      <Head title="Submissões de Provas" />

      <div className="mx-auto w-full max-w-7xl space-y-4 p-4 sm:p-6">
        <Card className="gap-0! overflow-visible pb-0">
          <CardHeader className="border-b border-foreground/10">
            <div className="min-w-0 space-y-1">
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
                      Submissões de Provas
                    </BreadcrumbPage>
                  </BreadcrumbItem>
                </BreadcrumbList>
              </Breadcrumb>

              <CardDescription>
                Consulte e acompanhe as provas submetidas pelos professores.
                Para verificar quem ainda não submeteu, abra um prazo e
                consulte o respetivo estado.
              </CardDescription>
            </div>
          </CardHeader>

          <div className="px-4 py-3">
            <FiltrosSubmissoes
              filtros={filtros}
              disciplinas={disciplinas}
              classes={classes}
              onChange={(novosFiltros) => {
                setFiltros(novosFiltros);
                aplicarFiltros(novosFiltros);
              }}
            />
          </div>
        </Card>

        <SubmissoesTable
          submissoes={submissoes?.data ?? []}
          totais={totais}
          pagination={{
            current_page: submissoes?.current_page ?? 1,
            last_page: submissoes?.last_page ?? 1,
            total: submissoes?.total ?? 0,
          }}
          onPageChange={handlePageChange}
          onViewPrazos={abrirListaPrazos}
          onCreate={abrirCriarPrazo}
        />
      </div>
    </>
  );
}
