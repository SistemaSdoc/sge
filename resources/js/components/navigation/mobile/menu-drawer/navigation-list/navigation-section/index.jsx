import { NavigationItem } from '../../navigation-item';

/** Agrupa itens por secção; sem rótulo, apresenta-os em modo plano. */
export function NavigationSection({
  activeItemKey,
  index,
  onNavigate,
  section,
}) {
  return (
    <section
      aria-labelledby={section.label ? `mobile-nav-group-${index}` : undefined}
    >
      {section.label && (
        <h2
          id={`mobile-nav-group-${index}`}
          className="px-4 pt-4 pb-1 text-xs font-medium tracking-wide text-muted-foreground uppercase"
        >
          {section.label}
        </h2>
      )}

      <ul className="divide-y divide-border/50">
        {section.items.map((item) => (
          <NavigationItem
            key={item.key}
            active={item.key === activeItemKey}
            item={item}
            onNavigate={onNavigate}
          />
        ))}
      </ul>
    </section>
  );
}
