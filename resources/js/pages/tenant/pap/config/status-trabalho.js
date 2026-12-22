import { getStatusOption } from './get-status-option';

/**
 * Apresentação dos estados definidos por `TrabalhoPapStatus::options()`.
 * Os estados de análise e correção animam o indicador; os estados pendente,
 * aprovado e reprovado permanecem estáticos. Os rótulos são fornecidos pelas
 * opções do domínio e não são duplicados neste mapeamento.
 *
 */
const STATUS_TRABALHO = {
  /**
   * Criado com a aprovação do tema; aguarda a primeira entrega do aluno.
   */
  pendente_entrega: {
    dot: 'bg-muted-foreground/50',
    text: 'text-muted-foreground',
    pulse: false,
  },
  /**
   * Uma nova versão foi submetida e aguarda a análise do tutor.
   */
  em_analise_tutor: {
    dot: 'bg-sky-500',
    text: 'text-sky-700 dark:text-sky-400',
    pulse: true,
  },
  /**
   * O tutor pediu alterações; a nova submissão volta à análise do tutor.
   */
  correcao_tutor: {
    dot: 'bg-amber-500',
    text: 'text-amber-700 dark:text-amber-400',
    pulse: true,
  },
  /**
   * O tutor aprovou o trabalho; aguarda a análise da coordenação.
   */
  em_analise_coordenacao: {
    dot: 'bg-violet-500',
    text: 'text-violet-700 dark:text-violet-400',
    pulse: true,
  },
  /**
   * A coordenação pediu alterações; a nova submissão volta a passar pelo tutor.
   */
  correcao_coordenacao: {
    dot: 'bg-orange-500',
    text: 'text-orange-700 dark:text-orange-400',
    pulse: true,
  },
  /**
   * A coordenação aprovou o trabalho e a aprovação fica registada.
   */
  aprovado: {
    dot: 'bg-emerald-500',
    text: 'text-emerald-700 dark:text-emerald-400',
    pulse: false,
  },
  /**
   * Estado definido no domínio, mas sem transição que o atribua no fluxo atual.
   */
  reprovado: {
    dot: 'bg-red-500',
    text: 'text-red-700 dark:text-red-400',
    pulse: false,
  },
};

/**
 * Combina o rótulo do domínio com as classes visuais do estado.
 *
 * Se o valor não corresponder a nenhuma opção, usa `pendente_entrega` como
 * fallback. As chaves de `options` devem corresponder às deste mapeamento.
 *
 */
export const getStatusTrabalho = (status, options) => {
  const statusOption = getStatusOption(status, options, 'pendente_entrega');

  return {
    ...STATUS_TRABALHO[statusOption.key],
    label: statusOption.label,
  };
};
