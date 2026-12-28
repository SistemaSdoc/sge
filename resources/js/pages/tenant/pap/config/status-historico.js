import { getTemaStatus } from '@/pages/tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/components/tema-status';

export const getStatusHistorico = (status, options) =>
  getTemaStatus(status, options);
