import { router } from '@inertiajs/react';
import { index as grupoPapIndex } from '@/actions/App/Http/Controllers/Tenant/Pap/GrupoPapController';
import { useTableSearch } from '@/hooks/use-table-search';

/** Gere a pesquisa, os filtros e a navegação da listagem de grupos PAP. */
export function useGruposPapIndex(filters) {
  const { search, onChange, submit, applied, clearSearch } = useTableSearch(
    filters?.search,
    { only: ['gruposPap', 'filters', 'turmasFiltro', 'tutoresFiltro'] },
  );

  /** Aplica filtros mantendo a pesquisa e reiniciando a página. */
  const visitarFiltros = (
    alteracoes,
    only = ['gruposPap', 'filters', 'turmasFiltro', 'tutoresFiltro'],
  ) => {
    const query = { ...filters, ...alteracoes };

    delete query.page;

    router.visit(grupoPapIndex['/dashboard/pap']({ query }), {
      only,
      preserveState: true,
      preserveScroll: true,
    });
  };

  /** Navega para a página pedida sem remover os filtros activos. */
  const handlePaginaChange = (page) => {
    const query = { ...filters, page };

    router.visit(grupoPapIndex['/dashboard/pap']({ query }), {
      only: ['gruposPap'],
      preserveState: true,
      preserveScroll: true,
    });
  };

  /** Actualiza a instituição e limpa o filtro de curso dependente. */
  const handleInstituicaoChange = (instituicaoId) => {
    visitarFiltros(
      {
        instituicao_id: instituicaoId === 'todas' ? null : instituicaoId,
        curso_id: null,
        turma_id: null,
        tutor_id: null,
      },
      [
        'gruposPap',
        'cursosTutelados',
        'cursosFiltro',
        'instituicao',
        'instituicoes',
        'filters',
        'turmasFiltro',
        'tutoresFiltro',
      ],
    );
  };

  /** Aplica o filtro de curso seleccionado. */
  const handleCursoChange = (cursoId) => {
    visitarFiltros({
      curso_id: cursoId === 'todos' ? null : cursoId,
      turma_id: null,
      tutor_id: null,
    });
  };

  /** Aplica o filtro de ano lectivo seleccionado. */
  const handleAnoLectivoChange = (anoLectivoId) => {
    visitarFiltros({
      ano_lectivo_id: anoLectivoId,
      turma_id: null,
      tutor_id: null,
    });
  };

  /** Aplica o filtro da turma seleccionada. */
  const handleTurmaChange = (turmaId) => {
    visitarFiltros({ turma_id: turmaId === 'todas' ? null : turmaId });
  };

  /** Aplica o filtro do tutor seleccionado. */
  const handleTutorChange = (tutorId) => {
    visitarFiltros({ tutor_id: tutorId === 'todos' ? null : tutorId });
  };

  /** Actualiza um filtro de estado, removendo-o quando é desmarcado. */
  const handleEstadoChange = (estado, activo) => {
    visitarFiltros({ [estado]: activo ? '1' : null });
  };

  /** Remove a pesquisa e todos os filtros da listagem. */
  const handleLimparFiltros = () => {
    clearSearch();

    visitarFiltros(
      {
        search: null,
        instituicao_id: null,
        curso_id: null,
        ano_lectivo_id: null,
        turma_id: null,
        tutor_id: null,
        sem_tutor: null,
        sem_projeto: null,
        prontos_para_defesa: null,
      },
      [
        'gruposPap',
        'cursosTutelados',
        'cursosFiltro',
        'instituicao',
        'instituicoes',
        'filters',
        'turmasFiltro',
        'tutoresFiltro',
      ],
    );
  };

  /** Submete a pesquisa sem provocar a submissão nativa do formulário. */
  const handlePesquisaSubmit = (event) => {
    event?.preventDefault();
    submit();
  };

  return {
    /** Termo actualmente introduzido na pesquisa. */
    search,
    /** Termo de pesquisa aplicado aos resultados. */
    applied,
    /** Actualiza o termo de pesquisa. */
    onSearchChange: onChange,
    /** Aplica o termo de pesquisa. */
    onSearchSubmit: handlePesquisaSubmit,
    /** Actualiza a instituição seleccionada. */
    onInstituicaoChange: handleInstituicaoChange,
    /** Actualiza o curso seleccionado. */
    onCursoChange: handleCursoChange,
    /** Actualiza o ano lectivo seleccionado. */
    onAnoLectivoChange: handleAnoLectivoChange,
    /** Actualiza a turma seleccionada. */
    onTurmaChange: handleTurmaChange,
    /** Actualiza o tutor seleccionado. */
    onTutorChange: handleTutorChange,
    /** Actualiza um dos filtros de estado. */
    onEstadoChange: handleEstadoChange,
    /** Limpa a pesquisa e os filtros de contexto, turma, tutor e estado. */
    onLimparFiltros: handleLimparFiltros,
    /** Actualiza a página dos resultados. */
    onPaginaChange: handlePaginaChange,
  };
}
