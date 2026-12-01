import { usePage } from '@inertiajs/react';
import { ArrowLeft, Bell } from 'lucide-react';
import {
  NotificacoesDrawer,
  useNotificacoes,
} from '@/components/notificacoes-drawer';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useBackNavigation } from '@/hooks/use-back-navigation';
import { useDrawer } from '@/hooks/use-drawer';
import type { MobileHeader, NavGroup } from '@/types';

type PapTopbarPageProps = {
  auth?: {
    user?: {
      nome?: string;
      avatar?: string | null;
    };
  };
  title?: unknown;
};

function obterIniciais(nome: string): string {
  return (
    nome
      .trim()
      .split(/\s+/)
      .slice(0, 2)
      .map((parte) => parte[0])
      .join('')
      .toLocaleUpperCase() || 'U'
  );
}

export function PapGroupTopbar({
  mobileHeader,
  groups = [],
}: {
  mobileHeader?: MobileHeader;
  groups?: NavGroup[];
}) {
  const { props } = usePage<PapTopbarPageProps>();
  const nomeUtilizador = props.auth?.user?.nome ?? 'Utilizador';
  const { openForm } = useDrawer();
  const { naoLidas } = useNotificacoes();
  const { showBackButton, navigateBack } = useBackNavigation(groups);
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

      <span className="min-w-0 flex-1 truncate text-base font-semibold md:hidden">
        {pageTitle}
      </span>

      <div className="ml-auto flex shrink-0 items-center">
        <Button
          type="button"
          variant="ghost"
          size="icon"
          className="relative md:hidden"
          onClick={openNotifications}
          aria-label="Abrir notificações"
        >
          <Bell />
          {naoLidas > 0 && (
            <Badge
              variant="destructive"
              className="absolute -top-1 -right-1 flex size-4 items-center justify-center rounded-full p-0 text-[10px]"
            >
              {naoLidas > 9 ? '9+' : naoLidas}
            </Badge>
          )}
        </Button>

        <Avatar size="sm" className="hidden md:flex">
          <AvatarImage
            src={props.auth?.user?.avatar ?? undefined}
            alt={nomeUtilizador}
          />
          <AvatarFallback>{obterIniciais(nomeUtilizador)}</AvatarFallback>
        </Avatar>
      </div>
    </header>
  );
}
