import { Head, useForm } from '@inertiajs/react';
import {
  index,
  update,
} from '@/actions/App/Http/Controllers/Central/CursoController';
import { setMobileHeader } from '@/utils/mobile-header';
import { CursoForm } from './components/curso-form';

export default function Edit({ curso }) {
  setMobileHeader({ title: 'Editar curso', backUrl: index().url });
  const { put, data, setData, processing, errors } = useForm({
    nome: curso.nome,
    descricao: curso.descricao ?? '',
    duracao_anos: curso.duracao_anos,
    status: curso.status,
  });

  return (
    <>
      <Head title="Editar curso" />

      <CursoForm
        title="Editar curso"
        description="Actualize os dados do curso no catálogo central."
        submitLabel="Actualizar"
        processingLabel="Actualizando"
        data={data}
        setData={setData}
        errors={errors}
        processing={processing}
        onSubmit={(event) => {
          event.preventDefault();
          put(update(curso.id).url);
        }}
      />
    </>
  );
}
