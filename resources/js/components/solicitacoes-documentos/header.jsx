import { Link } from '@inertiajs/react';

import {
  Breadcrumb,
  BreadcrumbItem,
  BreadcrumbLink,
  BreadcrumbList,
  BreadcrumbPage,
  BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
import { Card, CardDescription, CardHeader } from '@/components/ui/card';

// Cabeçalho comum, no padrão das Pautas:
// "Documentos > Página", descrição, separadores de navegação e, se houver,
// a linha "Filtros" com os selects passados em children.
// links: [{ key, label, href, active, contagem? }]
export default function DocumentosHeader({
  title,
  description,
  links = [],
  action = null, // botão no canto do cabeçalho (ex.: Histórico)
  children,
}) {
  return (
    <Card className="gap-0! overflow-visible pb-0">
      <CardHeader className="border-b border-foreground/10">
        <div className="flex items-start justify-between gap-3">
          <div className="min-w-0 space-y-1">
            <Breadcrumb>
              <BreadcrumbList className="flex-wrap">
                <BreadcrumbItem className="min-w-0">
                  <BreadcrumbLink asChild>
                    <span className="text-sm font-semibold text-primary">
                      Documentos
                    </span>
                  </BreadcrumbLink>
                </BreadcrumbItem>
                <BreadcrumbSeparator />
                <BreadcrumbItem className="min-w-0">
                  <BreadcrumbPage className="text-sm font-semibold text-secondary">
                    {title}
                  </BreadcrumbPage>
                </BreadcrumbItem>
              </BreadcrumbList>
            </Breadcrumb>

            {description && <CardDescription>{description}</CardDescription>}
          </div>

          {action && <div className="shrink-0">{action}</div>}
        </div>
      </CardHeader>

      {links.length > 1 && (
        <nav
          aria-label="Secções de documentos"
          className="flex flex-wrap gap-x-6 border-b border-foreground/10 px-4"
        >
          {links.map((link) => (
            <Link
              key={link.key}
              href={link.href}
              aria-current={link.active ? 'page' : undefined}
              className={`-mb-px flex items-center gap-2 border-b-2 py-2.5 text-sm font-medium ${
                link.active
                  ? 'border-primary text-foreground'
                  : 'border-transparent text-muted-foreground hover:text-foreground'
              }`}
            >
              {link.label}
              {link.contagem > 0 && (
                <span className="rounded-sm bg-amber-50 px-1.5 text-xs font-normal text-amber-700">
                  {link.contagem}
                </span>
              )}
            </Link>
          ))}
        </nav>
      )}

      {children && (
        <div className="flex flex-col gap-3 overflow-hidden px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:gap-0">
          <h2 className="text-sm font-semibold whitespace-nowrap">Filtros</h2>
          <div className="flex w-full flex-col justify-end gap-2 sm:w-auto sm:flex-row">
            {children}
          </div>
        </div>
      )}
    </Card>
  );
}