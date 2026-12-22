import { X } from 'lucide-react';
import { NavUser } from '@/components/navigation/shared/nav-user';
import { Button } from '@/components/ui/button';
import {
  DrawerClose,
  DrawerHandle,
  DrawerHeader as DrawerHeaderPrimitive,
  DrawerTitle,
} from '@/components/ui/drawer';

/** Reúne a pega, o fecho e o trigger da conta acima da lista. */
export function DrawerHeader({ closeButtonRef, onNavigate }) {
  return (
    <div className="shrink-0 bg-background">
      <div className="relative flex h-11 w-full items-center justify-center">
        <DrawerHandle className="absolute! inset-0! z-0 h-full! w-full! cursor-grab touch-none rounded-none! bg-transparent! opacity-100! active:cursor-grabbing" />

        <span className="pointer-events-none absolute top-1/2 left-1/2 z-1 block h-1 w-25 -translate-x-1/2 -translate-y-1/2 rounded-none bg-muted" />

        <DrawerClose asChild>
          <Button
            ref={closeButtonRef}
            type="button"
            variant="ghost"
            size="icon"
            aria-label="Fechar menu"
            className="absolute top-1/2 right-4 z-10 size-8 -translate-y-1/2"
            data-vaul-no-drag
          >
            <X aria-hidden="true" />
          </Button>
        </DrawerClose>
      </div>

      <DrawerHeaderPrimitive className="min-h-14 flex-row items-center border-b border-border p-0">
        <DrawerTitle className="sr-only">Menu</DrawerTitle>

        <div className="w-full min-w-0">
          <NavUser
            compact
            dropdownSide="bottom"
            dropdownAlign="start"
            onNavigate={onNavigate}
            triggerHelperText="Toque para ver opções da conta"
            triggerClassName="h-auto min-h-14 w-full rounded-none border-0 bg-transparent px-4 py-0 hover:bg-transparent active:bg-muted/60 active:text-sidebar-foreground focus-visible:ring-inset data-[state=open]:bg-transparent"
          />
        </div>
      </DrawerHeaderPrimitive>
    </div>
  );
}
