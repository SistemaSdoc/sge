import { Form } from '@inertiajs/react';
import { usePage } from '@inertiajs/react';
import {
  show as grupoPapShow,
  update,
} from '@/actions/App/Http/Controllers/Tenant/Pap/GrupoPapController';
import GrupoPapForm from './components/grupo-pap-form';
import { useState } from 'react';
import PapGroupLayout from '@/layouts/pap-group/index';
import { show as mobileHeaderPapShow } from '@/routes/tenant/dashboard/instituicoes/cursos-tutelados/classes/turnos/turmas/pap';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Edit() {
  const {
    instituicao,
    cursoTutelado,
    cursoClasse,
    cursoClasseTurno,
    turma,
    form,
    podeAlterarTutor,
  } = usePage().props;
  console.log({ podeAlterarTutor, grupoPap: form?.grupoPap });
  const [nomeGrupo, setNomeGrupo] = useState(form.grupoPap.nome_grupo ?? '');

  const [professorTutorId, setProfessorTutorId] = useState(
    form.grupoPap.professor_tutor_id,
  );

  const [alunoIds, setAlunoIds] = useState(
    form.grupoPap.alunos?.map((id) => String(id)) ?? [],
  );

  const mobileHeaderPage = usePage().props;
  setMobileHeader({
    title: 'Editar grupo PAP',
    backUrl: mobileHeaderPapShow.url(
      mobileHeaderPage.grupoPap?.id ??
        mobileHeaderPage.form?.grupoPap?.id ??
        mobileHeaderPage.params?.grupoPap ??
        mobileHeaderPage.grupo?.id,
    ),
  });
  return (
    <Form
      action={update({
        instituicao: instituicao.id,
        cursoTutelado: cursoTutelado.id,
        cursoClasse: cursoClasse.id,
        cursoClasseTurno: cursoClasseTurno.id,
        turma: turma.id,
        grupoPap: form.grupoPap.id,
      })}
      transform={(data) => ({
        ...data,
        nome_grupo: nomeGrupo,
        professor_tutor_id: professorTutorId,
        alunos: alunoIds,
      })}
    >
      {({ errors, processing }) => (
        <GrupoPapForm
          title="Editar grupo PAP"
          description="Altere o nome do grupo PAP, os alunos e, se tiver autorização, o professor tutor."
          backLabel="Voltar à visão geral"
          submitLabel="Salvar alterações"
          processingLabel="A salvar alterações..."
          backUrl={grupoPapShow.url({
            instituicao: instituicao.id,
            cursoTutelado: cursoTutelado.id,
            cursoClasse: cursoClasse.id,
            cursoClasseTurno: cursoClasseTurno.id,
            turma: turma.id,
            grupoPap: form.grupoPap.id,
          })}
          errors={errors}
          processing={processing}
          professores={form.professores}
          alunos={form.alunos}
          nomeGrupo={nomeGrupo}
          setNomeGrupo={setNomeGrupo}
          professorTutorId={professorTutorId}
          setProfessorTutorId={setProfessorTutorId}
          alunoIds={alunoIds}
          setAlunoIds={setAlunoIds}
          grupoPap={form.grupoPap}
          podeAlterarTutor={podeAlterarTutor}
        />
      )}
    </Form>
  );
}

Edit.layout = (props) => {
  const grupoPap = props?.form?.grupoPap;
  const grupo = grupoPap
    ? {
        id: grupoPap.id,
        nome: grupoPap.nome_grupo,
        turma: props?.turma,
      }
    : {};

  return [PapGroupLayout, { grupo }];
};
