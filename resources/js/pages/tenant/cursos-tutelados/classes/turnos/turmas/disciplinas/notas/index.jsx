import { usePage } from '@inertiajs/react';
import NotasTable from './components/notas-table';
import { usePagination } from '@/hooks/use-pagination';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';
import { index as mobileHeaderDestination } from '@/routes/tenant/dashboard/instituicoes/cursos-tutelados/classes/turnos/turmas/disciplinas';

export default function Index() {
  const mobileHeaderPage = usePage().props;
  const {
    instituicao,
    cursoTutelado,
    cursoClasse,
    cursoClasseTurno,
    turma,
    disciplina,
    tdp,
    alunos,
    can,
    periodos_disponiveis,
    pode_lancar_notas,
    todos_disponiveis,
  } = usePage().props;
  const alunosPagination = usePagination('alunos');

  setMobileHeader({
    title: 'Notas da disciplina',
    backUrl: mobileHeaderDestination.url(
      mobileHeaderPage.params ?? mobileHeaderPage,
    ),
  });
  return (
    <div className="mx-auto w-full max-w-6xl space-y-6 p-6">
      <NotasTable
        alunos={alunos}
        disciplina={disciplina}
        tdpId={tdp}
        instituicao={instituicao}
        cursoTutelado={cursoTutelado}
        cursoClasse={cursoClasse}
        cursoClasseTurno={cursoClasseTurno}
        pagination={{
          current_page: alunos.current_page,
          last_page: alunos.last_page,
        }}
        onPageChange={alunosPagination.handlePageChange}
        turma={turma}
        can={can}
        periodosDisponiveis={periodos_disponiveis}
        podeLancarNotas={pode_lancar_notas}
        todosDisponiveis={todos_disponiveis}
      />
    </div>
  );
}
