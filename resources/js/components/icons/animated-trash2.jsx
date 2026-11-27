import { Trash2 } from 'lucide-react';
import { cn } from '@/lib/utils';

const ANIMATED_TRASH_CLASSES = [
  'size-4 shrink-0 text-current',
  '[&>path:nth-of-type(1)]:[transform-box:view-box]',
  '[&>path:nth-of-type(1)]:origin-[19px_6px]',
  '[&>path:nth-of-type(1)]:transition-transform',
  '[&>path:nth-of-type(1)]:duration-200',
  '[&>path:nth-of-type(1)]:ease-in-out',
  '[&>path:nth-of-type(3)]:[transform-box:view-box]',
  '[&>path:nth-of-type(3)]:origin-[19px_6px]',
  '[&>path:nth-of-type(3)]:transition-transform',
  '[&>path:nth-of-type(3)]:duration-200',
  '[&>path:nth-of-type(3)]:ease-in-out',
  'group-hover:[&>path:nth-of-type(1)]:rotate-[12deg]',
  'group-hover:[&>path:nth-of-type(3)]:rotate-[12deg]',
].join(' ');

export function AnimatedTrash2({ className, ...props }) {
  return (
    <Trash2 className={cn(ANIMATED_TRASH_CLASSES, className)} {...props} />
  );
}
