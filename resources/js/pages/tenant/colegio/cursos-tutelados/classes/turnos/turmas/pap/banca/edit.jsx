import { Form, useForm } from '@inertiajs/react';
import { router, usePage } from '@inertiajs/react';
import { update } from '@/actions/App/Http/Controllers/Tenant/Colegios/BancaJuriPapController';
import { show } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/GrupoPapController';
import { CreateForm } from './components/create.form';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';
import { show as mobileHeaderDestination } from '@/routes/tenant/dashboard/colegios/cursos/classes/turnos/turmas/pap';

export default function Edit() {
  const {
    instituicao,
    colegio,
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
    professor_externo_tenant_id: bancaJuriPap.professor_externo_tenant_id ?? '',
    funcao: bancaJuriPap.funcao ?? '',
  });

  const mobileHeaderPage = usePage().props;
  setMobileHeader({
    title: 'Editar jurado da banca',
    backUrl: mobileHeaderDestination.url(
      mobileHeaderPage.params ?? mobileHeaderPage,
    ),
  });
  return (
    <Form
      {...update.form({
        colegio: colegio.id,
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
        professor_externo_tenant_id: data.professor_externo_tenant_id,
        funcao: data.funcao,
      })}
      onSuccess={() =>
        router.visit(
          show.url({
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
        />
      )}
    </Form>
  );
}
