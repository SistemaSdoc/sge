import { DrawerContent } from '@/components/ui/drawer';
import { DrawerHeader } from './drawer-header';
import { NavigationList } from './navigation-list';

/** Apresenta as opções secundárias num drawer limitado à viewport mobile. */
export function MenuDrawer({
  activeItemKey,
  closeButtonRef,
  menuButtonRef,
  onNavigate,
  sections,
}) {
  return (
    <DrawerContent
      aria-label="Menu"
      overlayClassName="md:hidden"
      showHandle={false}
      onOpenAutoFocus={(event) => {
        event.preventDefault();
        closeButtonRef.current?.focus();
      }}
      onCloseAutoFocus={(event) => {
        event.preventDefault();
        menuButtonRef.current?.focus();
      }}
      className="h-[58dvh] max-h-[58dvh] gap-0 rounded-t-lg px-0 pt-0 pb-0 md:hidden"
    >
      <DrawerHeader closeButtonRef={closeButtonRef} onNavigate={onNavigate} />

      <NavigationList
        activeItemKey={activeItemKey}
        onNavigate={onNavigate}
        sections={sections}
      />
    </DrawerContent>
  );
}
