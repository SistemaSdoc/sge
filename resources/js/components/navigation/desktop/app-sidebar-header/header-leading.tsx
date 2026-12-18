import { ArrowLeft } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { SidebarTrigger } from '@/components/ui/sidebar';

type AppSidebarHeaderLeadingProps = {
  title: string;
  showBackButton: boolean;
  onBack: () => void;
  isTenant: boolean;
};

export function AppSidebarHeaderLeading({
  title,
  showBackButton,
  onBack,
  isTenant,
}: AppSidebarHeaderLeadingProps) {
  return (
    <div
      className={
        isTenant
          ? 'flex h-full min-w-0 grow-0 items-center gap-2'
          : 'flex h-full min-w-0 flex-1 items-center gap-2'
      }
    >
      <SidebarTrigger className="-ml-1 hidden bg-transparent hover:cursor-pointer md:inline-flex dark:bg-transparent" />
      {showBackButton && (
        <Button
          type="button"
          variant="ghost"
          size="icon"
          className="-ml-2 size-8 shrink-0 focus-visible:ring-2 md:hidden"
          onClick={onBack}
          aria-label="Voltar"
        >
          <ArrowLeft className="size-5" />
        </Button>
      )}

      <Separator
        orientation="vertical"
        className="mx-1 hidden h-full md:block"
      />

      {title && (
        <span className="min-w-0 truncate text-sm font-semibold">{title}</span>
      )}
    </div>
  );
}
