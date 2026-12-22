import { useForm } from '@inertiajs/react';
import { ItensForm } from './components/itens-form';
import {
  store,
  index as mobileHeaderParent,
} from '@/actions/App/Http/Controllers/Tenant/ItemPagavelController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Create({ cursosClasse, instituicaoTipo, tiposDocumento }) {
  const isColegio = instituicaoTipo === 'colegio';
  const { post, data, setData, processing, errors } = useForm({
    nome: '',
    tipo: isColegio ? 'financeiro' : 'documento', // ← inicializa conforme o tipo
    descricao: '',
    valor: '',
    frequencia: '',
    curso_classe_id: '',
    ativo: true,
  });

  setMobileHeader({
    title: 'Adicionar item pagável',
    backUrl: mobileHeaderParent().url,
  });
  return (
    <ItensForm
      title="Novo Emolumento Escolar"
      submitLabel="Criar emolumento"
      data={data}
      setData={setData}
      errors={errors}
      processing={processing}
      cursosClasse={cursosClasse}
      tiposDocumento={tiposDocumento}
      instituicaoTipo={instituicaoTipo}
      submitFn={(e) => {
        e.preventDefault();
        post(store().url);
      }}
    />
  );
}
