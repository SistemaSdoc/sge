import { router, usePage } from '@inertiajs/react';
import { useCallback, useEffect } from 'react';
import { AlunoHeader } from './components/show/aluno-header';
import { AlunoSidebar } from './components/show/aluno-sidebar';
import { AlunoActivity } from './components/show/aluno-activity';
import { AlunoNotas } from './components/show/aluno-notas';
import { HistoricoPendenteAlert } from './components/show/historico-pendente-alert';
import { useDialog } from '@/hooks/use-dialog';
import Preencher from '../preencher-historico/components/preencher-modal';
import ImportarHistoricoModal from '../preencher-historico/components/importar-historico-modal';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';
import { index as mobileHeaderDestination } from '@/routes/tenant/dashboard/alunos';

export default function Show() {
  const {
    aluno,
    historicoPendente = [],
    classesFaltando = [],
    anosLectivos = [],
  } = usePage().props;

  const { openForm, closeDialog } = useDialog();

  // Chamado pelo botão "Iniciar" — pendente sem turma_aluno ainda
  const abrirModal = useCallback(
    (alunoData, e, pendente) => {
      e?.stopPropagation?.();
      openForm({
        title: 'Preencher Histórico Académico',
        description: '',
        size: 'lg',
        content: (
          <Preencher
            aluno={alunoData}
            classesFaltando={classesFaltando.filter((c) => !c.em_curso)}
            cursoClasseIdInicial={pendente?.curso_classe_id ?? null}
            anosLectivos={anosLectivos}
            onCancel={() => closeDialog()}
            onSuccess={() => {
              closeDialog();
              router.reload();
            }}
          />
        ),
      });
    },
    [anosLectivos, classesFaltando, closeDialog, openForm],
  );

  // Novo — importar pauta histórica em lote
  const abrirImportacao = useCallback(
    (e) => {
      e?.stopPropagation?.();
      openForm({
        title: 'Importar Pauta Histórica',
        description: '',
        size: 'xl',
        content: (
          <ImportarHistoricoModal
            aluno={aluno}
            classesPendentes={classesFaltando.filter((c) => !c.em_curso)}
            anosLectivos={anosLectivos}
            onClose={() => closeDialog()}
            onSuccess={() => {
              closeDialog();
              router.reload();
            }}
          />
        ),
      });
    },
    [aluno, classesFaltando, anosLectivos, closeDialog, openForm],
  );

  useEffect(() => {
    const url = new URL(window.location.href);

    if (url.searchParams.get('iniciar_historico') !== '1') {
      return;
    }

    const pendente = classesFaltando.find((classe) => !classe.em_curso);

    if (!pendente) {
      return;
    }

    url.searchParams.delete('iniciar_historico');
    window.history.replaceState(
      window.history.state,
      '',
      `${url.pathname}${url.search}`,
    );
    abrirModal(aluno, null, pendente);
  }, [aluno, abrirModal, classesFaltando]);

  setMobileHeader({
    title: aluno?.nome ?? 'Aluno',
    backUrl: mobileHeaderDestination().url,
  });

  return (
    <div className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-6">
      <AlunoHeader aluno={aluno} />

      {aluno.can?.manageHistorico && (
        <div className="flex justify-end">
          <button
            type="button"
            onClick={abrirImportacao}
            className="inline-flex items-center gap-2 rounded-md border border-blue-600 px-4 py-2 text-sm font-medium text-blue-600 hover:bg-blue-50"
          >
            <svg
              className="h-4 w-4"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
              strokeWidth={2}
            >
              <path
                strokeLinecap="round"
                strokeLinejoin="round"
                d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1M12 12V4m0 8l-4-4m4 4l4-4"
              />
            </svg>
            Importar pauta histórica
          </button>
        </div>
      )}

      {aluno.can?.manageHistorico && historicoPendente.length > 0 && (
        <HistoricoPendenteAlert
          aluno={aluno}
          pendentes={historicoPendente}
          iniciarHistoricoFn={(url) => router.visit(url)}
        />
      )}

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div className="space-y-6 lg:col-span-1">
          <AlunoSidebar aluno={aluno} />
        </div>
        <div className="space-y-6 lg:col-span-2">
          <AlunoNotas aluno={aluno} />
          <AlunoActivity aluno={aluno} />
        </div>
      </div>
    </div>
  );
}