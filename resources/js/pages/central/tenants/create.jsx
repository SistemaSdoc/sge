import { useForm } from '@inertiajs/react';
import {
  index,
  store,
} from '@/actions/App/Http/Controllers/Central/TenantController';
import { setMobileHeader } from '@/utils/mobile-header';
import { TenantForm } from './components/tenant-form';

export default function Create({
  can = {},
  provincias = [],
  municipiosPorProvincia = {},
}) {
  setMobileHeader({
    title: 'Adicionar nova instituição',
    backUrl: index().url,
  });

  const { post, data, setData, processing, errors } = useForm({
    nome: '',
    sigla: '',
    domain: '',
    tipo: '',
    provincia: '',
    municipio: '',
    user_nome: '',
    user_email: '',
  });

  return (
    <TenantForm
      title="Adicionar nova instituição"
      description="Preencha os campos abaixo para cadastrar uma nova instituição."
      data={data}
      setData={setData}
      errors={errors}
      processing={processing}
      processingLabel="Adicionando Instituição"
      submitLabel="Adicionar Instituição"
      can={can}
      submitFn={(e) => {
        e.preventDefault();
        post(store().url);
      }}
      provincias={provincias}
      municipiosPorProvincia={municipiosPorProvincia}
    />
  );
}