import { Head } from '@inertiajs/react';
import { PagamentosForm } from './components/pagamentos-form';

export default function Create({
  alunos,
  itensPagaveis,
  paidRecord,
  pendenciasComMulta,
  pendenciasAluno,
  temDividasPendentes,
  alunoInicialId,
  itemPagavelInicialId,
  solicitacaoDocumentoInicialId,
  voltarParaPedidosDocumento,
  avisoEmolumentoPedido,
}) {
  return (
    <>
      <Head title="Novo Pagamento" />

      <PagamentosForm
        alunos={alunos}
        itensPagaveis={itensPagaveis}
        paidRecord={paidRecord}
        pendenciasComMulta={pendenciasComMulta}
        pendenciasAluno={pendenciasAluno}
        temDividasPendentes={temDividasPendentes}
        alunoInicialId={alunoInicialId}
        itemPagavelInicialId={itemPagavelInicialId}
        solicitacaoDocumentoInicialId={solicitacaoDocumentoInicialId}
        voltarParaPedidosDocumento={voltarParaPedidosDocumento}
        avisoEmolumentoPedido={avisoEmolumentoPedido}
      />
    </>
  );
}
