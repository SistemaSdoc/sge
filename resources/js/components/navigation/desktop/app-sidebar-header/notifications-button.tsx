import { Bell } from 'lucide-react';
import {
  NotificacoesDrawer,
  useNotificacoes,
} from '@/components/notificacoes-drawer';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useDrawer } from '@/hooks/use-drawer';

export function AppSidebarHeaderNotificationsButton() {
  const { openForm } = useDrawer();
  const { naoLidas } = useNotificacoes();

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
    <Button
      type="button"
      variant="ghost"
      size="icon"
      className="relative hover:cursor-pointer"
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
  );
}
