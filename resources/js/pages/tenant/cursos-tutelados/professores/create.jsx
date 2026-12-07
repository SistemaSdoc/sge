import { Form } from '@inertiajs/react';
import { router, usePage } from '@inertiajs/react';
import {
  store,
  index as mobileHeaderParent,
} from '@/actions/App/Http/Controllers/Tenant/CursoTuteladoProfessorController';
import { show } from '@/actions/App/Http/Controllers/Tenant/CursoTuteladoController';
import ProfessorForm from './components/professor-form';
import { useState } from 'react';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Create() {
  const { professores, instituicaoId, cursoTuteladoId } = usePage().props;
  const [professorId, setProfessorId] = useState('');
  const [tipo, setTipo] = useState('principal');
  const [coordenador, setCoordenador] = useState(false);
  const [opap, setOpap] = useState(false);
  const [grupo_disciplinar, setGrupoDisciplinar] = useState('nenhum');

  setMobileHeader({
    title: 'Adicionar professor',
    backUrl: mobileHeaderParent.url({
      instituicao: instituicaoId,
      cursoTutelado: cursoTuteladoId,
    }),
  });
  return (
    <Form
      {...store.form({
        instituicao: instituicaoId,
        cursoTutelado: cursoTuteladoId,
      })}
      transform={(data) => ({
        ...data,
        professor_id: professorId,
        tipo,
        coordenador,
        opap,
        grupo_disciplinar,
      })}
      onSuccess={() =>
        router.visit(
          show({
            instituicao: instituicaoId,
            cursoTutelado: cursoTuteladoId,
          }),
        )
      }
    >
      {({ errors, processing }) => (
        <ProfessorForm
          professores={professores}
          courseUrl={
            show({
              instituicao: instituicaoId,
              cursoTutelado: cursoTuteladoId,
            }).url
          }
          professorId={professorId}
          setProfessorId={setProfessorId}
          coordenador={coordenador}
          setCoordenador={setCoordenador}
          tipo={tipo}
          setTipo={setTipo}
          grupo_disciplinar={grupo_disciplinar}
          setGrupoDisciplinar={setGrupoDisciplinar}
          opap={opap}
          setOpap={setOpap}
          errors={errors}
          processing={processing}
        />
      )}
    </Form>
  );
}
