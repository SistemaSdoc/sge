import { getStatusOption } from '@/pages/tenant/pap/config/get-status-option';

const STATUS = {
  rascunho: {
    dot: 'bg-muted-foreground/50',
    text: 'text-muted-foreground',
    pulse: false,
  },
  submetido: {
    dot: 'bg-sky-500',
    text: 'text-sky-700 dark:text-sky-400',
    pulse: true,
  },
  pendente: {
    dot: 'bg-amber-500',
    text: 'text-amber-700 dark:text-amber-400',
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
  melhoria_solicitada: {
    dot: 'bg-amber-500',
    text: 'text-amber-700 dark:text-amber-400',
    pulse: true,
  },
  melhoria_solicitada_tutor: {
    dot: 'bg-amber-500',
    text: 'text-amber-700 dark:text-amber-400',
    pulse: true,
  },
  melhoria_solicitada_coordenacao: {
    dot: 'bg-orange-500',
    text: 'text-orange-700 dark:text-orange-400',
    pulse: true,
  },
  arquivado: {
    dot: 'bg-muted-foreground/50',
    text: 'text-muted-foreground',
    pulse: false,
  },
};

export const getTemaStatus = (status, options) => {
  const statusOption = getStatusOption(
    status?.toLowerCase(),
    options,
    'pendente',
  );

  return {
    ...STATUS[statusOption.key],
    label: statusOption.label,
  };
};
