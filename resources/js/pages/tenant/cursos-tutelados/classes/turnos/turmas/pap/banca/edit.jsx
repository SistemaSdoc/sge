import { Form, useForm, usePage } from '@inertiajs/react';
import { update } from '@/actions/App/Http/Controllers/Tenant/Pap/BancaJuriPapController';
import { update as updateColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/BancaJuriPapController';
import { BancaJuriForm } from './components/banca-juri-form';
import PapGroupLayout from '@/layouts/pap-group/index';
import { setMobileHeader } from '@/utils/mobile-header';
import { urlGrupoPap } from '@/utils/pap-group-routes';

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
    params: routeParams,
    routeContext = 'instituicao',
  } = usePage().props;
  const params = routeParams ?? {
    instituicao: instituicao.id,
    cursoTutelado: cursoTutelado.id,
    cursoClasse: cursoClasse.id,
    cursoClasseTurno: cursoClasseTurno.id,
    turma: turma.id,
    grupoPap: grupoPap.id,
  };
  const rotas =
    routeContext === 'colegio' ? { update: updateColegio } : { update };

  const { data, setData, errors, processing } = useForm({
    professor_id: bancaJuriPap.professor_id ?? '',
    professor_externo_tenant_id: bancaJuriPap.professor_externo_tenant_id ?? '',
    funcao: bancaJuriPap.funcao ?? '',
  });

  setMobileHeader({
    title: 'Editar banca',
    backUrl: urlGrupoPap('banca', routeContext, params),
  });
  return (
    <Form
      {...rotas.update.form({
        ...params,
        bancaJuriPap: bancaJuriPap.id,
      })}
      transform={(formData) => ({
        ...formData,
        professor_id: data.professor_id,
        professor_externo_tenant_id: data.professor_externo_tenant_id,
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
          backUrl={urlGrupoPap('banca', routeContext, params)}
        />
      )}
    </Form>
  );
}

Edit.layout = (props) => [
  PapGroupLayout,
  { grupo: props?.grupo ?? props?.grupoPap ?? {} },
];
