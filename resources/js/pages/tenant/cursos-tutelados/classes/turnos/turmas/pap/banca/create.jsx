import { Form, useForm, usePage } from '@inertiajs/react';
import { store } from '@/actions/App/Http/Controllers/Tenant/Pap/BancaJuriPapController';
import { store as storeColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/BancaJuriPapController';
import PapGroupLayout from '@/layouts/pap-group/index';
import { setMobileHeader } from '@/utils/mobile-header';
import { urlGrupoPap } from '@/utils/pap-group-routes';
import { BancaJuriForm } from './components/banca-juri-form';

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
    routeContext === 'colegio' ? { store: storeColegio } : { store };

  const { data, setData, errors, processing } = useForm({
    professor_id: '',
    professor_externo_tenant_id: '',
    funcao: '',
  });

  setMobileHeader({
    title: 'Adicionar banca',
    backUrl: urlGrupoPap('banca', routeContext, params),
  });

  return (
    <Form
      {...rotas.store.form(params)}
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
          canSubmit={Boolean(data.professor_id && data.funcao)}
          professores={professores}
          funcoes={funcoes}
          title="Adicionar membro à banca de defesa"
          description="Selecione um professor e defina a sua função na banca de defesa do grupo PAP."
          submitLabel="Adicionar"
          processingLabel="A adicionar..."
          backUrl={urlGrupoPap('banca', routeContext, params)}
        />
      )}
    </Form>
  );
}

Create.layout = (props) => [
  PapGroupLayout,
  { grupo: props?.grupo ?? props?.grupoPap ?? {} },
];
