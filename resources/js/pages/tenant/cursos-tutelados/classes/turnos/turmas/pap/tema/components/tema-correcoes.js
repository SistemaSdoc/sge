/** Associa cada campo de correção à secção do acordeão. */
export const CAMPOS_CORRECAO = [
  { campo: 'tema_grupo', label: 'Tema', secao: 'tema' },
  { campo: 'estudo_caso', label: 'Estudo de caso', secao: 'estudo-caso' },
  { campo: 'problema', label: 'Problema', secao: 'problema' },
  {
    campo: 'objectivo_geral',
    label: 'Objectivo geral',
    secao: 'objectivo-geral',
  },
  {
    campo: 'objectivos_especificos',
    label: 'Objectivos específicos',
    secao: 'objectivos-especificos',
  },
];

/**
 * Devolve as correções de um campo, com o número da revisão.
 */
export function obterCorrecoesDoCampo(revisoes, campo) {
  return revisoes.flatMap((revisao) =>
    revisao.correcoes
      .filter((correcao) => correcao.campo === campo)
      .map((correcao) => ({
        ...correcao,
        numeroRevisao: revisao.numero,
        origemRevisao: revisao.origem ?? 'tutor',
      })),
  );
}

/**
 * Devolve as secções onde foram pedidas correções.
 */
export function obterSecoesComCorrecoes(revisoes) {
  /** Campos que aparecem nas revisões. */
  const camposComCorrecoes = new Set(
    revisoes.flatMap((revisao) =>
      revisao.correcoes.map((correcao) => correcao.campo),
    ),
  );

  return CAMPOS_CORRECAO.filter(({ campo }) =>
    camposComCorrecoes.has(campo),
  ).map(({ secao }) => secao);
}
