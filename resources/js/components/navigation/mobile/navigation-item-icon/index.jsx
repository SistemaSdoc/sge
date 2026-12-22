import { resolveIcon } from '@/lib/icon-registry';

/** Resolve e apresenta o ícone associado a um item da navegação. */
export function NavigationItemIcon({ name, className = 'size-5' }) {
  if (!name) {
    return null;
  }

  const Icon = resolveIcon(name);

  return <Icon aria-hidden="true" className={className} />;
}
