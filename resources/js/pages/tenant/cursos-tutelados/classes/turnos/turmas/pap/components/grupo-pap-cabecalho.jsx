import { usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/button';

export function GrupoPapCabecalho({ grupoPap, can, onDefinirTema }) {
  const { papStatuses } = usePage().props;

  return (
    <header className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
      <div className="space-y-1">
        <h1 className="text-lg font-semibold tracking-tight">
          {grupoPap?.tema_grupo || 'Tema por definir'}
        </h1>

        <p className="text-sm text-muted-foreground">
          Estudo de caso: {grupoPap?.estudo_caso || 'Não definido'}
        </p>
      </div>

      {can?.definirTema && (
        <Button
          variant="outline"
          size="xs"
          onClick={onDefinirTema}
          className="shrink-0 hover:cursor-pointer"
        >
          {grupoPap.status_aprovacao === papStatuses.tema.rascunho.value
            ? 'Definir tema'
            : 'Corrigir tema'}
        </Button>
      )}
    </header>
  );
}
