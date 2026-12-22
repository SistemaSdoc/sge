import { Head } from '@inertiajs/react';
import { PagamentosForm } from './components/pagamentos-form';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';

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
  setMobileHeader({
    title: 'Novo Pagamento',
    backUrl: mobileHeaderParent().url,
  });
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
