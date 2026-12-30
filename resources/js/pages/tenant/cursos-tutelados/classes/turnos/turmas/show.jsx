
import { Tabs, TabsContent } from '@/components/ui/tabs';
import { TabAlunos } from './components/tabs/tab-alunos';
import { TabRecurso } from './components/tabs/tab-recurso';
import { TabGruposPAP } from './components/tabs/tab-grupos-pap';
import { TabDisciplinas } from './components/tabs/tab-disciplinas';

import { destroy } from '@/actions/App/Http/Controllers/Tenant/ClasseTurnoTurmaController';
import { show as showCursoClasse } from '@/actions/App/Http/Controllers/Tenant/CursoClasseController';

import { Header } from './components/turma-header';
import { TurmaTabsList } from './components/tabs/tab-list';

import { usePagination } from '@/hooks/use-pagination';
import { useDialog } from '@/hooks/use-dialog';

import { router } from '@inertiajs/react';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Show({
  instituicao,
  cursoClasse,
  cursoTutelado,
  cursoClasseTurno,
  turma,
  alunos,
  disciplinas,
  totalAlunos,
  totalDisciplinas,
  searchAlunos,
  searchDisciplinas,
  searchGrupos,
  pautaRecurso,
  pode_lancar_recurso,
  grupos,
  can,
  anoLectivoId,
  anosLectivos,
  anoLectivoSelecionado,
}) {
  const { deleteConfirm, openForm, closeDialog } = useDialog();

  const alunosPagination = usePagination('alunos');
  const disciplinasPagination = usePagination('disciplinas');
  const gruposPagination = usePagination('grupos');
  const recursosPagination = usePagination('disciplinas_recurso');

  const params = {
    instituicao,
    cursoTutelado,
    cursoClasse,
    cursoClasseTurno,
    turma: turma.data.id,
  };

  const mobileHeaderParams = {
    instituicao: instituicao.id,
    cursoTutelado: cursoTutelado.id.id,
    cursoClasse: cursoClasse.id.id,
  };

  const classe = turma.data.classe;
  const totalRecurso = pautaRecurso?.disciplinas?.total ?? 0;

  const tituloTurma = [
    cursoClasse?.nome,
    cursoClasseTurno?.nome,
    turma?.data?.nome,
  ]
    .filter(Boolean)
    .join(' - ');

  const handleDelete = (turmaId) => {
    deleteConfirm({
      title: 'Tens a certeza?',
      description: 'Esta acção é irreversível. A turma será removida.',
      confirmLabel: 'Remover',
      confirmFn: () =>
        router.delete(
          destroy({
            ...params,
            turma: turmaId,
          }).url,
        ),
    });
  };

  const abrirImportacaoHistorico = () => {
    openForm({
      title: 'Importar Pauta Histórica',
      description: `Importação para a turma ${turma.data.nome}`,
      size: 'xl',
      content: (
        <ImportarHistoricoModal
          turmaId={turma.data.id}
          anoLectivoId={anoLectivoId}
          turmaNome={turma.data.nome}
          onCancel={closeDialog}
          onSuccess={() => {
            closeDialog();
            router.reload();
          }}
        />
      ),
    });
  };

  setMobileHeader({
    title: tituloTurma || 'Turma',
    backUrl: showCursoClasse(mobileHeaderParams).url,
    backMode: 'history',
  });

  return (
    <div className="mx-auto w-full max-w-6xl space-y-4 p-4 md:p-6">
      <Header
        can={can}
        turma={turma.data}
        disciplinas={disciplinas}
        alunos={alunos}
        totalAlunos={totalAlunos}
        totalDisciplinas={totalDisciplinas}
        totalRecurso={totalRecurso}
        params={params}
        anoLectivoId={anoLectivoId}
        anosLectivos={anosLectivos}
        deleteFn={handleDelete}
        onImportarHistorico={abrirImportacaoHistorico}
      />

      <Tabs defaultValue="disciplinas" className="w-full min-w-0">
        <TurmaTabsList
          classe={classe}
          totalRecurso={totalRecurso}
        />

        <TabsContent value="alunos" className="mt-2 min-w-0 space-y-4">
          <TabAlunos
            key={searchAlunos ?? ''}
            can={can.alunos}
            alunos={alunos.data}
            search={searchAlunos}
            params={params}
            pagination={alunos.meta}
            onPageChange={alunosPagination.handlePageChange}
          />
        </TabsContent>

        <TabsContent value="disciplinas" className="mt-2 min-w-0 space-y-4">
          <TabDisciplinas
            key={searchDisciplinas ?? ''}
            can={can.disciplinas}
            turma={turma}
            disciplinas={disciplinas.data}
            search={searchDisciplinas}
            anoLectivoId={anoLectivoId}
            params={params}
            redirectTo={window.location.href}
            pagination={disciplinas.meta}
            onPageChange={disciplinasPagination.handlePageChange}
            anoLectivoSelecionado={anoLectivoSelecionado}
          />
        </TabsContent>

        {classe?.nome === '13ª' && (
          <TabsContent value="grupos-pap" className="mt-2 space-y-4">
            <TabGruposPAP
              key={searchGrupos ?? ''}
              can={can.grupos}
              turma={turma.data}
              grupos={grupos.data}
              search={searchGrupos}
              params={params}
              pagination={grupos.meta}
              onPageChange={gruposPagination.handlePageChange}
            />
          </TabsContent>
        )}

        {totalRecurso > 0 && (
          <TabsContent value="recurso" className="mt-2 space-y-4">
            <TabRecurso
              disciplinas={pautaRecurso?.disciplinas?.data ?? []}
              params={params}
              pagination={pautaRecurso?.disciplinas ?? null}
              onPageChange={recursosPagination.handlePageChange}
              podeLancarRecurso={pode_lancar_recurso}
            />
          </TabsContent>
        )}
      </Tabs>
    </div>
  );
}
