import { Link, router } from '@inertiajs/react';
import { LogOut, UserCircleIcon } from 'lucide-react';
import { show as tenantProfileShow } from '@/actions/App/Http/Controllers/Tenant/UserProfileController';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useInitials } from '@/hooks/use-initials';
import { logout as tenantLogout } from '@/routes/tenant';

export type AppSidebarHeaderUser = {
  id: string;
  nome: string;
  email: string;
  avatar?: string | null;
};

export function AppSidebarHeaderUserMenu({
  user,
}: {
  user: AppSidebarHeaderUser;
}) {
  const getInitials = useInitials();

  return (
    <DropdownMenu>
      <DropdownMenuTrigger asChild>
        <Button
          type="button"
          variant="ghost"
          size="icon"
          className="size-9 rounded-full p-0 hover:cursor-pointer"
          aria-label="Abrir menu do utilizador"
        >
          <Avatar className="size-8">
            <AvatarImage src={user.avatar ?? undefined} alt={user.nome} />
            <AvatarFallback>{getInitials(user.nome)}</AvatarFallback>
          </Avatar>
        </Button>
      </DropdownMenuTrigger>

      <DropdownMenuContent className="w-44" side="bottom" align="end">
        <DropdownMenuItem asChild>
          <Link href={tenantProfileShow(user.id)} prefetch>
            <UserCircleIcon />
            Meu Perfil
          </Link>
        </DropdownMenuItem>

        <DropdownMenuSeparator />

        <DropdownMenuItem
          onSelect={() => router.post(tenantLogout().url)}
          data-test="header-logout-button"
        >
          <LogOut />
          Terminar sessão
        </DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenu>
  );
}
