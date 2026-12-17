import { Link } from '@inertiajs/react';
import { ArrowRightIcon } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { getTemaStatus } from '@/pages/tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/components/tema-status';
import { getStatusTrabalho } from '@/pages/tenant/pap/config/status-trabalho';
import { urlGrupoPap } from '@/utils/pap-group-routes';

function badgeVariant(status) {
  const normalizado = status?.toLocaleLowerCase('pt-PT') ?? '';

  if (normalizado.includes('aprovado')) {
    return 'success';
  }

  if (normalizado.includes('reprovado')) {
    return 'destructive';
  }

  if (normalizado.includes('correção')) {
    return 'outline';
  }

  return 'outline';
}

export function PapItemCard({
  item,
  isTemas,
  statusOptions,
  showInstitution,
  showCourse,
}) {
  const statusVisual = isTemas
    ? getTemaStatus(item.status_value, statusOptions)
    : getStatusTrabalho(item.status_value, statusOptions);
  const temaOuVersao = isTemas
    ? item.tema || 'Tema não definido'
    : item.versao
      ? `Versão ${item.numero_versao ? `${item.numero_versao} · ` : ''}${item.versao}`
      : 'A aguardar primeira entrega';
  const contextoTurma =
    [item.classe, item.turno, item.turma].filter(Boolean).join(' · ') ||
    'Turma não indicada';
  const href = urlGrupoPap(
    isTemas ? 'tema' : 'trabalho',
    item.routeContext,
    item.routeParams,
  );

  return (
    <Card className="gap-0 rounded-none border-0 border-b border-border bg-transparent py-0 shadow-none ring-0 last:border-b-0 hover:bg-muted/40">
      <CardContent className="grid min-w-0 grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-2 px-4! py-3 sm:grid-cols-[minmax(0,1.15fr)_minmax(0,1.6fr)_minmax(0,1fr)_auto] sm:gap-x-4 sm:px-5!">
        <div className="col-start-1 row-start-1 min-w-0">
          <p className="truncate text-sm font-semibold" title={item.nome_grupo}>
            {item.nome_grupo}
          </p>
          {showInstitution && (
            <p
              className="truncate text-xs text-muted-foreground"
              title={item.instituicao}
            >
              {item.instituicao || 'Instituição não indicada'}
            </p>
          )}
        </div>

        <div className="col-span-2 row-start-2 min-w-0 sm:col-span-1 sm:col-start-2 sm:row-start-1">
          <p className="truncate text-sm" title={temaOuVersao}>
            {temaOuVersao}
          </p>
          <p
            className="truncate text-xs text-muted-foreground"
            title={contextoTurma}
          >
            {[showCourse ? item.curso : null, contextoTurma]
              .filter(Boolean)
              .join(' · ')}
          </p>
        </div>

        <div className="col-start-1 row-start-3 min-w-0 text-left sm:col-start-3 sm:row-start-1">
          <Badge
            variant={badgeVariant(item.status)}
            className="max-w-full justify-start truncate text-left"
            title={statusVisual.label}
          >
            {statusVisual.label}
          </Badge>
        </div>

        <Button
          asChild
          variant="ghost"
          size="sm"
          className="col-start-2 row-start-1 ml-auto inline-flex shrink-0 items-center gap-1 font-medium text-foreground hover:bg-muted/50 sm:col-start-4 sm:row-start-1 sm:ml-0"
        >
          <Link href={href} aria-label={`Abrir ${item.nome_grupo}`}>
            Abrir
            <ArrowRightIcon data-icon="inline-end" />
          </Link>
        </Button>
      </CardContent>
    </Card>
  );
}
