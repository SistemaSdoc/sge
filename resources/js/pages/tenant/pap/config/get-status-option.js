export function getStatusOption(status, options, fallbackKey) {
  if (!options) {
    throw new Error('As opções dos estados PAP não foram fornecidas.');
  }

  const entry = Object.entries(options).find(
    ([, option]) => option.value === status,
  );

  if (entry) {
    return { key: entry[0], ...entry[1] };
  }

  const fallback = options[fallbackKey];

  if (!fallback) {
    throw new Error(`Estado PAP de fallback inválido: ${fallbackKey}`);
  }

  return { key: fallbackKey, ...fallback };
}
