import { Search } from 'lucide-react';
import { Button } from '@/components/ui/button';
import type { CommandPaletteMobileTriggerProps } from '@/types/command-palette';

export function CommandPaletteMobileTrigger({
  onOpenChange,
}: CommandPaletteMobileTriggerProps) {
  return (
    <Button
      type="button"
      variant="ghost"
      size="icon"
      className="md:hidden"
      aria-label="Pesquisar"
      onClick={() => onOpenChange(true)}
    >
      <Search aria-hidden="true" />
    </Button>
  );
}
