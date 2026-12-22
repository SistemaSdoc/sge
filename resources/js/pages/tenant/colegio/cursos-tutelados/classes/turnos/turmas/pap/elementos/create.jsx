import { Form } from '@inertiajs/react';
import { router, usePage } from '@inertiajs/react';
import {
  store,
  index as mobileHeaderParent,
} from '@/actions/App/Http/Controllers/Tenant/Pap/ElementoGrupoPapController';
import { show } from '@/actions/App/Http/Controllers/Tenant/Pap/GrupoPapController';
import { useState } from 'react';
import { CreateForm } from './components/create.form';
import { setMobileHeader } from '@/utils/mobile-header';
import { show as mobileHeaderDestination } from '@/routes/tenant/dashboard/colegios/cursos/classes/turnos/turmas/pap';

export default function Create() {
  const {
    instituicao,
    cursoTutelado,
    cursoClasse,
    cursoClasseTurno,
    turma,
    grupoPap,
    alunos,
  } = usePage().props;

  const [alunoIds, setAlunoIds] = useState([]);

  const mobileHeaderPage = usePage().props;
  setMobileHeader({
    title: 'Adicionar elemento ao grupo',
    backUrl: mobileHeaderDestination.url(
      mobileHeaderPage.params ?? mobileHeaderPage,
    ),
  });
  return (
    <Form
      {...store.form({
        instituicao: instituicao.id,
        cursoTutelado: cursoTutelado.id,
        cursoClasse: cursoClasse.id,
        cursoClasseTurno: cursoClasseTurno.id,
        turma: turma.id,
        grupoPap: grupoPap.id,
      })}
      transform={(data) => ({
        ...data,
        alunos: alunoIds,
      })}
      onSuccess={() =>
        router.visit(
          show.url({
            instituicao: instituicao.id,
            cursoTutelado: cursoTutelado.id,
            cursoClasse: cursoClasse.id,
            cursoClasseTurno: cursoClasseTurno.id,
            turma: turma.id,
            grupoPap: grupoPap.id,
          }),
        )
      }
    >
      {({ errors, processing }) => (
        <CreateForm
          errors={errors}
          processing={processing}
          alunos={alunos}
          alunoIds={alunoIds}
          setAlunoIds={setAlunoIds}
        />
      )}
    </Form>
  );
}
