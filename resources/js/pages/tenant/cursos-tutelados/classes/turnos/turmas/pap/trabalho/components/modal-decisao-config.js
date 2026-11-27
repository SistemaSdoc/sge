const MODAL_DECISAO_CONFIG = {
  aprovarTutor: {
    titulo: 'Enviar para a coordenação',
    descricao: 'O trabalho será enviado para análise da coordenação do curso.',
    comentarioObrigatorio: false,
    pedirFicheiro: false,
    confirmLabel: 'Enviar para coordenação',
    confirmVariant: 'default',
  },
  correcaoTutor: {
    titulo: 'Solicitar correção ao aluno',
    descricao:
      'Descreve as correções necessárias. O aluno receberá este feedback e deverá submeter uma nova versão.',
    comentarioObrigatorio: true,
    pedirFicheiro: true,
    confirmLabel: 'Solicitar correção',
    confirmVariant: 'outline',
  },
  aprovarCoordenacao: {
    titulo: 'Aprovar trabalho',
    descricao: 'O trabalho será aprovado definitivamente.',
    comentarioObrigatorio: false,
    pedirFicheiro: false,
    confirmLabel: 'Aprovar',
    confirmVariant: 'default',
  },
  correcaoCoordenacao: {
    titulo: 'Solicitar correção ao aluno',
    descricao:
      'O trabalho voltará ao aluno. Após correcção, passará novamente pelo tutor antes de chegar à coordenação.',
    comentarioObrigatorio: true,
    pedirFicheiro: true,
    confirmLabel: 'Solicitar correção',
    confirmVariant: 'outline',
  },
  reprovarCoordenacao: {
    titulo: 'Reprovar trabalho',
    descricao:
      'O trabalho será reprovado definitivamente. Esta acção não pode ser revertida.',
    comentarioObrigatorio: true,
    pedirFicheiro: false,
    confirmLabel: 'Reprovar',
    confirmVariant: 'destructive',
  },
};

export function getModalDecisaoConfig(action) {
  const config = MODAL_DECISAO_CONFIG[action];

  if (!config) {
    throw new Error(`Acção de trabalho inválida: ${action}`);
  }

  return config;
}
