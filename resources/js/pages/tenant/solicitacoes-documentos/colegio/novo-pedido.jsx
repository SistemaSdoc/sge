import { Head, usePage } from '@inertiajs/react';

import { SolicitarCertificadoTutelaForm } from './components/solicitar-certificado-tutela-form';

export default function NovoPedidoTutelaPage() {
  const {
    alunos_elegiveis_tutela: alunosElegiveisTutela = [],
    url_lista_pedidos: urlListaPedidos,
  } = usePage().props;

  return (
    <div className="mx-auto w-full max-w-5xl p-4 md:p-6">
      <Head title="Novo pedido à tutela" />

      <SolicitarCertificadoTutelaForm
        alunos={alunosElegiveisTutela}
        urlVoltar={urlListaPedidos}
      />
    </div>
  );
}