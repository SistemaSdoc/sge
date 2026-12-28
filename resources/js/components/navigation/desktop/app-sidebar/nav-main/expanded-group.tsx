import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import {
  Collapsible,
  CollapsibleContent,
  CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
  SidebarGroup,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
} from '@/components/ui/sidebar';
import type { IsCurrentUrlFn } from '@/hooks/use-current-url';
import type { NavGroup } from '@/types';
import { NavGroupIcon } from './group-icon';

export function NavMainExpandedGroup({
  group,
  isOpen,
  isCurrentUrl,
  onOpenChange,
}: {
  group: NavGroup;
  isOpen: boolean;
  isCurrentUrl: IsCurrentUrlFn;
  onOpenChange: () => void;
}) {
  return (
    <SidebarGroup className="px-2 py-0 group-data-[collapsible=icon]:py-0.5">
      <SidebarMenu>
        <Collapsible
          asChild
          open={isOpen}
          onOpenChange={onOpenChange}
          className="group/collapsible w-full [--group-text-offset:2rem]"
        >
          <SidebarMenuItem>
            <SidebarMenuButton
              asChild
              tooltip={{ children: group.label }}
              className="cursor-pointer rounded-none font-medium text-sidebar-foreground hover:bg-sidebar-accent/40 hover:text-sidebar-foreground active:text-sidebar-foreground data-open:hover:text-sidebar-foreground data-active:text-sidebar-foreground"
            >
              <CollapsibleTrigger>
                <NavGroupIcon groupId={group.id} />
                <span className="group-data-[collapsible=icon]:hidden">
                  {group.label}
                </span>
                <ChevronRight className="ml-auto size-4! transition-transform duration-200 group-data-[collapsible=icon]:hidden group-data-[state=open]/collapsible:rotate-90" />
              </CollapsibleTrigger>
            </SidebarMenuButton>

            <CollapsibleContent className="group-data-[collapsible=icon]:hidden">
              <SidebarMenu className="gap-1">
                {group.items.map((item) => {
                  const isActive = isCurrentUrl(item.href);

                  return (
                    <SidebarMenuItem key={item.key}>
                      {item.disabled ? (
                        <SidebarMenuButton
                          disabled
                          tooltip={{ children: item.title }}
                          className="cursor-not-allowed rounded-none pl-(--group-text-offset) font-normal opacity-50"
                        >
                          <span>{item.title}</span>
                        </SidebarMenuButton>
                      ) : (
                        <SidebarMenuButton
                          size="sm"
                          asChild
                          variant={isActive ? 'outline' : 'default'}
                          isActive={isActive}
                          tooltip={{ children: item.title }}
                          className="relative cursor-pointer rounded-none pl-(--group-text-offset) font-normal text-sidebar-foreground hover:bg-sidebar-accent/40 hover:text-sidebar-foreground active:text-sidebar-foreground data-open:hover:text-sidebar-foreground data-active:bg-sidebar-accent data-active:font-semibold data-active:text-sidebar-foreground data-active:hover:bg-sidebar-accent data-active:hover:shadow-[0_0_0_1px_var(--sidebar-border)]"
                        >
                          <Link href={item.href} prefetch>
                            <span>{item.title}</span>
                          </Link>
                        </SidebarMenuButton>
                      )}
                    </SidebarMenuItem>
                  );
                })}
              </SidebarMenu>
            </CollapsibleContent>
          </SidebarMenuItem>
        </Collapsible>
      </SidebarMenu>
    </SidebarGroup>
  );
}
