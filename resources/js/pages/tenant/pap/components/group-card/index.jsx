import { Link } from '@inertiajs/react';
import { ArrowRightIcon } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
  Tooltip,
  TooltipContent,
  TooltipTrigger,
} from '@/components/ui/tooltip';
import { ElementosAvatares } from './avatares';
import { useGrupoPapCard } from './hooks/use-grupo-pap-card';

export function GrupoPapCard({ grupo, isSmallScreen }) {
  const {
    estado,
    nomeGrupo,
    projeto,
    temProjeto,
    nomeTurma,
    hrefGrupo,
    avatares,
    abrirGrupo,
  } = useGrupoPapCard(grupo);

  return (
    <Card
      className="gap-0 rounded-none border-0 border-b border-border bg-transparent py-0 shadow-none ring-0 last:border-b-0 hover:cursor-pointer hover:bg-muted/40"
      onClick={abrirGrupo}
    >
      <CardContent className="grid min-w-0 grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-2 px-4! py-4 sm:grid-cols-[max-content_minmax(0,1fr)_88px_auto] sm:gap-x-5 sm:px-5!">
        <div className="col-start-1 row-start-1 flex min-w-0 items-center gap-2">
          {isSmallScreen ? (
            <span
              aria-label={estado.label}
              className={`size-1.75 shrink-0 rounded-full ${estado.className}`}
            />
          ) : (
            <Tooltip>
              <TooltipTrigger asChild>
                <span
                  tabIndex={0}
                  aria-label={estado.label}
                  className={`size-1.75 shrink-0 rounded-full ${estado.className}`}
                />
              </TooltipTrigger>
              <TooltipContent>{estado.label}</TooltipContent>
            </Tooltip>
          )}

          <div className="flex min-w-0 items-center gap-1">
            <span
              aria-label={nomeGrupo}
              className="text-sm font-semibold whitespace-nowrap"
            >
              {nomeGrupo}
            </span>
            <span aria-hidden="true" className="text-muted-foreground">
              ·
            </span>
            <Badge
              variant="outline"
              aria-label={nomeTurma}
              className="h-auto border-0 bg-transparent px-0 py-0 text-[10px] text-muted-foreground"
            >
              {nomeTurma}
            </Badge>
          </div>
        </div>

        <div className="col-span-2 row-start-2 min-w-0 sm:col-span-1 sm:col-start-2 sm:row-start-1">
          {isSmallScreen ? (
            <p
              aria-label={projeto}
              className={`truncate text-sm ${temProjeto ? 'text-foreground' : 'text-muted-foreground italic'}`}
            >
              {projeto}
            </p>
          ) : (
            <Tooltip>
              <TooltipTrigger asChild>
                <p
                  aria-label={projeto}
                  className={`truncate text-sm ${temProjeto ? 'text-foreground' : 'text-muted-foreground italic'}`}
                >
                  {projeto}
                </p>
              </TooltipTrigger>
              <TooltipContent side="top" align="start">
                {projeto}
              </TooltipContent>
            </Tooltip>
          )}
        </div>

        <div className="col-start-2 row-start-3 flex w-22 items-center justify-end sm:col-start-3 sm:row-start-1">
          <ElementosAvatares {...avatares} isSmallScreen={isSmallScreen} />
        </div>

        <Button
          asChild
          variant="ghost"
          className="col-start-2 row-start-1 ml-auto inline-flex shrink-0 items-center gap-1 font-medium text-foreground hover:cursor-pointer hover:bg-muted/50 sm:col-start-4 sm:row-start-1 sm:ml-0"
        >
          <Link href={hrefGrupo} onClick={(event) => event.stopPropagation()}>
            Ver
            <ArrowRightIcon data-icon="inline-end" />
          </Link>
        </Button>
      </CardContent>
    </Card>
  );
}
