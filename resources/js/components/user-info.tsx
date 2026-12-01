import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/hooks/use-initials';
import type { User } from '@/types';

export function UserInfo({
  user,
  compact = false,
  showEmail = !compact,
  helperText,
}: {
  user: User;
  compact?: boolean;
  showEmail?: boolean;
  helperText?: string;
}) {
  const getInitials = useInitials();

  return (
    <>
      <Avatar
        className={`overflow-hidden rounded-full ${
          compact ? 'size-9' : 'h-8 w-8'
        }`}
      >
        <AvatarImage src={user.avatar} alt={user.nome} />

        <AvatarFallback className="rounded-lg bg-neutral-200 text-secondary dark:bg-neutral-700 dark:text-white">
          {getInitials(user.nome)}
        </AvatarFallback>
      </Avatar>

      <div
        className={`grid flex-1 text-left text-sm leading-tight ${
          compact ? 'min-w-0' : ''
        }`}
      >
        <span className="truncate font-medium">{user.nome}</span>

        {helperText && (
          <span className="truncate text-[11px] leading-none text-muted-foreground">
            {helperText}
          </span>
        )}

        {showEmail && (
          <span
            className={`text-xs text-muted-foreground ${
              compact ? 'truncate' : ''
            }`}
          >
            {user.email}
          </span>
        )}
      </div>
    </>
  );
}
