import { useForm } from '@inertiajs/react';
import { TurnoForm } from './components/turno-form';
import {
  store,
  index as mobileHeaderParent,
} from '@/actions/App/Http/Controllers/Tenant/TurnoController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Create({ can = {} }) {
  const { post, data, setData, processing, errors } = useForm({
    nome: '',
  });

  setMobileHeader({
    title: 'Adicionar turno',
    backUrl: mobileHeaderParent().url,
  });
  return (
    <TurnoForm
      title="Adicionar Turno"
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
