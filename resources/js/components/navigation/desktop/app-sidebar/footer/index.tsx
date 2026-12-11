import { Link } from '@inertiajs/react';
import type { ComponentPropsWithoutRef } from 'react';
import {
  SidebarGroup,
  SidebarGroupContent,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { toUrl } from '@/lib/utils';
import type { LocalNavItem, User } from '@/types';
import { NavFooterUserCard } from './user-card';

export function NavFooter({
  items,
  user,
  className,
  ...props
}: ComponentPropsWithoutRef<typeof SidebarGroup> & {
  items: LocalNavItem[];
  user?: User | null;
}) {
  const { isCurrentUrl } = useCurrentUrl();

  return (
    <SidebarGroup
      {...props}
      className={`group-data-[collapsible=icon]:p-0 ${className || ''}`}
    >
      <SidebarGroupContent>
        <SidebarMenu>
          {items.map((item) => {
            const href = toUrl(item.href);
            const isActive = isCurrentUrl(href);

            return (
              <SidebarMenuItem key={item.title}>
                {item.disabled ? (
                  <SidebarMenuButton
                    disabled
                    tooltip={{ children: item.title }}
                    className="cursor-not-allowed rounded-none font-normal opacity-50"
                  >
                    {item.icon && <item.icon className="size-4!" />}

                    <span className="group-data-[collapsible=icon]:hidden">
                      {item.title}
                    </span>
                  </SidebarMenuButton>
                ) : (
                  <SidebarMenuButton
                    asChild
                    variant={isActive ? 'outline' : 'default'}
                    isActive={isActive}
                    tooltip={{ children: item.title }}
                    className="relative rounded-none font-normal text-sidebar-foreground hover:bg-sidebar-accent/40 hover:text-sidebar-foreground active:text-sidebar-foreground data-open:hover:text-sidebar-foreground data-active:bg-sidebar-accent data-active:font-semibold data-active:text-sidebar-foreground data-active:hover:bg-sidebar-accent data-active:hover:shadow-[0_0_0_1px_var(--sidebar-border)]"
                  >
                    <Link href={href}>
                      {item.icon && <item.icon className="size-4!" />}

                      <span className="group-data-[collapsible=icon]:hidden">
                        {item.title}
                      </span>
                    </Link>
                  </SidebarMenuButton>
                )}
              </SidebarMenuItem>
            );
          })}
        </SidebarMenu>
      </SidebarGroupContent>

      {user && <NavFooterUserCard user={user} />}
    </SidebarGroup>
  );
}
