import { router } from '@inertiajs/react';
import { createElement } from 'react';
import { NavGroupIcon } from '@/components/navigation/desktop/app-sidebar/nav-main/group-icon';
import { CommandItem } from '@/components/ui/command';
import { resolveIcon } from '@/lib/icon-registry';
import { toUrl } from '@/lib/utils';
import type { CommandPaletteNavigationItemProps } from '@/types/command-palette';

export function CommandPaletteNavigationItem({
  group,
  item,
  onOpenChange,
}: CommandPaletteNavigationItemProps) {
  const itemIcon = item.icon
    ? createElement(resolveIcon(item.icon), { 'aria-hidden': true })
    : createElement(NavGroupIcon, { groupId: group.id });

  return (
    <CommandItem
      value={`${item.title} ${group.label}`}
      onSelect={() => {
        onOpenChange(false);
        router.visit(toUrl(item.href));
      }}
    >
      {itemIcon}
      <span className="min-w-0 flex-1 truncate">{item.title}</span>
      {group.id !== 'inicio' && (
        <span className="ml-auto truncate text-xs text-muted-foreground">
          {group.label}
        </span>
      )}
    </CommandItem>
  );
}
