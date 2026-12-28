import { useForm } from '@inertiajs/react';
import {
  index,
  update,
} from '@/actions/App/Http/Controllers/Central/TenantController';
import { setMobileHeader } from '@/utils/mobile-header';
import { TenantForm } from './components/tenant-form';

export default function Edit({
  can = {},
  tenant,
  provincias = [],
  municipiosPorProvincia = {},
}) {
  setMobileHeader({ title: 'Editar Instituição', backUrl: index().url });

  const { put, data, setData, processing, errors } = useForm({
    nome: tenant.nome ?? '',
    sigla: tenant.sigla ?? '',
    domain: tenant.domain ?? '',
    tipo: tenant.tipo ?? '',
    provincia: tenant.provincia ?? '',
    municipio: tenant.municipio ?? '',
    user_nome: tenant.user_nome ?? '',
    user_email: tenant.user_email ?? '',
  });

  return (
    <TenantForm
      title="Editar Instituição"
      description="Edite os dados da instituição abaixo"
      data={data}
      setData={setData}
      errors={errors}
      processing={processing}
      processingLabel="Salvando alterações"
      submitLabel="Salvar alterações"
      can={can}
      submitFn={(e) => {
        e.preventDefault();
        put(update(tenant.id).url);
      }}
      provincias={provincias}
      municipiosPorProvincia={municipiosPorProvincia}
    />
  );
}