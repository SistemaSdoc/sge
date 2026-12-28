import { usePage } from '@inertiajs/react';
import { useCallback, useState } from 'react';
import { AppContent } from '@/components/app-content';
import { AppDialog } from '@/components/app-dialog';
import { AppDrawer } from '@/components/app-drawer';
// import { ErrorBoundary } from '@/components/error-boundary';
import { AppShell } from '@/components/app-shell';
import { AppSidebar, AppSidebarHeader } from '@/components/navigation/desktop';
import { MobileBottomNav } from '@/components/navigation/mobile';
import { BreadcrumbCaptureProvider } from '@/components/ui/breadcrumb';
import type { AppLayoutProps } from '@/types';
import type { BreadcrumbItem, NavGroup } from '@/types/navigation';

type AppLayoutPageProps = {
  isTenant?: boolean;
  sidebar?: NavGroup[];
};

export default function AppLayout({
  children,
  breadcrumbs = [],
  mobileHeader,
}: AppLayoutProps) {
  const page = usePage<AppLayoutPageProps>();
  const { sidebar } = page.props;
  const isTenant = page.props.isTenant === true;
  const [capturedBreadcrumbs, setCapturedBreadcrumbs] = useState<{
    component: string;
    items: Record<string, BreadcrumbItem[]>;
  }>({ component: '', items: {} });

  const captureBreadcrumbs = useCallback(
    (id: string, items: BreadcrumbItem[]) => {
      setCapturedBreadcrumbs((current) => {
        const pageItems =
          current.component === page.component ? { ...current.items } : {};

        if (items.length > 0) {
          pageItems[id] = items;
        } else {
          delete pageItems[id];
        }

        return { component: page.component, items: pageItems };
      });
    },
    [page.component],
  );

  const pageBreadcrumbs =
    isTenant && capturedBreadcrumbs.component === page.component
      ? (Object.values(capturedBreadcrumbs.items).sort(
          (left, right) => right.length - left.length,
        )[0] ?? [])
      : [];

  const headerBreadcrumbs =
    breadcrumbs.length > 0
      ? breadcrumbs
      : pageBreadcrumbs.length > 0
        ? pageBreadcrumbs
        : isTenant && (mobileHeader?.breadcrumbs?.length ?? 0) > 1
          ? (mobileHeader?.breadcrumbs ?? [])
          : [];

  return (
    <AppShell variant="sidebar">
      <AppSidebar />

      <AppContent
        variant="sidebar"
        className="pb-[calc(3.5rem+env(safe-area-inset-bottom)+0.5rem)] md:pb-0"
      >
        <AppSidebarHeader
          breadcrumbs={headerBreadcrumbs}
          mobileHeader={mobileHeader}
        />
        {isTenant ? (
          <BreadcrumbCaptureProvider onCapture={captureBreadcrumbs}>
            {children}
          </BreadcrumbCaptureProvider>
        ) : (
          children
        )}
        <AppDialog />
        <AppDrawer />
      </AppContent>

      <MobileBottomNav groups={sidebar} />
    </AppShell>
  );
}
