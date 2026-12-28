import { getStatusOption } from '@/pages/tenant/pap/config/get-status-option';

const TITULOS_FEEDBACK = {
  correcao_tutor: 'Correcção solicitada pelo tutor',
  aprovacao_tutor: 'Trabalho enviado para a coordenação',
  correcao_coordenacao: 'Correcção solicitada pela coordenação',
  aprovacao_coordenacao: 'Trabalho aprovado pela coordenação',
  reprovacao_coordenacao: 'Trabalho reprovado pela coordenação',
};

const TITULOS_HISTORICO = {
  pendente: 'Tema submetido à coordenação',
  aprovado: 'Tema aprovado',
  reprovado: 'Tema reprovado',
  melhoria_solicitada_tutor: 'Correcção solicitada',
  melhoria_solicitada_coordenacao: 'Correcção solicitada',
};

export function formatarDataActividade(data) {
  if (!data) {
    return null;
  }

  const instante = new Date(data);

  if (Number.isNaN(instante.getTime())) {
    return null;
  }

  return instante.toLocaleString('pt-PT', {
    day: '2-digit',
    month: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  });
}

export function prepararActividades(historico, trabalho, papStatuses) {
  const temaStatuses = papStatuses.tema;
  const temaHistoricoStatuses = papStatuses.temaHistorico;
  const statusSubmetido = temaStatuses.submetido.value;
  const submissoesTema = historico
    .filter((item) => item.estado_novo === statusSubmetido)
    .sort((a, b) => new Date(a.created_at) - new Date(b.created_at));
  const primeiraSubmissaoId = submissoesTema[0]?.id;
  const actividadesTema = historico.map((item) => ({
    id: `tema-${item.id}`,
    titulo:
      item.estado_novo === statusSubmetido
        ? item.id === primeiraSubmissaoId
          ? 'Tema submetido'
          : 'Tema reenviado'
        : (TITULOS_HISTORICO[
            getStatusOption(item.estado_novo, temaHistoricoStatuses, 'pendente')
              .key
          ] ?? temaHistoricoStatuses.pendente.label),
    descricao:
      item.comentario ||
      (item.estado_novo === statusSubmetido
        ? `${item.utilizador?.nome ?? '—'} submeteu uma versão do tema.`
        : `Por ${item.utilizador?.nome ?? '—'}`),
    data: item.created_at,
  }));
  const actividadesTrabalho = (trabalho?.versoes ?? []).flatMap((versao) => {
    const actividadeVersao = {
      id: `versao-${versao.id}`,
      titulo: `Versão ${versao.numero_versao} submetida`,
      descricao: [
        versao.nome_original,
        versao.submetido_por ? `Por ${versao.submetido_por}` : null,
      ]
        .filter(Boolean)
        .join(' · '),
      data: versao.created_at,
    };
    const actividadesFeedback = (versao.feedbacks ?? []).map((feedback) => ({
      id: `feedback-${feedback.id}`,
      titulo: TITULOS_FEEDBACK[feedback.tipo] ?? 'Actualização do trabalho PAP',
      descricao: feedback.comentario || `Por ${feedback.utilizador ?? '—'}`,
      data: feedback.created_at,
    }));

    return [actividadeVersao, ...actividadesFeedback];
  });

  return [...actividadesTema, ...actividadesTrabalho]
    .filter(
      (actividade) =>
        actividade.data && !Number.isNaN(new Date(actividade.data).getTime()),
    )
    .sort((a, b) => new Date(b.data).getTime() - new Date(a.data).getTime())
    .slice(0, 4);
}
