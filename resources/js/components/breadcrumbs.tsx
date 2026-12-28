import { Link } from '@inertiajs/react';
import { Fragment } from 'react';
import {
  Breadcrumb,
  BreadcrumbEllipsis,
  BreadcrumbItem,
  BreadcrumbLink,
  BreadcrumbList,
  BreadcrumbPage,
  BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
import { Button } from '@/components/ui/button';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function Breadcrumbs({
  breadcrumbs,
  compact = false,
}: {
  breadcrumbs: BreadcrumbItemType[];
  compact?: boolean;
}) {
  const hasHiddenBreadcrumbs = compact && breadcrumbs.length > 4;
  const hiddenBreadcrumbs = hasHiddenBreadcrumbs
    ? breadcrumbs.slice(1, -2)
    : [];
  const visibleBreadcrumbs = hasHiddenBreadcrumbs
    ? [
        { item: breadcrumbs[0], index: 0 },
        ...breadcrumbs.slice(-2).map((item, index) => ({
          item,
          index: breadcrumbs.length - 2 + index,
        })),
      ]
    : breadcrumbs.map((item, index) => ({ item, index }));

  return (
    <>
      {breadcrumbs.length > 0 && (
        <Breadcrumb>
          <BreadcrumbList
            className={cn(
              compact &&
                'min-w-0 flex-nowrap text-sm font-semibold text-primary',
            )}
          >
            {visibleBreadcrumbs.map(({ item, index }, visibleIndex) => {
              const isLast = index === breadcrumbs.length - 1;

              return (
                <Fragment key={index}>
                  {visibleIndex > 0 && <BreadcrumbSeparator />}
                  <BreadcrumbItem className={cn(compact && 'min-w-0')}>
                    {isLast ? (
                      <BreadcrumbPage
                        className={cn(
                          compact && 'text-sm font-semibold text-secondary',
                        )}
                        title={compact ? item.title : undefined}
                      >
                        {item.title}
                      </BreadcrumbPage>
                    ) : item.href ? (
                      <BreadcrumbLink asChild>
                        <Link
                          href={item.href}
                          className={cn(
                            compact &&
                              'max-w-24 truncate text-sm font-semibold text-primary hover:text-primary/80 md:max-w-40',
                          )}
                          title={compact ? item.title : undefined}
                        >
                          {item.title}
                        </Link>
                      </BreadcrumbLink>
                    ) : (
                      <span
                        className={cn(
                          compact &&
                            'max-w-24 truncate text-sm font-semibold text-primary md:max-w-40',
                        )}
                        title={compact ? item.title : undefined}
                      >
                        {item.title}
                      </span>
                    )}
                  </BreadcrumbItem>

                  {hasHiddenBreadcrumbs && visibleIndex === 0 && (
                    <>
                      <BreadcrumbSeparator />
                      <BreadcrumbItem>
                        <DropdownMenu>
                          <DropdownMenuTrigger asChild>
                            <Button
                              type="button"
                              variant="ghost"
                              size="icon"
                              className="size-5 p-0"
                              aria-label="Mostrar níveis intermédios do breadcrumb"
                            >
                              <BreadcrumbEllipsis />
                            </Button>
                          </DropdownMenuTrigger>
                          <DropdownMenuContent align="start" className="w-auto">
                            {hiddenBreadcrumbs.map((hiddenItem, hiddenIndex) =>
                              hiddenItem.href ? (
                                <DropdownMenuItem
                                  key={`${hiddenItem.title}-${hiddenIndex}`}
                                  asChild
                                >
                                  <Link
                                    href={hiddenItem.href}
                                    className="block max-w-64 truncate"
                                    title={hiddenItem.title}
                                  >
                                    {hiddenItem.title}
                                  </Link>
                                </DropdownMenuItem>
                              ) : (
                                <DropdownMenuItem
                                  key={`${hiddenItem.title}-${hiddenIndex}`}
                                  disabled
                                  title={hiddenItem.title}
                                >
                                  {hiddenItem.title}
                                </DropdownMenuItem>
                              ),
                            )}
                          </DropdownMenuContent>
                        </DropdownMenu>
                      </BreadcrumbItem>
                    </>
                  )}
                </Fragment>
              );
            })}
          </BreadcrumbList>
        </Breadcrumb>
      )}
    </>
  );
}
