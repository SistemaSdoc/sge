import { Link, usePage } from '@inertiajs/react';
import { index } from '@/actions/App/Http/Controllers/Central/DashboardController';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/navigation/desktop/app-sidebar/footer';
import { NavMain } from '@/components/navigation/desktop/app-sidebar/nav-main';
import { LegacyNavMain } from '@/components/navigation/shared/nav-main';
import { NavUser } from '@/components/navigation/shared/nav-user';
import {
  Sidebar,
  SidebarContent,
  SidebarFooter,
  SidebarHeader,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
} from '@/components/ui/sidebar';
import { resolveIcon } from '@/lib/icon-registry';
import { edit as tenantAppearanceEdit } from '@/routes/tenant/dashboard/appearance';
import type { LocalNavItem } from '@/types';

/** Apresenta a navegação lateral principal da aplicação. */
export function AppSidebar() {
  const { sidebar, isTenant, auth } = usePage<{ isTenant: boolean }>().props;
  const isMinisterio = Boolean(auth?.isMinisterio);

  const footerNavItems: LocalNavItem[] = isTenant
    ? [
        {
          title: 'Definições',
          href: tenantAppearanceEdit().url,
          icon: resolveIcon('Settings2'),
        },
        {
          title: 'Ajuda',
          href: '#',
          icon: resolveIcon('HelpCircle'),
          disabled: true,
        },
      ]
    : [];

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

      <SidebarContent className="pt-2">
        {isTenant || isMinisterio ? (
          <NavMain groups={sidebar} />
        ) : (
          <LegacyNavMain groups={sidebar} />
        )}
      </SidebarContent>

      <SidebarFooter>
        {!isMinisterio && (
          <NavFooter
            items={footerNavItems}
            user={isTenant ? auth.user : null}
            className="mt-auto"
          />
        )}

        {!isTenant && <NavUser />}
      </SidebarFooter>
    </Sidebar>
  );
}
