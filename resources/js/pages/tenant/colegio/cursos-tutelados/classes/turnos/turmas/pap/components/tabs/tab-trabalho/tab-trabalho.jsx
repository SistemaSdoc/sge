import { TrabalhoPap } from '@/pages/tenant/cursos-tutelados/classes/turnos/turmas/pap/trabalho/components/trabalho-pap';

export function TabTrabalho({ grupoPap, params, trabalho, can, errors = {} }) {
  return (
    <TrabalhoPap
      grupoPap={grupoPap}
      params={params}
      trabalho={trabalho}
      can={can}
      errors={errors}
      contexto="colegio"
    />
  );
}
