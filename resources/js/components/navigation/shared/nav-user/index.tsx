import { usePage } from '@inertiajs/react';
import { ChevronsUpDown } from 'lucide-react';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
  useSidebar,
} from '@/components/ui/sidebar';
import { UserInfo } from '@/components/user-info';
import { UserMenuContent } from '@/components/user-menu-content';
import { useIsMobile } from '@/hooks/use-mobile';
import { cn } from '@/lib/utils';

type Props = {
  compact?: boolean;
  dropdownSide?: 'top' | 'right' | 'bottom' | 'left';
  dropdownAlign?: 'start' | 'center' | 'end';
  onNavigate?: () => void;
  triggerClassName?: string;
  triggerHelperText?: string;
};

export function NavUser({
  compact = false,
  dropdownSide,
  dropdownAlign = 'end',
  onNavigate,
  triggerClassName,
  triggerHelperText,
}: Props) {
  const { auth } = usePage().props;
  const { state } = useSidebar();
  const isMobile = useIsMobile();

  if (!auth.user) {
    return null;
  }

  return (
    <SidebarMenu>
      <SidebarMenuItem>
        <DropdownMenu>
          <DropdownMenuTrigger asChild className="hover:cursor-pointer">
            <SidebarMenuButton
              size="lg"
              variant="outline"
              className={cn(
                'group text-sidebar-foreground hover:bg-sidebar-accent hover:text-sidebar-foreground hover:shadow-[0_0_0_1px_var(--sidebar-border)] data-[state=open]:bg-sidebar-accent data-[state=open]:font-semibold data-[state=open]:text-sidebar-foreground data-[state=open]:shadow-[0_0_0_1px_var(--sidebar-border)] data-[state=open]:hover:bg-sidebar-accent data-[state=open]:hover:shadow-[0_0_0_1px_var(--sidebar-border)]',
                triggerClassName,
              )}
              data-test="sidebar-menu-button"
            >
              <UserInfo
                user={auth.user}
                compact={compact}
                helperText={triggerHelperText}
              />

              <ChevronsUpDown className="ml-auto size-4" />
            </SidebarMenuButton>
          </DropdownMenuTrigger>

          <DropdownMenuContent
            className={`w-(--radix-dropdown-menu-trigger-width) ${
              compact ? 'min-w-0' : 'min-w-56'
            }`}
            align={dropdownAlign}
            side={
              dropdownSide ??
              (isMobile ? 'bottom' : state === 'collapsed' ? 'left' : 'bottom')
            }
          >
            <UserMenuContent user={auth.user} onNavigate={onNavigate} />
          </DropdownMenuContent>
        </DropdownMenu>
      </SidebarMenuItem>
    </SidebarMenu>
  );
}
