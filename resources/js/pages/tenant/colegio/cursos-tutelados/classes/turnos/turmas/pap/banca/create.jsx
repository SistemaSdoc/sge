import { Form, useForm } from '@inertiajs/react';
import { router, usePage } from '@inertiajs/react';
import { store } from '@/actions/App/Http/Controllers/Tenant/Colegios/BancaJuriPapController';
import { show } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/GrupoPapController';
import { CreateForm } from './components/create.form';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';
import { show as mobileHeaderDestination } from '@/routes/tenant/dashboard/colegios/cursos/classes/turnos/turmas/pap';

export default function Create() {
  const {
    instituicao,
    colegio,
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
    professor_externo_tenant_id: '',
    funcao: '',
  });

  const mobileHeaderPage = usePage().props;
  setMobileHeader({
    title: 'Adicionar jurado à banca',
    backUrl: mobileHeaderDestination.url(
      mobileHeaderPage.params ?? mobileHeaderPage,
    ),
  });
  return (
    <Form
      {...store.form({
        instituicao: instituicao.id,
        colegio: colegio.id,
        cursoTutelado: cursoTutelado.id,
        cursoClasse: cursoClasse.id,
        cursoClasseTurno: cursoClasseTurno.id,
        turma: turma.id,
        grupoPap: grupoPap.id,
      })}
      transform={(formData) => ({
        ...formData,
        professor_id: data.professor_id,
        professor_externo_tenant_id: data.professor_externo_tenant_id,
        funcao: data.funcao,
      })}
      onSuccess={() =>
        router.visit(
          show.url({
            instituicao: instituicao.id,
            colegio: colegio.id,
            cursoTutelado: cursoTutelado.id,
            cursoClasse: cursoClasse.id,
            cursoClasseTurno: cursoClasseTurno.id,
            turma: turma.id,
            grupoPap: grupoPap.id,
          }),
        )
      }
    >
      {({ errors: formErrors, processing: formProcessing }) => (
        <CreateForm
          data={data}
          setData={setData}
          errors={{ ...formErrors, ...errors }}
          processing={formProcessing || processing}
          professores={professores}
          funcoes={funcoes}
          grupoPapUrl={show.url({
            instituicao: instituicao.id,
            colegio: colegio.id,
            cursoTutelado: cursoTutelado.id,
            cursoClasse: cursoClasse.id,
            cursoClasseTurno: cursoClasseTurno.id,
            turma: turma.id,
            grupoPap: grupoPap.id,
          })}
        />
      )}
    </Form>
  );
}
