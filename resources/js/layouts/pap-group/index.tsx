import { AppContent } from '@/components/app-content';
import { AppDialog } from '@/components/app-dialog';
import { AppShell } from '@/components/app-shell';
import {
  obterNavGroups,
  PapGroupSidebar,
  PapGroupTopbar,
} from '@/components/navigation/desktop';
import { MobileBottomNav } from '@/components/navigation/mobile';
import type { PapGroupLayoutProps } from '@/types';

export default function PapGroupLayout({
  grupo,
  children,
  mobileHeader,
}: PapGroupLayoutProps) {
  const navigationGroups = obterNavGroups(grupo);

  return (
    <AppShell variant="sidebar">
      <AppDialog />

      <PapGroupSidebar grupo={grupo} />

      <AppContent
        variant="sidebar"
        className="pb-[calc(3.5rem+env(safe-area-inset-bottom)+0.5rem)] md:pb-0"
      >
        <PapGroupTopbar mobileHeader={mobileHeader} groups={navigationGroups} />

        <main className="flex-1 bg-background">{children}</main>
      </AppContent>

      <MobileBottomNav groups={navigationGroups} />
    </AppShell>
  );
}
