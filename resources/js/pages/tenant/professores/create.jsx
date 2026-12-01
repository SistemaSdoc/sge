import { useForm } from '@inertiajs/react';
import { ProfessorForm } from './components/professor-form';
import {
  store,
  index as mobileHeaderParent,
} from '@/actions/App/Http/Controllers/Tenant/ProfessorController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Create() {
  const { post, data, setData, processing, errors } = useForm({
    nome: '',
    bi: '',
    telefone: '',
    email: '',
    especialidade: '',
    nivel_academico: '',
  });

  setMobileHeader({
    title: 'Adicionar professor',
    backUrl: mobileHeaderParent().url,
  });
  return (
    <ProfessorForm
      title="Adicionar Professor"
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
