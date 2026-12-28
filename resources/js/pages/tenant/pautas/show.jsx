import { router, usePage } from '@inertiajs/react';
import { usePagination } from '@/hooks/use-pagination';
import { index as mobileHeaderDestination } from '@/routes/tenant/dashboard/pautas';
import { setMobileHeader } from '@/utils/mobile-header';
import { PautaTable } from './components/pauta-table';
import { ResumoCards } from './components/resumo-cards';

export default function Show({ cursoTutelado, pauta, periodo, filtro }) {
  const { url } = usePage();
  const { handlePageChange } = usePagination('pautas');

  const navegarComParametros = (alteracoes) => {
    const [pathname, query = ''] = url.split('?');
    const params = new URLSearchParams(query);

    Object.entries(alteracoes).forEach(([chave, valor]) => {
      if (valor === null || valor === undefined || valor === '') {
        params.delete(chave);
      } else {
        params.set(chave, String(valor));
      }
    });

    params.delete('page_pautas');

    router.visit(`${pathname}?${params.toString()}`, {
      preserveState: false,
      preserveScroll: false,
    });
  };

  const handlePeriodoChange = (novoPeriodo) => {
    navegarComParametros({ periodo: novoPeriodo, filtro: null });
  };

  const handleFiltro = (novoFiltro) => {
    navegarComParametros({ periodo, filtro: novoFiltro });
  };

  setMobileHeader({ title: 'Pauta', backUrl: mobileHeaderDestination().url });

  return (
    <div className="mx-auto w-full max-w-7xl space-y-6 p-4 md:p-6">
      <ResumoCards
        resumo={pauta.resumo}
        tipo={pauta.tipo}
        filtroActivo={filtro}
        onFiltro={handleFiltro}
      />

      <PautaTable
        data={pauta}
        disciplinas={pauta.disciplinas ?? []}
        alunos={pauta.alunos?.data ?? []}
        pagination={pauta.alunos ?? null}
        periodo={periodo}
        setPeriodo={handlePeriodoChange}
        onPageChange={handlePageChange}
        params={{
          cursoTutelado: cursoTutelado?.id,
          turma: pauta.turma?.id,
        }}
      />
    </div>
  );
}
