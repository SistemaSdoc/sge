import { Search } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Kbd, KbdGroup } from '@/components/ui/kbd';
import type { CommandPaletteDesktopTriggerProps } from '@/types/command-palette';

export function CommandPaletteDesktopTrigger({
  modifier,
  onOpenChange,
}: CommandPaletteDesktopTriggerProps) {
  return (
    <Button
      type="button"
      variant="outline"
      aria-label="Pesquisar páginas e ações"
      onClick={() => onOpenChange(true)}
      className="h-8 w-full justify-start gap-2 px-2.5"
    >
      <Search data-icon="inline-start" aria-hidden="true" />

      <span className="min-w-0 flex-1 truncate text-left">Pesquisar…</span>

      <KbdGroup className="ml-auto inline-flex">
        <Kbd>{modifier}</Kbd>
        <Kbd>K</Kbd>
      </KbdGroup>
    </Button>
  );
}
