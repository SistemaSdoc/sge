import { MenuTrigger } from './menu-trigger';
import { BottomNavLink } from './nav-link';

/** Apresenta os destinos principais e o acesso ao drawer. */
export function BottomBar({
  activeItemKey,
  items,
  menuButtonRef,
  menuIsActive,
  open,
}) {
  return (
    <nav
      aria-label="Navegação principal"
      className="fixed inset-x-0 bottom-0 z-40 border-t border-border bg-background pr-[env(safe-area-inset-right)] pb-[env(safe-area-inset-bottom)] pl-[env(safe-area-inset-left)] md:hidden"
    >
      <div className="mx-auto grid h-14 w-full max-w-7xl grid-cols-5 gap-0.5 px-1">
        {items.map((item) => (
          <BottomNavLink
            key={item.key}
            active={item.key === activeItemKey}
            item={item}
          />
        ))}

        <MenuTrigger
          active={menuIsActive}
          buttonRef={menuButtonRef}
          open={open}
        />
      </div>
    </nav>
  );
}
