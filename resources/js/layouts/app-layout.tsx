// resources/js/layouts/app-layout.tsx
import { ErrorBoundary } from '@/components/error-boundary';
import AppLayoutTemplate from '@/layouts/app/app-sidebar-layout';
import type { BreadcrumbItem } from '@/types';

export default function AppLayout({
  breadcrumbs = [],
  children,
}: {
  breadcrumbs?: BreadcrumbItem[];
  children: React.ReactNode;
}) {
  return (
    <ErrorBoundary>
      <AppLayoutTemplate breadcrumbs={breadcrumbs}>
        {children}
        {/* Removido: <AppDialog /> e <AppDrawer /> */}
      </AppLayoutTemplate>
    </ErrorBoundary>
  );
}
