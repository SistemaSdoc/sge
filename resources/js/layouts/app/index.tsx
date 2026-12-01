import { usePage } from '@inertiajs/react';
import { AppContent } from '@/components/app-content';
import { AppDialog } from '@/components/app-dialog';
import { AppDrawer } from '@/components/app-drawer';
// import { ErrorBoundary } from '@/components/error-boundary';
import { AppShell } from '@/components/app-shell';
import { AppSidebar, AppSidebarHeader } from '@/components/navigation/desktop';
import { MobileBottomNav } from '@/components/navigation/mobile';
import type { AppLayoutProps } from '@/types';

export default function AppLayout({
  children,
  breadcrumbs = [],
  mobileHeader,
}: AppLayoutProps) {
  const { sidebar } = usePage().props;

  return (
    // <ErrorBoundary>
    <AppShell variant="sidebar">
      <AppSidebar />

      <AppContent
        variant="sidebar"
        className="pb-[calc(3.5rem+env(safe-area-inset-bottom)+0.5rem)] md:pb-0"
      >
        <AppSidebarHeader
          breadcrumbs={breadcrumbs}
          mobileHeader={mobileHeader}
        />
        {children}
        <AppDialog />
        <AppDrawer />
      </AppContent>

      <MobileBottomNav groups={sidebar} />
    </AppShell>
    // </ErrorBoundary>
  );
}
