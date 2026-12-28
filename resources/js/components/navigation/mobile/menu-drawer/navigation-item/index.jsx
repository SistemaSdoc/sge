import { Link } from '@inertiajs/react';
import { NavigationItemIcon } from '../../navigation-item-icon';

/** Apresenta um destino secundário e fecha o drawer ao navegar. */
export function NavigationItem({ active, item, onNavigate }) {
  const isDisabled = item.disabled || !item.href || item.href === '#';

  return (
    <li>
      <Link
        href={isDisabled ? '#' : item.href}
        prefetch={!isDisabled}
        replace={!isDisabled}
        tabIndex={isDisabled ? -1 : undefined}
        aria-disabled={isDisabled || undefined}
        aria-current={active ? 'page' : undefined}
        onClick={(event) => {
          if (isDisabled) {
            event.preventDefault();
          } else {
            onNavigate();
          }
        }}
        className={`flex min-h-12 w-full items-center gap-3 px-4 py-2 text-left transition-colors outline-none focus-visible:ring-2 focus-visible:ring-ring motion-reduce:transition-none ${
          isDisabled
            ? 'opacity-50'
            : active
              ? 'bg-muted active:bg-muted/60'
              : 'text-foreground active:bg-muted/60'
        }`}
      >
        <NavigationItemIcon
          name={item.icon}
          className={`size-5 shrink-0 transition-colors duration-150 motion-reduce:transition-none ${
            active ? 'text-secondary' : 'text-muted-foreground'
          }`}
        />

        <span
          className={`line-clamp-2 min-w-0 flex-1 text-sm leading-tight ${
            active ? 'font-medium text-foreground' : ''
          }`}
        >
          {item.title}
        </span>
      </Link>
    </li>
  );
}
