import { Form, useForm, usePage } from '@inertiajs/react';
import {
  index as bancaIndex,
  update,
} from '@/actions/App/Http/Controllers/Tenant/Pap/BancaJuriPapController';
import { BancaJuriForm } from './components/banca-juri-form';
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
    grupoPap,
    bancaJuriPap,
    professores,
    funcoes,
  } = usePage().props;

  const { data, setData, errors, processing } = useForm({
    professor_id: bancaJuriPap.professor_id ?? '',
    funcao: bancaJuriPap.funcao ?? '',
  });

  const mobileHeaderPage = usePage().props;
  setMobileHeader({
    title: 'Editar banca',
    backUrl: mobileHeaderPapShow.url(
      mobileHeaderPage.grupoPap?.id ??
        mobileHeaderPage.form?.grupoPap?.id ??
        mobileHeaderPage.params?.grupoPap ??
        mobileHeaderPage.grupo?.id,
    ),
  });
  return (
    <Form
      {...update.form({
        instituicao: instituicao.id,
        cursoTutelado: cursoTutelado.id,
        cursoClasse: cursoClasse.id,
        cursoClasseTurno: cursoClasseTurno.id,
        turma: turma.id,
        grupoPap: grupoPap.id,
        bancaJuriPap: bancaJuriPap.id,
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
          professores={professores}
          funcoes={funcoes}
          title="Editar membro da banca de defesa"
          description="Altere o professor ou a função atribuída na banca de defesa do grupo PAP."
          submitLabel="Salvar alterações"
          processingLabel="A salvar alterações..."
          backUrl={bancaIndex.url(grupoPap.id)}
        />
      )}
    </Form>
  );
}

Edit.layout = (props) => [PapGroupLayout, { grupo: props?.grupoPap ?? {} }];
