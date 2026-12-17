import { useForm } from '@inertiajs/react';
import { InstituicaoForm } from './components/instituicao-form';
import {
  update,
  index as mobileHeaderParent,
} from '@/actions/App/Http/Controllers/Tenant/InstituicaoController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Edit({ can = {}, instituicao, logoUrl, localizacao }) {
  const { put, data, setData, processing, errors } = useForm({
    nome: instituicao.nome,
    sigla: instituicao.sigla,
    tipo: instituicao.tipo,
    telefone: instituicao.telefone,
    email: instituicao.email,
    provincia: instituicao.provincia ?? '',
    municipio: instituicao.municipio ?? '',
    endereco: instituicao.endereco,
    logo: null,
  });

  setMobileHeader({
    title: 'Editar instituição',
    backUrl: mobileHeaderParent().url,
  });
  return (
    <InstituicaoForm
      title="Editar Instituição"
      data={data}
      setData={setData}
      errors={errors}
      processing={processing}
      can={can}
      submitLabel="Actualizar"
      logoUrl={logoUrl}
      localizacao={localizacao}
      submitFn={(e) => {
        e.preventDefault();
        put(update(instituicao.id).url, {
          forceFormData: true,
        });
      }}
    />
  );
}
