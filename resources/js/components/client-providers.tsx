// resources/js/components/client-providers.tsx
import { ClientToaster } from '@/components/client-toaster';
import { TooltipProvider } from '@/components/ui/tooltip';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { AppDialog } from '@/components/app-dialog';
import { AppDrawer } from '@/components/app-drawer';

export function ClientProviders({ children }: { children: React.ReactNode }) {
  useFlashToast();

  return (
    <TooltipProvider delayDuration={0}>
      {children}

      {/* Estes dois devem viver no nível mais alto possível */}
      <AppDialog />
      <AppDrawer />

      <ClientToaster />
    </TooltipProvider>
  );
}
