import { router, usePage } from '@inertiajs/react';
import { InscricaoTable } from './components/inscricao-table';
import {
  update,
  destroy,
  reativar,
} from '@/actions/App/Http/Controllers/Tenant/InscricaoController';

import { useDialog } from '@/hooks/use-dialog';
import { index } from '@/actions/App/Http/Controllers/Tenant/InscricaoController';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Index() {
  const {
    inscricoes,
    anosLectivos,
    anoLectivoActual,
    can,
    entity_label: entityLabel,
    entity_label_plural: entityLabelPlural,
    tem_nota_teste: temNotaTeste,
    filters,
    cursosParaMatricula = [],
  } = usePage().props;

  const handlePageChange = (page) => {
    router.visit(index().url, {
      data: {
        ...Object.fromEntries(new URLSearchParams(window.location.search)),
        page,
        ano_lectivo_id: anoLectivoActual,
      },
      preserveScroll: true,
    });
  };

  const handleAnoLectivoChange = (value) => {
    const params = Object.fromEntries(
      new URLSearchParams(window.location.search),
    );
    delete params.page;

    router.visit(index().url, {
      data: { ...params, ano_lectivo_id: value },
      preserveScroll: true,
    });
  };

  const { confirm } = useDialog();

  const handleReativarInscricao = (id) => {
    confirm({
      title: 'Reativar inscrição',
      description: 'Esta inscrição voltará ao estado anterior.',
      confirmLabel: 'Reativar',
      confirmFn: () =>
        router.patch(reativar.url(id), {
          preserveScroll: true,
        }),
    });
  };

  const handleCancelarInscricao = (id) => {
    confirm({
      title: 'Tens a certeza?',
      description: 'Esta matrícula será cancelada.',
      confirmLabel: 'Cancelar Matrícula',
      confirmFn: () =>
        router.delete(destroy.url(id), {
          preserveScroll: true,
        }),
    });
  };

  setMobileHeader({ title: 'Matrículas', backUrl: mobileHeaderParent().url });

  return (
    <div className="mx-auto w-full max-w-7xl p-4 md:p-6">
      <InscricaoTable
        inscricoes={inscricoes.data}
        can={can}
        pagination={{
          current_page: inscricoes.current_page,
          last_page: inscricoes.last_page,
        }}
        onPageChange={handlePageChange}
        updateFn={(id, nota_teste) =>
          router.patch(update.url(id), { nota_teste })
        }
        destroyFn={handleCancelarInscricao}
        reativarFn={handleReativarInscricao}
        anoLectivoActual={anoLectivoActual}
        anosLectivos={anosLectivos}
        onAnoLectivoChange={handleAnoLectivoChange}
        entityLabel={entityLabel}
        entityLabelPlural={entityLabelPlural}
        temNotaTeste={temNotaTeste}
        filters={filters}
        cursosParaMatricula={cursosParaMatricula}
      />
    </div>
  );
}
