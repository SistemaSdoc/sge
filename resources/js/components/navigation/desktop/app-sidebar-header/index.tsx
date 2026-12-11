import { usePage } from '@inertiajs/react';
import { useState } from 'react';
import { show as tenantProfileShow } from '@/actions/App/Http/Controllers/Tenant/UserProfileController';
import {
  CommandPalette,
  CommandPaletteDesktopTrigger,
  CommandPaletteMobileTrigger,
} from '@/components/navigation/command-palette';
import { useBackNavigation } from '@/hooks/use-back-navigation';
import { useCommandPaletteShortcut } from '@/hooks/use-command-palette-shortcut';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';
import type { MobileHeader, NavGroup } from '@/types/navigation';
import { AppSidebarHeaderLeading } from './header-leading';
import { AppSidebarHeaderNotificationsButton } from './notifications-button';
import type { AppSidebarHeaderUser } from './user-menu';
import { AppSidebarHeaderUserMenu } from './user-menu';

type AppSidebarHeaderPageProps = {
  auth?: {
    user?: AppSidebarHeaderUser | null;
  };
  isTenant?: boolean;
  sidebar?: NavGroup[];
  title?: unknown;
};

/** Apresenta o cabeçalho principal e os controlos de navegação da página. */
export function AppSidebarHeader({
  mobileHeader,
}: {
  breadcrumbs?: BreadcrumbItemType[];
  mobileHeader?: MobileHeader;
}) {
  const [commandPaletteOpen, setCommandPaletteOpen] = useState(false);
  const page = usePage<AppSidebarHeaderPageProps>();
  const { props } = page;

  const { showBackButton, navigateBack } = useBackNavigation(
    props.sidebar ?? [],
  );
  const isTenant = props.isTenant === true;
  const shortcutModifier = useCommandPaletteShortcut(
    setCommandPaletteOpen,
    isTenant,
  );
  const pageTitle = isTenant
    ? mobileHeader?.title.trim() ||
      (typeof props.title === 'string' ? props.title.trim() : '')
    : mobileHeader?.title?.trim() ||
      (typeof props.title === 'string' && props.title.trim()
        ? props.title
        : 'Início');

  const profileUrl =
    isTenant && props.auth?.user
      ? tenantProfileShow(props.auth.user.id).url
      : undefined;

  return (
    <header className="sticky top-0 z-20 flex h-12 shrink-0 items-center gap-2 border-b bg-background/95 px-4 backdrop-blur supports-backdrop-filter:bg-background/80 md:h-16">
      <AppSidebarHeaderLeading
        title={pageTitle}
        showBackButton={showBackButton}
        onBack={navigateBack}
        isTenant={isTenant}
      />

      {isTenant && (
        <div className="hidden min-w-0 flex-1 justify-center md:flex">
          <div className="w-full md:max-w-md md:min-w-70">
            <CommandPaletteDesktopTrigger
              modifier={shortcutModifier}
              onOpenChange={setCommandPaletteOpen}
            />
          </div>
        </div>
      )}

      <div
        className={
          isTenant
            ? 'ml-auto flex shrink-0 items-center gap-1'
            : 'ml-auto shrink-0'
        }
      >
        {isTenant && (
          <CommandPaletteMobileTrigger onOpenChange={setCommandPaletteOpen} />
        )}

        <AppSidebarHeaderNotificationsButton />

        {isTenant && props.auth?.user && (
          <AppSidebarHeaderUserMenu user={props.auth.user} />
        )}
      </div>

      {isTenant && (
        <CommandPalette
          groups={props.sidebar ?? []}
          open={commandPaletteOpen}
          onOpenChange={setCommandPaletteOpen}
          profileUrl={profileUrl}
        />
      )}
    </header>
  );
}
