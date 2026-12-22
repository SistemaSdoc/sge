import {
  Command,
  CommandDialog,
  CommandEmpty,
  CommandGroup,
  CommandInput,
  CommandList,
  CommandSeparator,
} from '@/components/ui/command';
import type { CommandPaletteDialogProps } from '@/types/command-palette';
import { CommandPaletteNavigationItem } from './navigation-item';
import { CommandPaletteProfileAction } from './profile-action';

export function CommandPaletteDialog({
  groups,
  open,
  onOpenChange,
  profileUrl,
}: CommandPaletteDialogProps) {
  return (
    <CommandDialog
      open={open}
      onOpenChange={onOpenChange}
      className="sm:max-w-xl"
      title="Pesquisar"
      description="Procure páginas da navegação e ações disponíveis."
    >
      <Command>
        <CommandInput placeholder="Pesquisar páginas e ações…" />
        <CommandList>
          <CommandEmpty>Nenhum resultado encontrado.</CommandEmpty>

          <CommandGroup heading="Ir para">
            {groups.flatMap((group) =>
              group.items
                .filter((item) => !item.disabled)
                .map((item) => (
                  <CommandPaletteNavigationItem
                    key={`${group.id}:${item.key}`}
                    group={group}
                    item={item}
                    onOpenChange={onOpenChange}
                  />
                )),
            )}
          </CommandGroup>

          {profileUrl && (
            <>
              <CommandSeparator />

              <CommandGroup heading="Ações">
                <CommandPaletteProfileAction
                  profileUrl={profileUrl}
                  onOpenChange={onOpenChange}
                />
              </CommandGroup>
            </>
          )}
        </CommandList>
      </Command>
    </CommandDialog>
  );
}
