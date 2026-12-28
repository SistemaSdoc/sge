import { Link } from '@inertiajs/react';
import { NavigationItemIcon } from '../../navigation-item-icon';

/** Apresenta um destino principal da navegação mobile. */
export function BottomNavLink({ active, item }) {
  const title = item.short_title ?? item.title;

  return (
    <Link
      href={item.href}
      prefetch
      title={item.title}
      aria-current={active ? 'page' : undefined}
      className="group flex h-full min-h-12 min-w-0 flex-col items-center justify-center gap-0.5 px-1 text-center transition-colors duration-150 outline-none focus-visible:ring-2 focus-visible:ring-ring motion-reduce:transition-none"
    >
      <span
        className={`flex h-7 w-14 items-center justify-center rounded-md transition-colors duration-150 motion-reduce:transition-none ${
          active ? 'bg-muted' : 'group-active:bg-muted/60'
        }`}
      >
        <NavigationItemIcon
          name={item.icon}
          className={`size-5 shrink-0 transition-colors duration-150 motion-reduce:transition-none ${
            active ? 'text-secondary' : 'text-muted-foreground'
          }`}
        />
      </span>

      <span
        className={`w-full max-w-full truncate px-1 text-[11px] leading-none transition-colors duration-150 motion-reduce:transition-none ${
          active ? 'font-medium text-foreground' : 'text-muted-foreground'
        }`}
      >
        {title}
      </span>
    </Link>
  );
}
