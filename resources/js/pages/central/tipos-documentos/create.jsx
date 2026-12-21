import { Head, useForm } from '@inertiajs/react';
import { store } from '@/actions/App/Http/Controllers/Central/TipoDocumentoController';
import { TipoDocumentoForm } from './components/tipo-documento-form';

export default function Create({ categorias }) {
  const { post, data, setData, processing, errors } = useForm({
    codigo: '',
    nome: '',
    categoria: '',
    descricao: '',
    ativo: true,
  });

  return (
    <>
      <Head title="Adicionar tipo de documento" />
      <TipoDocumentoForm
        title="Adicionar tipo de documento"
        description="Registe um tipo no catálogo central. A emissão depende de um fluxo suportado."
        categorias={categorias}
        data={data}
        setData={setData}
        errors={errors}
        processing={processing}
        onSubmit={(event) => {
          event.preventDefault();
          post(store().url);
        }}
      />
    </>
  );
}