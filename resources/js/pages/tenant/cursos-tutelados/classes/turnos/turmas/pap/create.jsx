import { Form } from '@inertiajs/react';
import { router, usePage } from '@inertiajs/react';
import { store } from '@/actions/App/Http/Controllers/Tenant/Pap/GrupoPapController';
import { show } from '@/actions/App/Http/Controllers/Tenant/ClasseTurnoTurmaController';
import GrupoPapForm from './components/grupo-pap-form';
import { useState } from 'react';
import { index as mobileHeaderPapIndex } from '@/routes/tenant/dashboard/instituicoes/cursos-tutelados/classes/turnos/turmas/pap';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Create() {
  const {
    instituicao,
    cursoTutelado,
    cursoClasse,
    cursoClasseTurno,
    turma,
    form,
  } = usePage().props;

  const [professorTutorId, setProfessorTutorId] = useState(undefined);
  const [alunoIds, setAlunoIds] = useState([]);

  const mobileHeaderPage = usePage().props;
  setMobileHeader({
    title: 'Criar grupo PAP',
    backUrl: mobileHeaderPapIndex.url(
      mobileHeaderPage.params ?? mobileHeaderPage,
    ),
  });
  return (
    <Form
      action={store({
        instituicao: instituicao.id,
        cursoTutelado: cursoTutelado.id,
        cursoClasse: cursoClasse.id,
        cursoClasseTurno: cursoClasseTurno.id,
        turma: turma.id,
      })}
      transform={(data) => ({
        ...data,
        professor_tutor_id: professorTutorId,
        alunos: alunoIds,
      })}
      onSuccess={() =>
        router.visit(
          show({
            instituicao: instituicao.id,
            cursoTutelado: cursoTutelado.id,
            cursoClasse: cursoClasse.id,
            cursoClasseTurno: cursoClasseTurno.id,
            turma: turma.id,
          }),
        )
      }
    >
      {({ errors, processing }) => (
        <GrupoPapForm
          title="Criar grupo PAP"
          description="Defina o nome do grupo PAP e selecione os alunos que farão parte dele."
          backUrl={
            show({
              instituicao: instituicao.id,
              cursoTutelado: cursoTutelado.id,
              cursoClasse: cursoClasse.id,
              cursoClasseTurno: cursoClasseTurno.id,
              turma: turma.id,
            }).url
          }
          errors={errors}
          processing={processing}
          alunos={form.alunos}
          alunoIds={alunoIds}
          setAlunoIds={setAlunoIds}
        />
      )}
    </Form>
  );
}
