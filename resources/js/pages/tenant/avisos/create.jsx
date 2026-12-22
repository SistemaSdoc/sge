import { useForm } from '@inertiajs/react';
import { AvisoForm } from './components/aviso-form';
import {
  store,
  index as mobileHeaderParent,
} from '@/actions/App/Http/Controllers/Tenant/AvisoController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Create() {
  const { post, data, setData, processing, errors } = useForm({
    titulo: '',
    descricao: '',
    tipo: '',
    data: '',
    ativo: true,
    destinatario: '',
  });

  setMobileHeader({
    title: 'Adicionar aviso',
    backUrl: mobileHeaderParent().url,
  });

  return (
    <AvisoForm
      title="Adicionar Aviso"
      data={data}
      setData={setData}
      errors={errors}
      processing={processing}
      submitFn={(e) => {
        e.preventDefault();
        post(store().url);
      }}
    />
  );
}
