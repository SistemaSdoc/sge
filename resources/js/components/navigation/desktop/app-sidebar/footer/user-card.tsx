import { Link, router } from '@inertiajs/react';
import { ChevronsUpDown, LogOut, UserCircleIcon } from 'lucide-react';
import { show as tenantProfileShow } from '@/actions/App/Http/Controllers/Tenant/UserProfileController';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
  useSidebar,
} from '@/components/ui/sidebar';
import { useInitials } from '@/hooks/use-initials';
import { logout as tenantLogout } from '@/routes/tenant';
import type { User } from '@/types';

export function NavFooterUserCard({ user }: { user: User }) {
  const { state } = useSidebar();
  const getInitials = useInitials();
  const isCollapsed = state === 'collapsed';
  const avatar = (
    <Avatar className="size-8 overflow-hidden rounded-full after:rounded-full">
      <AvatarImage src={user.avatar} alt={user.nome} className="rounded-full" />

      <AvatarFallback className="rounded-full">
        {getInitials(user.nome)}
      </AvatarFallback>
    </Avatar>
  );

  return (
    <SidebarMenu className="mt-2">
      <SidebarMenuItem>
        <DropdownMenu>
          <DropdownMenuTrigger asChild>
            {isCollapsed ? (
              <button
                type="button"
                className="flex size-8 items-center justify-center border-0 bg-transparent p-0 shadow-none focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none data-[state=open]:bg-sidebar-accent data-[state=open]:shadow-[0_0_0_1px_var(--sidebar-border)]"
                data-test="sidebar-menu-button"
              >
                {avatar}
              </button>
            ) : (
              <SidebarMenuButton
                size="lg"
                variant="outline"
                className="h-auto min-h-12 cursor-pointer rounded-none text-sidebar-foreground hover:bg-sidebar-accent hover:text-sidebar-foreground hover:shadow-[0_0_0_1px_var(--sidebar-border)] data-[state=open]:bg-sidebar-accent data-[state=open]:font-semibold data-[state=open]:text-sidebar-foreground data-[state=open]:shadow-[0_0_0_1px_var(--sidebar-border)] data-[state=open]:hover:bg-sidebar-accent data-[state=open]:hover:shadow-[0_0_0_1px_var(--sidebar-border)]"
                data-test="sidebar-menu-button"
              >
                {avatar}

                <div className="grid min-w-0 flex-1 text-left text-sm leading-tight">
                  <span className="truncate font-medium">{user.nome}</span>

                  <span className="truncate text-xs text-sidebar-foreground/70">
                    {user.email}
                  </span>
                </div>

                <ChevronsUpDown className="ml-auto size-4 shrink-0 text-sidebar-foreground/60 group-data-[state=open]/menu-button:text-sidebar-foreground" />
              </SidebarMenuButton>
            )}
          </DropdownMenuTrigger>

          <DropdownMenuContent
            className="w-64 rounded-none"
            side={isCollapsed ? 'right' : 'top'}
            sideOffset={isCollapsed ? 12 : undefined}
            align={isCollapsed ? 'end' : 'start'}
          >
            <DropdownMenuLabel className="p-0 font-normal">
              <div className="flex items-center gap-3 p-2 text-left">
                <Avatar
                  size="lg"
                  className="overflow-hidden rounded-full after:rounded-full"
                >
                  <AvatarImage
                    src={user.avatar}
                    alt={user.nome}
                    className="rounded-full"
                  />

                  <AvatarFallback className="rounded-full">
                    {getInitials(user.nome)}
                  </AvatarFallback>
                </Avatar>

                <div className="grid min-w-0 flex-1 text-sm leading-tight">
                  <span className="font-medium wrap-break-word">
                    {user.nome}
                  </span>

                  <span className="text-xs break-all text-muted-foreground">
                    {user.email}
                  </span>
                </div>
              </div>
            </DropdownMenuLabel>

            <DropdownMenuSeparator />

            <DropdownMenuItem asChild>
              <Link href={tenantProfileShow(user.id)} prefetch>
                <UserCircleIcon />
                Meu Perfil
              </Link>
            </DropdownMenuItem>

            <DropdownMenuSeparator />

            <DropdownMenuItem
              onSelect={() => router.post(tenantLogout().url)}
              data-test="sidebar-logout-button"
            >
              <LogOut />
              Terminar sessão
            </DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>
      </SidebarMenuItem>
    </SidebarMenu>
  );
}
