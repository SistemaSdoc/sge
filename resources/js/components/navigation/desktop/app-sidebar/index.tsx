import { Link, usePage } from '@inertiajs/react';
import { index } from '@/actions/App/Http/Controllers/Central/DashboardController';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
  Sidebar,
  SidebarContent,
  SidebarFooter,
  SidebarHeader,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
} from '@/components/ui/sidebar';
import type { LocalNavItem } from '@/types';

const footerNavItems: LocalNavItem[] = [
  /*{
    title: 'Outro item 1',
    href: '/dashboard',
    icon: BoxSelectIcon,
  },*/
];

/** Apresenta a navegação lateral principal da aplicação. */
export function AppSidebar() {
  const { sidebar, auth } = usePage().props;
  const isMinisterio = Boolean(auth?.isMinisterio);

  return (
    <Sidebar collapsible="icon" variant="sidebar">
      <SidebarHeader>
        <SidebarMenu>
          <SidebarMenuItem>
            <SidebarMenuButton size="lg" asChild>
              <Link href={index()} prefetch>
                <AppLogo />
              </Link>
            </SidebarMenuButton>
          </SidebarMenuItem>
        </SidebarMenu>
      </SidebarHeader>

      <SidebarContent>
        {!isMinisterio && <NavMain groups={sidebar} />}
      </SidebarContent>

      <SidebarFooter>
        {!isMinisterio && (
          <NavFooter items={footerNavItems} className="mt-auto" />
        )}
        <NavUser />
      </SidebarFooter>
    </Sidebar>
  );
}