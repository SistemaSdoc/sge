import { router, usePage } from '@inertiajs/react';
import { usePagination } from '@/hooks/use-pagination';
import { index as mobileHeaderDestination } from '@/routes/tenant/dashboard/pautas';
import { setMobileHeader } from '@/utils/mobile-header';
import { PautaTable } from './components/pauta-table';
import { ResumoCards } from './components/resumo-cards';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { useState } from 'react';

export default function Show({ cursoTutelado, turma_id, pauta, periodo, filtro, can }) {
  const { url } = usePage();
  const { handlePageChange } = usePagination('pautas');
  const [aSubmeter, setASubmeter] = useState(false);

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

  const handleSubmeterDirector = () => {
    if (aSubmeter) return;

    setASubmeter(true);

    router.post(
      `/dashboard/pautas/${turma_id}/submeter-director`,
      { periodo: Number(periodo) },
      {
        preserveScroll: true,
        onFinish: () => setASubmeter(false),
      },
    );
  };

  const podeSubmeter = can?.submeter_director === true;
  const statusSubmissao = can?.status_submissao?.[periodo] ?? null;

  setMobileHeader({ title: 'Pauta', backUrl: mobileHeaderDestination().url });

  return (
    <div className="mx-auto w-full max-w-7xl space-y-6 p-4 md:p-6">
      {/* ─── TOPO: badges de estado + botão submeter ─── */}
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div className="flex items-center gap-2">
          {statusSubmissao === 'submetida' && (
            <Badge variant="success">Submetida ao director</Badge>
          )}
          {statusSubmissao === 'aguarda_submissao' && (
            <Badge variant="warning">Aguarda submissão da coordenação</Badge>
          )}
          {statusSubmissao === 'sem_pauta' && (
            <Badge variant="secondary">Sem pauta finalizada</Badge>
          )}
        </div>

        {podeSubmeter && (
          <Button onClick={handleSubmeterDirector} disabled={aSubmeter}>
            {aSubmeter ? 'A submeter...' : 'Submeter ao director'}
          </Button>
        )}
      </div>

      {/* ─── RESTO DA PÁGINA (igual ao original) ─── */}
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