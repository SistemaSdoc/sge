import { usePage } from '@inertiajs/react';
import { useProfessorForm } from '@/hooks/use-professor-form';
import ProfessorForm from './components/professor-form';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';
import { index as mobileHeaderDestination } from '@/routes/tenant/dashboard/instituicoes/cursos-tutelados/classes/turnos/turmas/disciplinas';

export default function Create() {
  const mobileHeaderPage = usePage().props;
  const {
    instituicao,
    cursoTutelado,
    cursoClasse,
    cursoClasseTurno,
    turma,
    classeTurnoDisciplina,
    professores,
    disciplinas,
    anoLectivoId,
    anosLectivos,
  } = usePage().props;

  const routeParams = {
    instituicao,
    cursoTutelado,
    cursoClasse,
    cursoClasseTurno,
    turma,
    classeTurnoDisciplina,
  };

  const { data, setData, errors, submit } = useProfessorForm(
    routeParams,
    classeTurnoDisciplina,
    anoLectivoId,
  );

  setMobileHeader({
    title: 'Atribuir professor',
    backUrl: mobileHeaderDestination.url(
      mobileHeaderPage.params ?? mobileHeaderPage,
    ),
  });
  return (
    <ProfessorForm
      disciplinas={disciplinas ?? []}
      professores={professores ?? []}
      data={data}
      setData={setData}
      errors={errors}
      processing={false}
      submitFn={submit}
      anosLectivos={anosLectivos ?? []}
    />
  );
}
