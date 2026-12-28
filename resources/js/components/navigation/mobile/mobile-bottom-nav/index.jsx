import { usePage } from '@inertiajs/react';
import { Drawer } from '@/components/ui/drawer';
import { findBestMatchingItem, useCurrentUrl } from '@/hooks/use-current-url';
import {
  buildMoreSections,
  getNavigableNavigationItems,
  getPrimaryNavigationItems,
} from '@/lib/mobile-navigation';
import { BottomBar } from '../bottom-bar';
import { MenuDrawer } from '../menu-drawer';
import { useMobileNavState } from './use-mobile-nav-state';

/** Compõe a barra mobile e o drawer com as opções secundárias. */
export function MobileBottomNav({ groups }) {
  const { props } = usePage();
  const { currentUrl } = useCurrentUrl();
  const {
    closeButtonRef,
    closeForNavigation,
    handleOpenChange,
    menuButtonRef,
    open,
  } = useMobileNavState();

  const navigationGroups = groups ?? props.sidebar ?? [];
  const availableItems = navigationGroups.flatMap((group) => group.items ?? []);
  const navigableItems = getNavigableNavigationItems(navigationGroups);
  const primaryItems = getPrimaryNavigationItems(navigableItems);

  if (availableItems.length === 0) {
    return null;
  }

  const primaryKeys = new Set(primaryItems.map((item) => item.key));
  const activeItem = findBestMatchingItem(navigableItems, currentUrl);
  const moreGroups = navigationGroups
    .map((group) => ({
      ...group,
      items: (group.items ?? []).filter((item) => !primaryKeys.has(item.key)),
    }))
    .filter((group) => group.items.length > 0);
  const moreSections = buildMoreSections(moreGroups);
  const moreIsActive = activeItem !== null && !primaryKeys.has(activeItem.key);

  return (
    <Drawer handleOnly open={open} onOpenChange={handleOpenChange}>
      <BottomBar
        activeItemKey={activeItem?.key}
        items={primaryItems}
        menuButtonRef={menuButtonRef}
        menuIsActive={moreIsActive || open}
        open={open}
      />
      <MenuDrawer
        activeItemKey={activeItem?.key}
        closeButtonRef={closeButtonRef}
        menuButtonRef={menuButtonRef}
        onNavigate={closeForNavigation}
        sections={moreSections}
      />
    </Drawer>
  );
}
