import { router } from '@inertiajs/react';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';
import { ConselhoFiltros } from './components/filtros';
import { TurmasTable } from './components/turmas-table';

export default function Index({
  instituicao,
  instituicoes = [],
  cursos = [],
  turmas = {},
  anosLectivos = [],
  filtros = {},
}) {
  const visitarFiltros = (instituicaoId, cursoId, anoLectivoId) => {
    router.visit(window.location.pathname, {
      data: {
        instituicao_id: instituicaoId || null,
        curso_tutelado_id: cursoId || null,
        ano_lectivo_id: anoLectivoId || null,
        search: filtros.search || null,
      },
      only: ['instituicao', 'cursos', 'turmas', 'filtros'],
      preserveState: true,
      preserveScroll: true,
    });
  };

  const handleInstituicaoChange = (instituicaoId) => {
    visitarFiltros(instituicaoId, '', filtros.ano_lectivo_id);
  };

  const handleCursoChange = (cursoId) => {
    visitarFiltros(
      filtros.instituicao_id,
      cursoId === 'todos' ? '' : cursoId,
      filtros.ano_lectivo_id,
    );
  };

  const handleAnoLectivoChange = (anoLectivoId) => {
    visitarFiltros(
      filtros.instituicao_id,
      filtros.curso_tutelado_id,
      anoLectivoId,
    );
  };

  const handlePageChange = (page) => {
    router.visit(window.location.pathname, {
      data: {
        ...filtros,
        page,
        per_page: turmas.per_page,
      },
      only: ['turmas'],
      preserveState: true,
      preserveScroll: true,
    });
  };

  setMobileHeader({
    title: 'Conselho de Notas',
    backUrl: mobileHeaderParent().url,
  });

  return (
    <div className="mx-auto w-full max-w-7xl space-y-6 p-4 md:p-6">
      <ConselhoFiltros
        instituicao={instituicao}
        instituicoes={instituicoes}
        cursos={cursos}
        anosLectivos={anosLectivos}
        filtros={filtros}
        onInstituicaoChange={handleInstituicaoChange}
        onCursoChange={handleCursoChange}
        onAnoLectivoChange={handleAnoLectivoChange}
      />

      <TurmasTable
        turmas={turmas.data ?? []}
        filtros={filtros}
        pagination={turmas}
        onPageChange={handlePageChange}
      />
    </div>
  );
}
