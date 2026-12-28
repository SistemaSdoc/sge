import { useEffect, useState } from 'react';
import { UsersIcon } from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
import { TooltipProvider } from '@/components/ui/tooltip';
import { GrupoPapCard } from './group-card';

const SMALL_SCREEN_QUERY = '(max-width: 639px)';

export function GrupoPapCards({
  grupos = [],
  emptyTitle = 'Nenhum grupo cadastrado',
  emptyDescription = 'Tente ajustar os filtros acima.',
  emptyAction,
}) {
  const [isSmallScreen, setIsSmallScreen] = useState(false);

  useEffect(() => {
    const mediaQuery = window.matchMedia(SMALL_SCREEN_QUERY);

    const handleChange = (event) => setIsSmallScreen(event.matches);

    setIsSmallScreen(mediaQuery.matches);
    mediaQuery.addEventListener('change', handleChange);

    return () => mediaQuery.removeEventListener('change', handleChange);
  }, []);

  if (grupos.length === 0) {
    return (
      <EmptyState
        icon={UsersIcon}
        title={emptyTitle}
        description={emptyDescription}
        action={emptyAction}
        variant="compact"
      />
    );
  }

  return (
    <TooltipProvider>
      <div>
        {grupos.map((grupo) => (
          <GrupoPapCard
            key={grupo.id}
            grupo={grupo}
            isSmallScreen={isSmallScreen}
          />
        ))}
      </div>
    </TooltipProvider>
  );
}
