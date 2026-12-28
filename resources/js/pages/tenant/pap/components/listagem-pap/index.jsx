import { Head } from '@inertiajs/react';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { Card, CardContent } from '@/components/ui/card';
import { setMobileHeader } from '@/utils/mobile-header';
import { FiltrosPap } from './components/filtros';
import { HeaderPap } from './components/header';
import { ListaPap } from './components/lista';
import { useListagemPap } from './hooks/use-listagem-pap';

export function ListagemPap({
  tipo,
  items,
  emptyReason,
  instituicoes = [],
  cursosFiltro = [],
  anosLectivos = [],
  turmasFiltro = [],
  tutoresFiltro = [],
  statusOptions = [],
  filters = {},
  can = {},
}) {
  const isTemas = tipo === 'temas';
  const titulo = isTemas
    ? 'Temas para Prova de Aptidão Profissional'
    : 'Trabalhos de Prova de Aptidão Profissional';
  const {
    search,
    onSearchChange,
    onSearchSubmit,
    onPageChange,
    onFilterChange,
    onClearFilters,
    urlParaModulo,
  } = useListagemPap(tipo, filters);
  const urlDestino = urlParaModulo(isTemas ? 'trabalhos' : 'temas');

  setMobileHeader({ title: titulo, backUrl: mobileHeaderParent().url });

  return (
    <div className="mx-auto w-full max-w-7xl p-4 md:p-6">
      <Head title={titulo} />

      <Card className="mx-auto w-full max-w-7xl gap-0 overflow-visible border border-border p-0 ring-0">
        <HeaderPap isTemas={isTemas} titulo={titulo} urlDestino={urlDestino} />

        <CardContent className="grid grid-cols-1 gap-0 p-0! min-[861px]:h-[calc(100dvh-12rem)] min-[861px]:min-h-0 min-[861px]:grid-cols-[250px_minmax(0,1fr)]">
          <FiltrosPap
            can={can}
            instituicoes={instituicoes}
            cursosFiltro={cursosFiltro}
            anosLectivos={anosLectivos}
            turmasFiltro={turmasFiltro}
            tutoresFiltro={tutoresFiltro}
            statusOptions={statusOptions}
            filters={filters}
            isTemas={isTemas}
            onFilterChange={onFilterChange}
            onClearFilters={onClearFilters}
          />

          <ListaPap
            items={items}
            emptyReason={emptyReason}
            filters={filters}
            search={search}
            statusOptions={statusOptions}
            isTemas={isTemas}
            onSearchChange={onSearchChange}
            onSearchSubmit={onSearchSubmit}
            onPageChange={onPageChange}
            onFilterChange={onFilterChange}
            onClearFilters={onClearFilters}
          />
        </CardContent>
      </Card>
    </div>
  );
}
