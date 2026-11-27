import { AppDialog } from '@/components/app-dialog';
import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { NavUser } from '@/components/nav-user';
import { Sidebar, SidebarFooter } from '@/components/ui/sidebar';
import { Sidebar as PapSidebar } from './pap-group/sidebar.jsx';
import { Topbar } from './pap-group/topbar.jsx';

export default function PapGroupLayout({ grupo, children, rotas }) {
  return (
    <AppShell variant="sidebar">
      <AppDialog />

      <Sidebar collapsible="icon" variant="sidebar">
        <PapSidebar grupo={grupo} rotas={rotas} />

        <SidebarFooter>
          <NavUser />
        </SidebarFooter>
      </Sidebar>

      <AppContent variant="sidebar">
        <Topbar />

        <main className="flex-1 bg-background">{children}</main>
      </AppContent>
    </AppShell>
  );
}
