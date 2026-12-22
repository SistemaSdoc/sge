import { useForm } from '@inertiajs/react';
import { CursoForm } from './components/curso-form';
import {
  store,
  index as mobileHeaderParent,
} from '@/actions/App/Http/Controllers/Central/CursoController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Create({ can = {} }) {
  const { post, data, setData, processing, errors } = useForm({
    nome: '',
    duracao_anos: '',
    descricao: '',
  });

  setMobileHeader({
    title: 'Adicionar curso',
    backUrl: mobileHeaderParent().url,
  });

  return (
    <CursoForm
      title="Adicionar Curso"
      data={data}
      setData={setData}
      errors={errors}
      processing={processing}
      can={can}
      submitFn={(e) => {
        e.preventDefault();
        post(store().url);
      }}
    />
  );
}
