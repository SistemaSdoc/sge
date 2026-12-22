import { Form } from '@inertiajs/react';
import { usePage, router } from '@inertiajs/react';
import { useState } from 'react';

import {
  update,
  index as mobileHeaderParent,
} from '@/actions/App/Http/Controllers/Tenant/CursoTuteladoProfessorController';
import { show } from '@/actions/App/Http/Controllers/Tenant/CursoTuteladoController';

import ProfessorForm from './components/professor-form';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Edit() {
  const { vinculo, instituicaoId, cursoTuteladoId } = usePage().props;

  const [tipo, setTipo] = useState(vinculo.tipo);
  const [coordenador, setCoordenador] = useState(vinculo.coordenador ?? false);
  const [opap, setOpap] = useState(vinculo.opap ?? false);
  const [grupo_disciplinar, setGrupoDisciplinar] = useState(
    vinculo.grupo_disciplinar ?? 'nenhum',
  );

  setMobileHeader({
    title: 'Editar professor',
    backUrl: mobileHeaderParent.url({
      instituicao: instituicaoId,
      cursoTutelado: cursoTuteladoId,
    }),
  });
  return (
    <Form
      {...update.form({
        instituicao: instituicaoId,
        cursoTutelado: cursoTuteladoId,
        professor: vinculo.id,
      })}
      transform={(data) => ({
        ...data,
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
          mode="edit"
          courseUrl={
            show({
              instituicao: instituicaoId,
              cursoTutelado: cursoTuteladoId,
            }).url
          }
          professorNome={vinculo.nome}
          tipo={tipo}
          setTipo={setTipo}
          coordenador={coordenador}
          setCoordenador={setCoordenador}
          opap={opap}
          setOpap={setOpap}
          grupo_disciplinar={grupo_disciplinar}
          setGrupoDisciplinar={setGrupoDisciplinar}
          errors={errors}
          processing={processing}
        />
      )}
    </Form>
  );
}
