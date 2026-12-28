import { router } from '@inertiajs/react';
import { UserSquareIcon } from 'lucide-react';
import { CommandItem } from '@/components/ui/command';
import type { CommandPaletteProfileActionProps } from '@/types/command-palette';

export function CommandPaletteProfileAction({
  profileUrl,
  onOpenChange,
}: CommandPaletteProfileActionProps) {
  return (
    <CommandItem
      value="Meu perfil"
      onSelect={() => {
        onOpenChange(false);
        router.visit(profileUrl);
      }}
    >
      <UserSquareIcon aria-hidden="true" />
      <span>Meu perfil</span>
    </CommandItem>
  );
}
