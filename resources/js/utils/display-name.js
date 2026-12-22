export function getMobileDisplayName(fullName) {
  if (typeof fullName !== 'string') {
    return 'Utilizador';
  }

  const names = fullName.trim().split(/\s+/).filter(Boolean);

  if (names.length === 0) {
    return 'Utilizador';
  }

  if (names.length === 1) {
    return names[0];
  }

  const firstAndLastName = `${names[0]} ${names[names.length - 1]}`;

  return Array.from(firstAndLastName).length <= 18
    ? firstAndLastName
    : names[0];
}
