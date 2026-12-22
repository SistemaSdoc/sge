import { useForm, usePage } from '@inertiajs/react';
import {
  store,
  index as mobileHeaderParent,
} from '@/actions/App/Http/Controllers/Tenant/CursoTuteladoController';
import { CursoForm } from './components/forms/create.form';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Create({
  instituicao,
  classes,
  cursos,
  niveisEnsino,
  tenantsTutores,
}) {
  const { post, data, setData, processing, errors } = useForm({
    curso_id: '',
    nivel_ensino_id: '',
    classes: [],
    tenant_tutor_id: '',
  });

  const handleSubmit = (e) => {
    e.preventDefault();
    post(store({ instituicao: instituicao.id }), {
      preserveScroll: true,
    });
  };

  setMobileHeader({
    title: 'Adicionar curso tutelado',
    backUrl: mobileHeaderParent.url(usePage().props.params ?? usePage().props),
  });

  return (
    <div className="mx-auto w-full max-w-5xl p-4 md:p-6">
      <CursoForm
        title="Adicionar Curso"
        instituicao={instituicao}
        classes={classes}
        cursos={cursos}
        niveisEnsino={niveisEnsino}
        tenantsTutores={tenantsTutores}
        data={data}
        setData={setData}
        errors={errors}
        processing={processing}
        onSubmit={handleSubmit}
      />
    </div>
  );
}
