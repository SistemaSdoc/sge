import { getMobileDisplayName } from '@/utils/display-name';

export function GreetingHeader({ greeting, userName, todayFormatted }) {
  const fullName = userName?.trim() || 'Utilizador';
  const mobileName = getMobileDisplayName(fullName);

  return (
    <div className="space-y-1">
      <h1 className="min-w-0 truncate text-lg leading-snug font-medium whitespace-nowrap text-foreground md:overflow-visible md:whitespace-normal">
        {greeting},{' '}
        <span className="text-secondary md:hidden">{mobileName}</span>
        <span className="hidden text-secondary md:inline">{fullName}</span>
      </h1>

      <p className="text-sm font-light text-muted-foreground/70">
        {todayFormatted}
      </p>
    </div>
  );
}
