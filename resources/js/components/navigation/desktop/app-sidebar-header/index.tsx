import { usePage } from '@inertiajs/react';
import { ArrowLeft, Bell } from 'lucide-react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import {
  NotificacoesDrawer,
  useNotificacoes,
} from '@/components/notificacoes-drawer';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useBackNavigation } from '@/hooks/use-back-navigation';
import { useDrawer } from '@/hooks/use-drawer';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';
import type { MobileHeader } from '@/types/navigation';

/** Apresenta o cabeçalho principal e os controlos de navegação da página. */
export function AppSidebarHeader({
  breadcrumbs = [],
  mobileHeader,
}: {
  breadcrumbs?: BreadcrumbItemType[];
  mobileHeader?: MobileHeader;
}) {
  const { props } = usePage();

  const { openForm } = useDrawer();

  const { naoLidas } = useNotificacoes();
  const { showBackButton, navigateBack } = useBackNavigation(
    props.sidebar ?? [],
  );

  const pageTitle =
    mobileHeader?.title ||
    (typeof props.title === 'string' && props.title.trim()
      ? props.title
      : 'Início');

  const openNotifications = () => {
    openForm({
      title: 'Notificações',
      description: 'Consulte as novidades e solicitações da instituição.',
      closeOnOutsideClick: true,
      className: 'p-0',
      content: <NotificacoesDrawer />,
    });
  };

  return (
    <header className="sticky top-0 z-20 flex h-12 shrink-0 items-center gap-2 border-b bg-background/95 px-4 backdrop-blur supports-backdrop-filter:bg-background/80 md:h-16">
      <div className="flex h-full min-w-0 flex-1 items-center gap-2">
        <SidebarTrigger className="-ml-1 hidden bg-transparent hover:cursor-pointer md:inline-flex dark:bg-transparent" />
        {showBackButton && (
          <Button
            type="button"
            variant="ghost"
            size="icon"
            className="-ml-2 size-8 shrink-0 focus-visible:ring-2 md:hidden"
            onClick={navigateBack}
            aria-label="Voltar"
          >
            <ArrowLeft className="size-5" />
          </Button>
        )}

        <Separator
          orientation="vertical"
          className="mx-1 hidden h-full md:block"
        />

        <span className="block min-w-0 truncate text-base font-semibold md:hidden">
          {pageTitle}
        </span>

        <div className="hidden md:block">
          <Breadcrumbs breadcrumbs={breadcrumbs} />
        </div>
      </div>

      <div className="ml-auto shrink-0">
        <Button
          type="button"
          variant="ghost"
          size="icon"
          className="relative hover:cursor-pointer"
          onClick={openNotifications}
          aria-label="Abrir notificações"
        >
          <Bell className="size-5" />
          {naoLidas > 0 && (
            <Badge
              variant="destructive"
              className="absolute -top-1 -right-1 flex size-4 items-center justify-center rounded-full p-0 text-[10px]"
            >
              {naoLidas > 9 ? '9+' : naoLidas}
            </Badge>
          )}
        </Button>
      </div>
    </header>
  );
}
