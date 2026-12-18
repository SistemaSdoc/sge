import { Head, router } from '@inertiajs/react';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { Card, CardContent } from '@/components/ui/card';
import { useDrawer } from '@/hooks/use-drawer';
import { setMobileHeader } from '@/utils/mobile-header';
import { FiltrosGrupos } from './components/filtros-grupos';
import GrupoPapForm from './components/grupo-pap-form';
import { Header } from './components/header';
import { ListaGrupos } from './components/lista-grupos';
import { useGruposPapIndex } from './hooks/use-grupos-pap-index';

export default function Index({
  instituicao,
  instituicoes,
  cursosTutelados,
  cursosFiltro,
  turmasFiltro,
  tutoresFiltro,
  gruposPap,
  anoLectivoId,
  anosLectivos,
  can,
  filters,
}) {
  const { openForm, closeDrawer } = useDrawer();
  const {
    search,
    onSearchChange,
    onSearchSubmit,
    onInstituicaoChange,
    onCursoChange,
    onAnoLectivoChange,
    onTurmaChange,
    onTutorChange,
    onEstadoChange,
    onLimparFiltros,
    onPaginaChange,
  } = useGruposPapIndex(filters);
  const totalGrupos = gruposPap?.total ?? 0;

  const handleAdicionarGrupo = () => {
    openForm({
      title: 'Criar novo grupo PAP',
      description: 'Preenche os dados para criar um novo grupo',
      content: (
        <GrupoPapForm
          instituicao={instituicao}
          cursosTutelados={cursosTutelados}
          closeDrawer={closeDrawer}
          onSuccess={() => {
            closeDrawer();
            router.reload({ only: ['gruposPap'] });
          }}
        />
      ),
    });
  };

  setMobileHeader({
    title: 'Grupos para a PAP',
    backUrl: mobileHeaderParent().url,
  });

  return (
    <div className="mx-auto w-full max-w-7xl p-4 md:p-6">
      <Head title="Grupos para a PAP" />

      <Card className="mx-auto w-full max-w-7xl gap-0 overflow-visible border border-border p-0 ring-0">
        <Header
          can={can}
          instituicao={instituicao}
          filtroInstituicao={filters?.instituicao_id}
          filtroCurso={filters?.curso_id}
          anoLectivoId={filters?.ano_lectivo_id ?? anoLectivoId}
          onAddGrupo={handleAdicionarGrupo}
          exportFilters={filters}
          hasGroups={totalGrupos > 0}
        />

        <CardContent className="grid grid-cols-1 gap-0 p-0! min-[861px]:h-[calc(100dvh-12rem)] min-[861px]:min-h-0 min-[861px]:grid-cols-[250px_minmax(0,1fr)]">
          <FiltrosGrupos
            can={can}
            instituicoes={instituicoes}
            cursosFiltro={cursosFiltro}
            anosLectivos={anosLectivos}
            turmasFiltro={turmasFiltro}
            tutoresFiltro={tutoresFiltro}
            filters={filters}
            resumo={gruposPap?.resumo}
            onInstituicaoChange={onInstituicaoChange}
            onCursoChange={onCursoChange}
            onAnoLectivoChange={onAnoLectivoChange}
            onTurmaChange={onTurmaChange}
            onTutorChange={onTutorChange}
            onEstadoChange={onEstadoChange}
            onLimparFiltros={onLimparFiltros}
          />

          <ListaGrupos
            gruposPap={gruposPap}
            emptyReason={gruposPap?.emptyReason}
            filters={filters}
            search={search}
            onSearchChange={onSearchChange}
            onSearchSubmit={onSearchSubmit}
            onPageChange={onPaginaChange}
            onClearFilters={onLimparFiltros}
          />
        </CardContent>
      </Card>
    </div>
  );
}
