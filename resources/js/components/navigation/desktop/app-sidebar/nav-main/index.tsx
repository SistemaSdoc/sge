import { useEffect, useRef } from 'react';
import { useSidebar } from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useNavGroupStore } from '@/stores/nav-group-store';
import type { NavGroup } from '@/types';
import { NavMainCollapsedGroup } from './collapsed-group';
import { NavMainExpandedGroup } from './expanded-group';
import { NavMainHomeItem } from './home-item';

export function NavMain({ groups = [] }: { groups: NavGroup[] }) {
  const { isCurrentUrl } = useCurrentUrl();
  const { isMobile, state } = useSidebar();
  const openGroups = useNavGroupStore((state) => state.openGroups);
  const toggleGroup = useNavGroupStore((state) => state.toggle);
  const setGroupOpen = useNavGroupStore((state) => state.setOpen);
  const isCollapsed = state === 'collapsed' && !isMobile;
  const activeGroupId = groups.find(
    (group) =>
      group.id !== 'inicio' &&
      group.items.some((item) => isCurrentUrl(item.href)),
  )?.id;

  const previousActiveGroupId = useRef<string | undefined>(undefined);

  useEffect(() => {
    if (previousActiveGroupId.current !== activeGroupId) {
      if (activeGroupId) {
        setGroupOpen(activeGroupId, true);
      }

      previousActiveGroupId.current = activeGroupId;
    }
  }, [activeGroupId, setGroupOpen]);

  return (
    <>
      {groups.map((group) => {
        if (group.id === 'inicio' && group.items[0]) {
          return (
            <NavMainHomeItem
              key={group.id}
              group={group}
              isActive={isCurrentUrl(group.items[0].href)}
            />
          );
        }

        if (isCollapsed && group.items.length > 0) {
          return (
            <NavMainCollapsedGroup
              key={group.id}
              group={group}
              isActive={activeGroupId === group.id}
              isCurrentUrl={isCurrentUrl}
            />
          );
        }

        return (
          <NavMainExpandedGroup
            key={group.id}
            group={group}
            isOpen={openGroups[group.id] ?? true}
            isCurrentUrl={isCurrentUrl}
            onOpenChange={() => toggleGroup(group.id)}
          />
        );
      })}
    </>
  );
}
