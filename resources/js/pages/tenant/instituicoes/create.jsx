import { useForm } from '@inertiajs/react';
import { InstituicaoForm } from './components/instituicao-form';
import {
  store,
  index as mobileHeaderParent,
} from '@/actions/App/Http/Controllers/Tenant/InstituicaoController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Create({ can = {} }) {
  const { post, data, setData, processing, errors } = useForm({
    nome: '',
    sigla: '',
    tipo: '',
    telefone: '',
    email: '',
    endereco: '',
    logo: null,
  });

  setMobileHeader({
    title: 'Adicionar instituição',
    backUrl: mobileHeaderParent().url,
  });
  return (
    <InstituicaoForm
      title="Adicionar Instituição"
      data={data}
      setData={setData}
      errors={errors}
      processing={processing}
      submitLabel="Adicionar"
      can={can}
      submitFn={(e) => {
        e.preventDefault();
        post(store().url, {
          forceFormData: true,
        });
      }}
    />
  );
}
