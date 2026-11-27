import { usePage } from '@inertiajs/react';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { SidebarTrigger } from '@/components/ui/sidebar';

function obterIniciais(nome) {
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

export function Topbar() {
  const { props } = usePage();
  const nomeUtilizador = props.auth?.user?.nome ?? 'Utilizador';

  return (
    <header className="sticky top-0 z-20 flex h-16 shrink-0 items-center gap-2 border-b bg-background/95 px-4 backdrop-blur supports-backdrop-filter:bg-background/80">
      <SidebarTrigger className="-ml-1 bg-transparent hover:cursor-pointer dark:bg-transparent" />
      <div className="ml-auto">
        <Avatar size="sm">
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
