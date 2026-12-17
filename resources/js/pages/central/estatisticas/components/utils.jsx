export const fmt = (n) => Number(n ?? 0).toLocaleString('pt-PT');

export const dec = (n) =>
  Number(n ?? 0).toLocaleString('pt-PT', {
    minimumFractionDigits: 1,
    maximumFractionDigits: 1,
  });

export const pct = (parte, total) => (total > 0 ? (parte / total) * 100 : 0);

// Percentagem já formatada, ou "—" quando não há base de cálculo
export const pctTxt = (parte, total) =>
  total > 0 ? `${dec(pct(parte, total))}%` : '—';

// Cores semânticas do painel (legíveis em tema claro e escuro)
export const cores = {
  brand: '#0f6b5c',
  rapazes: '#3b5b8f',
  raparigas: '#d9822b',
  aprovados: '#1f8a4c',
  reprovados: '#c2410c',
  desistentes: '#b58a1a',
};
