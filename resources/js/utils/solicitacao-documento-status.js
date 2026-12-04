export const resolveSolicitacaoStatus = (solicitacao) => {
  if (!solicitacao) {
    return 'pendente';
  }

  if (solicitacao.fluxo_status) {
    return solicitacao.fluxo_status;
  }

  if (solicitacao.data_levantamento || solicitacao.status === 'entregue') {
    return 'entregue';
  }

  if (solicitacao.data_emissao || solicitacao.status === 'pronto') {
    return 'pronto';
  }

  if (
    solicitacao.estado_pagamento === 'pago' ||
    solicitacao.status === 'pago'
  ) {
    return 'pago';
  }

  return solicitacao.status ?? 'pendente';
};

export const resolveSolicitacaoStatusTutela = (solicitacao) => {
  const pedidoTutelado =
    solicitacao?.pedido_tutelado || solicitacao?.e_espelho_tutela;

  if (!pedidoTutelado) {
    return resolveSolicitacaoStatus(solicitacao);
  }

  return (
    {
      solicitado: 'solicitado_tutela',
      emitido: 'emitido',
      devolvido: 'devolvido',
      recebido_colegio: 'recebido_colegio',
      disponivel: 'disponivel',
      entregue: 'entregue',
    }[solicitacao.estado_tutela] ?? 'solicitado_tutela'
  );
};

export const solicitacaoDocumentoStatusLabels = {
  pendente: 'Pendente',
  aprovado: 'Aprovado',
  pago: 'Pago',
  em_preparacao: 'Em preparação',
  pronto_tutela: 'Pronto para tutela',
  solicitado_tutela: 'Solicitado à tutela',
  emitido: 'Emitido pela tutela',
  recebido_colegio: 'Recebido no colégio',
  disponivel: 'Pronto para levantamento',
  devolvido: 'Devolvido ao colégio',
  pronto: 'Pronto para levantamento',
  entregue: 'Entregue',
  rejeitado: 'Rejeitado',
};

export const solicitacaoDocumentoStatusClassNames = {
  pendente: 'bg-amber-100 text-amber-800',
  aprovado: 'bg-green-100 text-green-800',
  pago: 'bg-blue-100 text-blue-800',
  em_preparacao: 'bg-cyan-100 text-cyan-800',
  pronto_tutela: 'bg-cyan-100 text-cyan-800',
  solicitado_tutela: 'bg-indigo-100 text-indigo-800',
  emitido: 'bg-violet-100 text-violet-800',
  recebido_colegio: 'bg-teal-100 text-teal-800',
  disponivel: 'bg-violet-100 text-violet-800',
  devolvido: 'bg-orange-100 text-orange-800',
  pronto: 'bg-violet-100 text-violet-800',
  entregue: 'bg-emerald-100 text-emerald-800',
  rejeitado: 'bg-red-100 text-red-800',
};
