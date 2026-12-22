import { useForm } from '@inertiajs/react';
import { ClasseForm } from './components/classe-form';
import {
  store,
  index as mobileHeaderParent,
} from '@/actions/App/Http/Controllers/Tenant/ClasseController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Create({ can = {} }) {
  const { post, data, setData, processing, errors } = useForm({
    nome: '',
    ordem: '',
  });

  setMobileHeader({
    title: 'Adicionar classe',
    backUrl: mobileHeaderParent().url,
  });

  return (
    <ClasseForm
      title="Adicionar Classe"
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
