import { Link } from '@inertiajs/react';
import {
  SidebarGroup,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
} from '@/components/ui/sidebar';
import type { NavGroup } from '@/types';
import { NavGroupIcon } from './group-icon';

export function NavMainHomeItem({
  group,
  isActive,
}: {
  group: NavGroup;
  isActive: boolean;
}) {
  const firstItem = group.items[0];

  if (!firstItem) {
    return null;
  }

  return (
    <SidebarGroup className="px-2 py-0 group-data-[collapsible=icon]:py-0.5">
      <SidebarMenu>
        <SidebarMenuItem>
          <SidebarMenuButton
            asChild
            variant={isActive ? 'outline' : 'default'}
            isActive={isActive}
            tooltip={{ children: firstItem.title }}
            className="relative cursor-pointer rounded-none font-normal text-sidebar-foreground hover:bg-sidebar-accent/40 hover:text-sidebar-foreground active:text-sidebar-foreground data-open:hover:text-sidebar-foreground data-active:bg-sidebar-accent data-active:font-semibold data-active:text-sidebar-foreground data-active:hover:bg-sidebar-accent data-active:hover:shadow-[0_0_0_1px_var(--sidebar-border)]"
          >
            <Link href={firstItem.href} prefetch>
              <NavGroupIcon groupId={group.id} />
              <span className="group-data-[collapsible=icon]:hidden">
                {firstItem.title}
              </span>
            </Link>
          </SidebarMenuButton>
        </SidebarMenuItem>
      </SidebarMenu>
    </SidebarGroup>
  );
}
