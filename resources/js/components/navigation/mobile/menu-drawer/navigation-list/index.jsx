import { NavigationSection } from './navigation-section';

/** Área rolável do drawer com os grupos de navegação secundária. */
export function NavigationList({ activeItemKey, onNavigate, sections }) {
  return (
    <div className="min-h-0 flex-1 overflow-y-auto overscroll-contain pb-[calc(1rem+env(safe-area-inset-bottom))]">
      {sections.length > 0 ? (
        <div>
          {sections.map((section, sectionIndex) => (
            <NavigationSection
              key={section.label ?? `flat-${sectionIndex}`}
              activeItemKey={activeItemKey}
              index={sectionIndex}
              onNavigate={onNavigate}
              section={section}
            />
          ))}
        </div>
      ) : (
        <p className="py-8 text-center text-sm text-muted-foreground">
          Não existem outras secções disponíveis.
        </p>
      )}
    </div>
  );
}
