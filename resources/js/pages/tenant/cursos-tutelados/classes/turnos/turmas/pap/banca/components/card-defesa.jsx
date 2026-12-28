import { CalendarDays, Clock3, MapPin } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
  Card,
  CardAction,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import {
  Item,
  ItemContent,
  ItemDescription,
  ItemMedia,
  ItemTitle,
} from '@/components/ui/item';
import { useDataDefesa } from '../hooks/use-data-defesa';

export function CardDefesa({
  grupoPap,
  params,
  can,
  routeContext = 'instituicao',
}) {
  const canDefinirData = Boolean(can?.definirData);
  const canIniciarAgendamento =
    canDefinirData || Boolean(can?.definirDataQuandoTemaAprovado);
  const dataDefesa = useDataDefesa(
    grupoPap,
    params,
    canDefinirData,
    routeContext,
  );
  const instanteDefesa = grupoPap?.data_defesa
    ? new Date(grupoPap.data_defesa)
    : null;
  const dataDefesaValida =
    instanteDefesa && !Number.isNaN(instanteDefesa.getTime());

  const detalhes = [
    {
      label: 'Data',
      value: dataDefesaValida
        ? instanteDefesa.toLocaleDateString('pt-PT', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
          })
        : 'Por definir',
      icon: CalendarDays,
    },
    {
      label: 'Hora',
      value: dataDefesaValida
        ? instanteDefesa.toLocaleTimeString('pt-PT', {
            hour: '2-digit',
            minute: '2-digit',
          })
        : 'Por definir',
      icon: Clock3,
    },
    {
      label: 'Local / Sala',
      value: grupoPap?.local_defesa || 'Por definir',
      icon: MapPin,
    },
  ];

  return (
    <Card className="gap-0">
      <CardHeader className="flex-row items-center justify-between border-b">
        <div className="min-w-0">
          <CardTitle>Informações da defesa</CardTitle>
          <CardDescription>Data, hora e local da apresentação.</CardDescription>
        </div>

        {canIniciarAgendamento && (
          <CardAction>
            <Button
              size="sm"
              variant={dataDefesaValida ? 'outline' : 'default'}
              onClick={dataDefesa.openDialog}
              className="hover:cursor-pointer"
            >
              {dataDefesaValida ? 'Editar' : 'Agendar defesa'}
            </Button>
          </CardAction>
        )}
      </CardHeader>

      <CardContent className="grid gap-2 pt-4">
        {detalhes.map(({ label, value, icon: Icon }) => (
          <Item
            key={label}
            variant="outline"
            size="xs"
            className="min-w-0 flex-nowrap hover:bg-muted"
          >
            <ItemMedia variant="icon" className="text-muted-foreground">
              <Icon aria-hidden="true" className="text-secondary" />
            </ItemMedia>

            <ItemContent className="min-w-0">
              <ItemTitle>{label}</ItemTitle>
              <ItemDescription className="wrap-anywhere">
                {value}
              </ItemDescription>
            </ItemContent>
          </Item>
        ))}
      </CardContent>
    </Card>
  );
}
