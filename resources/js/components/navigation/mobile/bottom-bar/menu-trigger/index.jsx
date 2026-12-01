import { Ellipsis } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { DrawerTrigger } from '@/components/ui/drawer';

/** Abre o drawer e indica a secção atual ou aberta. */
export function MenuTrigger({ active, buttonRef, open }) {
  return (
    <DrawerTrigger asChild>
      <Button
        ref={buttonRef}
        type="button"
        variant="ghost"
        aria-haspopup="dialog"
        aria-expanded={open}
        aria-label="Menu"
        className="group flex h-full min-h-12 min-w-0 flex-col items-center justify-center gap-0.5 rounded-none px-1 text-center text-foreground transition-colors duration-150 outline-none hover:bg-transparent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring motion-reduce:transition-none"
      >
        <span
          className={`flex h-7 w-14 items-center justify-center rounded-md transition-colors duration-150 motion-reduce:transition-none ${
            active ? 'bg-muted' : 'group-active:bg-muted/60'
          }`}
        >
          <Ellipsis
            aria-hidden="true"
            className={`size-5 shrink-0 transition-colors duration-150 motion-reduce:transition-none ${
              active ? 'text-secondary' : 'text-muted-foreground'
            }`}
          />
        </span>
        <span
          className={`w-full max-w-full truncate px-1 text-[11px] leading-none transition-colors duration-150 motion-reduce:transition-none ${
            active ? 'font-medium text-foreground' : 'text-muted-foreground'
          }`}
        >
          Menu
        </span>
      </Button>
    </DrawerTrigger>
  );
}
