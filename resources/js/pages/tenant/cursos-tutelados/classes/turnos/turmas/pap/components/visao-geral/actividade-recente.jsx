import { Link, usePage } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import historicoUrl from '@/actions/App/Http/Controllers/Tenant/Pap/GrupoPapHistoricoController';
import { Button } from '@/components/ui/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import { ActividadeItem } from './actividade-item';
import { prepararActividades } from './preparar-actividades';

export function ActividadeRecente({
  historico = [],
  trabalho,
  grupoPapId,
  className = '',
}) {
  const { papStatuses } = usePage().props;

  const actividades = prepararActividades(historico, trabalho, papStatuses);

  return (
    <Card className={`gap-0 ${className} pb-0`}>
      <CardHeader className="grid-cols-1 gap-3 border-b sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center">
        <div className="min-w-0 space-y-1">
          <CardTitle>Actividade recente</CardTitle>
          <CardDescription>
            Acompanhe as decisões e actualizações mais recentes do grupo PAP.
          </CardDescription>
        </div>

        <div className="min-w-0 sm:justify-self-end">
          <Button
            size="sm"
            variant={'outline'}
            className="group w-full justify-between sm:w-auto"
            asChild
          >
            <Link href={historicoUrl.url(grupoPapId)}>
              Ver o histórico completo
              <ArrowRight
                aria-hidden="true"
                strokeWidth={1.75}
                className="ml-auto size-4 shrink-0 transform-gpu text-foreground transition-transform duration-200 ease-in-out group-hover:-rotate-45 group-hover:text-secondary"
              />
            </Link>
          </Button>
        </div>
      </CardHeader>

      <CardContent className="divide-y p-0">
        {actividades.length === 0 ? (
          <p className="p-6 text-sm text-muted-foreground">
            Ainda não existem actividades registadas.
          </p>
        ) : (
          actividades.map((actividade) => (
            <ActividadeItem key={actividade.id} actividade={actividade} />
          ))
        )}
      </CardContent>
    </Card>
  );
}
