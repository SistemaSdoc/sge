import { Form, usePage } from '@inertiajs/react';
import {
  index as elementosIndex,
  store,
} from '@/actions/App/Http/Controllers/Tenant/Pap/ElementoGrupoPapController';
import { useState } from 'react';
import { CreateForm } from './components/create.form';
import PapGroupLayout from '@/layouts/pap-group/index';
import { show as mobileHeaderPapShow } from '@/routes/tenant/dashboard/instituicoes/cursos-tutelados/classes/turnos/turmas/pap';
import { setMobileHeader } from '@/utils/mobile-header';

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
    title: 'Adicionar elementos',
    backUrl: mobileHeaderPapShow.url(
      mobileHeaderPage.grupoPap?.id ??
        mobileHeaderPage.form?.grupoPap?.id ??
        mobileHeaderPage.params?.grupoPap ??
        mobileHeaderPage.grupo?.id,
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
    >
      {({ errors, processing }) => (
        <CreateForm
          errors={errors}
          processing={processing}
          alunos={alunos}
          alunoIds={alunoIds}
          setAlunoIds={setAlunoIds}
          backUrl={elementosIndex.url(grupoPap.id)}
        />
      )}
    </Form>
  );
}

Create.layout = (props) => [PapGroupLayout, { grupo: props?.grupoPap ?? {} }];
