import { router, usePage } from '@inertiajs/react';
import { ConfirmacaoTable } from './components/confirmacao-table';
import { index } from '@/actions/App/Http/Controllers/Tenant/ConfirmacaoMatriculaController';
import { useDialog } from '@/hooks/use-dialog';
import { ConfirmarMatriculaModal } from './components/confirmar-matricula-modal';
import { setMobileHeader } from '@/utils/mobile-header';
import { show as mobileHeaderDestination } from '@/routes/tenant/dashboard/instituicoes/cursos-tutelados/classes/turnos/turmas';

export default function Index() {
  const mobileHeaderPage = usePage().props;
  const {
    alunos,
    turma,
    params,
    anosLectivos,
    anoLectivoProximo,
    turmasPorAno,
    filters,
  } = usePage().props;
  const { openForm, closeDialog } = useDialog();

  const handlePageChange = (page) => {
    router.visit(index(params).url, {
      data: {
        ...Object.fromEntries(new URLSearchParams(window.location.search)),
        page,
      },
      only: ['alunos'],
      preserveScroll: true,
      preserveState: true,
    });
  };

  const abrirConfirmacaoMatriculaDialog = (aluno, e) => {
    e.stopPropagation();

    openForm({
      title: `Confirmar Matrícula - ${aluno.nome}`,
      description: '',
      size: 'lg',
      content: (
        <ConfirmarMatriculaModal
          aluno={aluno}
          params={params}
          anosLectivos={anosLectivos}
          anoLectivoProximo={anoLectivoProximo}
          turmasPorAno={aluno.turmas_destino ?? turmasPorAno}
          onCancel={() => closeDialog()}
          onSuccess={() => closeDialog()}
        />
      ),
    });
  };

  setMobileHeader({
    title: 'Confirmação de matrículas',
    backUrl: mobileHeaderDestination.url(
      mobileHeaderPage.params ?? mobileHeaderPage,
    ),
  });
  return (
    <ConfirmacaoTable
      data={alunos.data}
      onConfirmar={abrirConfirmacaoMatriculaDialog}
      turma={turma}
      filters={filters}
      pagination={{
        current_page: alunos.current_page,
        last_page: alunos.last_page,
        total: alunos.total,
      }}
      onPageChange={handlePageChange}
    />
  );
}
