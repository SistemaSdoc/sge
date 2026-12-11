import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { useState } from 'react';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuGroup,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
  SidebarGroup,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
} from '@/components/ui/sidebar';
import {
  Tooltip,
  TooltipContent,
  TooltipTrigger,
} from '@/components/ui/tooltip';
import type { IsCurrentUrlFn } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';
import type { NavGroup } from '@/types';
import { NavGroupIcon } from './group-icon';

export function NavMainCollapsedGroup({
  group,
  isActive,
  isCurrentUrl,
}: {
  group: NavGroup;
  isActive: boolean;
  isCurrentUrl: IsCurrentUrlFn;
}) {
  const [dismissedTooltip, setDismissedTooltip] = useState(false);

  return (
    <SidebarGroup className="px-2 py-0 group-data-[collapsible=icon]:py-0.5">
      <SidebarMenu>
        <SidebarMenuItem>
          <DropdownMenu>
            <Tooltip>
              <TooltipTrigger
                asChild
                onPointerEnter={() => setDismissedTooltip(false)}
              >
                <DropdownMenuTrigger asChild>
                  <SidebarMenuButton
                    variant={isActive ? 'outline' : 'default'}
                    isActive={isActive}
                    className="relative cursor-pointer rounded-none font-normal text-sidebar-foreground hover:bg-sidebar-accent/40 hover:text-sidebar-foreground active:text-sidebar-foreground aria-expanded:bg-sidebar-accent aria-expanded:font-semibold aria-expanded:text-sidebar-foreground aria-expanded:shadow-[0_0_0_1px_var(--sidebar-border)] aria-expanded:hover:bg-sidebar-accent aria-expanded:hover:shadow-[0_0_0_1px_var(--sidebar-border)] data-[state=open]:bg-sidebar-accent data-[state=open]:font-semibold data-[state=open]:text-sidebar-foreground data-[state=open]:shadow-[0_0_0_1px_var(--sidebar-border)] data-[state=open]:hover:bg-sidebar-accent data-[state=open]:hover:shadow-[0_0_0_1px_var(--sidebar-border)] data-open:hover:text-sidebar-foreground data-active:bg-sidebar-accent data-active:font-semibold data-active:text-sidebar-foreground data-active:hover:bg-sidebar-accent data-active:hover:shadow-[0_0_0_1px_var(--sidebar-border)]"
                  >
                    <NavGroupIcon groupId={group.id} />
                    <span className="group-data-[collapsible=icon]:hidden">
                      {group.label}
                    </span>
                    <ChevronRight className="ml-auto size-4! transition-transform duration-200 group-data-[collapsible=icon]:hidden" />
                  </SidebarMenuButton>
                </DropdownMenuTrigger>
              </TooltipTrigger>
              <TooltipContent
                side="right"
                align="center"
                hidden={dismissedTooltip}
              >
                {group.label}
              </TooltipContent>
            </Tooltip>

            <DropdownMenuContent
              side="right"
              align="start"
              sideOffset={12}
              className="w-56"
            >
              <DropdownMenuLabel>{group.label}</DropdownMenuLabel>
              <DropdownMenuGroup>
                {group.items.map((item) => {
                  const isItemActive = isCurrentUrl(item.href);

                  return (
                    <DropdownMenuItem
                      key={item.key}
                      disabled={item.disabled}
                      asChild={!item.disabled}
                      onSelect={() => setDismissedTooltip(true)}
                      className={cn(
                        isItemActive
                          ? 'bg-sidebar-accent font-semibold text-sidebar-foreground focus:bg-sidebar-accent focus:text-sidebar-foreground'
                          : 'text-sidebar-foreground focus:bg-sidebar-accent/40 focus:text-sidebar-foreground',
                        item.disabled ? 'cursor-not-allowed' : 'cursor-pointer',
                      )}
                    >
                      {item.disabled ? (
                        <span>{item.title}</span>
                      ) : (
                        <Link href={item.href} prefetch>
                          {item.title}
                        </Link>
                      )}
                    </DropdownMenuItem>
                  );
                })}
              </DropdownMenuGroup>
            </DropdownMenuContent>
          </DropdownMenu>
        </SidebarMenuItem>
      </SidebarMenu>
    </SidebarGroup>
  );
}
