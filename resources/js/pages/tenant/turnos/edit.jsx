import { useForm } from '@inertiajs/react';
import { TurnoForm } from './components/turno-form';
import {
  update,
  index as mobileHeaderParent,
} from '@/actions/App/Http/Controllers/Tenant/TurnoController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Edit({ can = {}, turno }) {
  const { put, data, setData, processing, errors } = useForm({
    nome: turno.nome,
  });

  setMobileHeader({ title: 'Editar turno', backUrl: mobileHeaderParent().url });
  return (
    <TurnoForm
      title="Editar Turno"
      data={data}
      setData={setData}
      errors={errors}
      processing={processing}
      can={can}
      submitFn={(e) => {
        e.preventDefault();
        put(update(turno.id).url);
      }}
    />
  );
}
