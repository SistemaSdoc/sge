import { Head, useForm } from '@inertiajs/react';
import { update } from '@/actions/App/Http/Controllers/Central/TipoDocumentoController';
import { TipoDocumentoForm } from './components/tipo-documento-form';

export default function Edit({ tipoDocumento, categorias }) {
  const { put, data, setData, processing, errors } = useForm({
    nome: tipoDocumento.nome,
    categoria: tipoDocumento.categoria,
    descricao: tipoDocumento.descricao ?? '',
    ativo: tipoDocumento.ativo,
  });

  return (
    <>
      <Head title="Editar tipo de documento" />
      <TipoDocumentoForm
        title="Editar tipo de documento"
        description="O código do tipo é estável para preservar os pedidos e configurações existentes."
        categorias={categorias}
        codigo={tipoDocumento.codigo}
        editing
        data={data}
        setData={setData}
        errors={errors}
        processing={processing}
        onSubmit={(event) => {
          event.preventDefault();
          put(update(tipoDocumento.id).url);
        }}
      />
    </>
  );
}