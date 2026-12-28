import { findBestMatchingItem } from '@/hooks/use-current-url';
import { toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

export type MobileNavigationGroup = {
  label?: string;
  items?: NavItem[] | null;
};

export type MobileMoreSection = {
  label?: string;
  items: NavItem[];
};

type BuildMoreSectionsOptions = {
  maxFlat?: number;
};

export const PRIMARY_ITEM_LIMIT = 4;

export function buildMoreSections(
  groups: readonly MobileNavigationGroup[],
  { maxFlat = 8 }: BuildMoreSectionsOptions = {},
): MobileMoreSection[] {
  const nonEmptyGroups = groups
    .map((group) => ({ ...group, items: group.items ?? [] }))
    .filter((group) => group.items.length > 0);
  const allItems = nonEmptyGroups.flatMap((group) => group.items);

  if (allItems.length === 0) {
    return [];
  }

  if (allItems.length <= maxFlat) {
    return [{ items: allItems }];
  }

  return nonEmptyGroups.map((group) => ({
    label: group.label,
    items: group.items,
  }));
}

export function getNavigableNavigationItems(
  groups: readonly MobileNavigationGroup[],
): NavItem[] {
  return groups
    .flatMap((group) => group.items ?? [])
    .filter((item) => !item.disabled && item.href && item.href !== '#');
}

export function getPrimaryNavigationItems(
  navigableItems: readonly NavItem[],
): NavItem[] {
  return navigableItems
    .map((item, index) => ({ item, index }))
    .sort((itemA, itemB) => {
      const priorityA = itemA.item.mobile_priority;
      const priorityB = itemB.item.mobile_priority;

      if (priorityA == null && priorityB == null) {
        return itemA.index - itemB.index;
      }

      if (priorityA == null) {
        return 1;
      }

      if (priorityB == null) {
        return -1;
      }

      return priorityA - priorityB || itemA.index - itemB.index;
    })
    .slice(0, PRIMARY_ITEM_LIMIT)
    .map(({ item }) => item);
}

export function findParentNavigationHref(
  currentUrl: string,
  navigableItems: readonly NavItem[],
): string | null {
  const origin =
    typeof window !== 'undefined' ? window.location.origin : 'http://localhost';

  const getPathname = (url: string): string | null => {
    try {
      return new URL(url, origin).pathname.replace(/\/+$/, '') || '/';
    } catch {
      return null;
    }
  };

  const currentPath = getPathname(currentUrl);

  if (!currentPath) {
    return null;
  }

  const segments = currentPath.split('/').filter(Boolean);

  while (segments.length > 0) {
    segments.pop();
    const parentPath = segments.length > 0 ? `/${segments.join('/')}` : '/';
    const parentItem = navigableItems.find(
      (item) => getPathname(toUrl(item.href)) === parentPath,
    );

    if (parentItem) {
      return toUrl(parentItem.href);
    }
  }

  return null;
}

export function findPrimaryNavigationItem(
  navigableItems: readonly NavItem[],
  primaryItems: readonly NavItem[],
  currentUrl: string,
): NavItem | null {
  const activeItem = findBestMatchingItem(navigableItems, currentUrl);

  return activeItem && primaryItems.some((item) => item.key === activeItem.key)
    ? activeItem
    : null;
}
