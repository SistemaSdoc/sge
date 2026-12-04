import { getStatusOption } from './get-status-option';

const STATUS_TRABALHO = {
  pendente_entrega: {
    dot: 'bg-muted-foreground/50',
    text: 'text-muted-foreground',
    pulse: false,
  },
  em_analise_tutor: {
    dot: 'bg-sky-500',
    text: 'text-sky-700 dark:text-sky-400',
    pulse: true,
  },
  correcao_tutor: {
    dot: 'bg-amber-500',
    text: 'text-amber-700 dark:text-amber-400',
    pulse: true,
  },
  em_analise_coordenacao: {
    dot: 'bg-violet-500',
    text: 'text-violet-700 dark:text-violet-400',
    pulse: true,
  },
  correcao_coordenacao: {
    dot: 'bg-orange-500',
    text: 'text-orange-700 dark:text-orange-400',
    pulse: true,
  },
  aprovado: {
    dot: 'bg-emerald-500',
    text: 'text-emerald-700 dark:text-emerald-400',
    pulse: false,
  },
  reprovado: {
    dot: 'bg-red-500',
    text: 'text-red-700 dark:text-red-400',
    pulse: false,
  },
};

export const getStatusTrabalho = (status, options) => {
  const statusOption = getStatusOption(status, options, 'pendente_entrega');

  return {
    ...STATUS_TRABALHO[statusOption.key],
    label: statusOption.label,
  };
};
