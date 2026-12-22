import { router } from '@inertiajs/react';
import { useState } from 'react';
import {
  temas as temasRoute,
  trabalhos as trabalhosRoute,
} from '@/routes/tenant/dashboard/pap';

const obterRota = (tipo) => (tipo === 'temas' ? temasRoute : trabalhosRoute);

const limparQuery = (query) =>
  Object.fromEntries(
    Object.entries(query).filter(
      ([, value]) => value !== undefined && value !== null && value !== '',
    ),
  );

export function useListagemPap(tipo, filters) {
  const rota = obterRota(tipo);
  const [search, setSearch] = useState(filters.search ?? '');

  const visitar = (
    query,
    only = ['items', 'emptyReason', 'filters', 'turmasFiltro', 'tutoresFiltro'],
  ) => {
    router.get(
      rota.url({ query: limparQuery(query) }),
      {},
      {
        only,
        preserveScroll: true,
        preserveState: true,
        replace: true,
      },
    );
  };

  const onFilterChange = (key, value, additionalFilters = {}) => {
    const only =
      key === 'instituicao_id'
        ? [
            'items',
            'emptyReason',
            'filters',
            'cursosFiltro',
            'turmasFiltro',
            'tutoresFiltro',
          ]
        : ['items', 'emptyReason', 'filters', 'turmasFiltro', 'tutoresFiltro'];

    visitar(
      {
        ...filters,
        ...additionalFilters,
        [key]: value,
        page: 1,
      },
      only,
    );
  };

  const onSearchSubmit = (event) => {
    event?.preventDefault();
    visitar({ ...filters, search, page: 1 });
  };

  const onPageChange = (page) => {
    visitar({ ...filters, page }, ['items', 'emptyReason']);
  };

  const onClearFilters = () => {
    setSearch('');
    visitar({}, [
      'items',
      'emptyReason',
      'filters',
      'cursosFiltro',
      'turmasFiltro',
      'tutoresFiltro',
    ]);
  };

  const urlParaModulo = (modulo) =>
    obterRota(modulo).url({
      query: limparQuery({ ...filters, status: 'todos', page: 1 }),
    });

  return {
    search,
    onSearchChange: setSearch,
    onSearchSubmit,
    onPageChange,
    onFilterChange,
    onClearFilters,
    urlParaModulo,
  };
}
