import { AlertCircle, CheckCircle, Clock, XCircle } from 'lucide-react';
import { getStatusOption } from './get-status-option';

const STATUS_TRABALHO = {
  pendente_entrega: {
    icon: Clock,
    badge: 'bg-muted text-muted-foreground border-transparent',
  },
  em_analise_tutor: {
    icon: Clock,
    badge: 'bg-blue-50 text-blue-700 border-blue-200',
  },
  correcao_tutor: {
    icon: AlertCircle,
    badge: 'bg-amber-50 text-amber-700 border-amber-200',
  },
  em_analise_coordenacao: {
    icon: Clock,
    badge: 'bg-purple-50 text-purple-700 border-purple-200',
  },
  correcao_coordenacao: {
    icon: AlertCircle,
    badge: 'bg-orange-50 text-orange-700 border-orange-200',
  },
  aprovado: {
    icon: CheckCircle,
    badge: 'bg-green-50 text-green-700 border-green-200',
  },
  reprovado: {
    icon: XCircle,
    badge: 'bg-red-50 text-red-700 border-red-200',
  },
};

export const getStatusTrabalho = (status, options) => {
  const statusOption = getStatusOption(status, options, 'pendente_entrega');

  return {
    ...STATUS_TRABALHO[statusOption.key],
    label: statusOption.label,
  };
};
