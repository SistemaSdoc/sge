import { useForm, usePage } from '@inertiajs/react';
import { CursoForm } from './components/forms/edit.form';
import {
  update,
  index as mobileHeaderParent,
} from '@/actions/App/Http/Controllers/Tenant/CursoTuteladoController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Edit({
  instituicao,
  cursoTutelado,
  classes,
  niveisEnsino,
  tenantsTutores,
}) {
  const { data, setData, put, processing, errors } = useForm({
    nivel_ensino_id: cursoTutelado?.nivel_ensino_id ?? '',
    tenant_tutor_id: cursoTutelado?.tenant_tutor_id ?? '',
    classes: Array.isArray(cursoTutelado?.classes) ? cursoTutelado.classes : [],
  });

  const herancaInicial = cursoTutelado?.tenant_tutor_id
    ? {
        nivel_ensino_id: cursoTutelado.nivel_ensino_id,
        nivel_ensino_nome: cursoTutelado.nivel_ensino_nome,
        classes: cursoTutelado.classes_detalhes ?? [],
      }
    : null;

  const parms = {
    instituicao,
    cursoTutelado,
  };

  const handleSubmit = (e) => {
    e.preventDefault();

    put(update(parms).url, { preserveScroll: true });
  };

  setMobileHeader({
    title: 'Editar curso tutelado',
    backUrl: mobileHeaderParent.url(usePage().props.params ?? usePage().props),
  });
  return (
    <div className="mx-auto w-full max-w-5xl">
      <CursoForm
        title="Editar curso tutelado"
        instituicao={instituicao}
        classes={classes}
        niveisEnsino={niveisEnsino}
        tenantsTutores={tenantsTutores}
        data={data}
        setData={setData}
        errors={errors}
        processing={processing}
        onSubmit={handleSubmit}
        tutelaPendente={cursoTutelado?.tutela_pendente}
        cursoId={cursoTutelado.curso_id}
        herancaInicial={herancaInicial}
        classesDetalhes={cursoTutelado.classes_detalhes ?? []}
      />
    </div>
  );
}
