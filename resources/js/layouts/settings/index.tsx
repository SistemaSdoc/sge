import { Link, usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn, toUrl } from '@/lib/utils';
import { edit as centralAppearanceEdit } from '@/routes/central/dashboard/appearance';
import { edit as tenantAppearanceEdit } from '@/routes/tenant/dashboard/appearance';
import type { SettingsLayoutProps } from '@/types';

export default function SettingsLayout({ children }: SettingsLayoutProps) {
  const { isCurrentOrParentUrl } = useCurrentUrl();
  const { isTenant } = usePage<{ isTenant: boolean }>().props;
  const appearanceEdit = isTenant
    ? tenantAppearanceEdit
    : centralAppearanceEdit;

  const sidebarNavItems = [
    {
      key: 'settings-appearance',
      title: 'Aparência',
      href: appearanceEdit(),
    },
  ];

  return (
    <div className="px-4 py-6">
      <Heading
        title="Configurações"
        description="Gerencie seu perfil e configurações da conta"
      />

      <div className="flex flex-col lg:flex-row lg:space-x-12">
        <aside className="w-full max-w-xl lg:w-48">
          <nav
            className="flex flex-col space-y-1 space-x-0"
            aria-label="Settings"
          >
            {sidebarNavItems.map((item, index) => (
              <Button
                key={`${toUrl(item.href)}-${index}`}
                size="sm"
                variant="ghost"
                asChild
                className={cn('w-full justify-start', {
                  'bg-muted': isCurrentOrParentUrl(item.href),
                })}
              >
                <Link href={item.href}>{item.title}</Link>
              </Button>
            ))}
          </nav>
        </aside>

        <Separator className="my-6 border lg:hidden" />

        <div className="mx-auto w-full flex-1 md:max-w-2xl">
          <section className="max-w-xl space-y-12">{children}</section>
        </div>
      </div>
    </div>
  );
}
