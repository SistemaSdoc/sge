import { Form, useForm, usePage } from '@inertiajs/react';
import {
  index as bancaIndex,
  store,
} from '@/actions/App/Http/Controllers/Tenant/Pap/BancaJuriPapController';
import { BancaJuriForm } from './components/banca-juri-form';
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
    professores,
    funcoes,
  } = usePage().props;

  const { data, setData, errors, processing } = useForm({
    professor_id: '',
    funcao: '',
  });

  const mobileHeaderPage = usePage().props;
  setMobileHeader({
    title: 'Adicionar banca',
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
      transform={(formData) => ({
        ...formData,
        professor_id: data.professor_id,
        funcao: data.funcao,
      })}
    >
      {({ errors: formErrors, processing: formProcessing }) => (
        <BancaJuriForm
          data={data}
          setData={setData}
          errors={{ ...formErrors, ...errors }}
          processing={formProcessing || processing}
          canSubmit={Boolean(data.professor_id && data.funcao)}
          professores={professores}
          funcoes={funcoes}
          grupoPapUrl={show.url({
            instituicao: instituicao.id,
            cursoTutelado: cursoTutelado.id,
            cursoClasse: cursoClasse.id,
            cursoClasseTurno: cursoClasseTurno.id,
            turma: turma.id,
            grupoPap: grupoPap.id,
          })}
          // title="Adicionar membro à banca de defesa"
          // description="Selecione um professor e defina a sua função na banca de defesa do grupo PAP."
          // submitLabel="Adicionar"
          // processingLabel="A adicionar..."
          // backUrl={bancaIndex.url(grupoPap.id)}
        />
      )}
    </Form>
  );
}

Create.layout = (props) => [PapGroupLayout, { grupo: props?.grupoPap ?? {} }];
