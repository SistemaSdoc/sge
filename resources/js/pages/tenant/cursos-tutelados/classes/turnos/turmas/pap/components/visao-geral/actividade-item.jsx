import { formatarDataActividade } from './preparar-actividades';

export function ActividadeItem({ actividade }) {
  return (
    <div className="grid grid-cols-[8px_minmax(0,1fr)_auto] items-start gap-2 px-4 py-3">
      <span className="mt-1.5 size-2 rounded-full bg-primary" />

      <div className="min-w-0 space-y-0.5">
        <p className="text-sm font-medium">{actividade.titulo}</p>

        <p className="line-clamp-2 text-xs text-muted-foreground">
          {actividade.descricao}
        </p>
      </div>

      <span className="text-xs whitespace-nowrap text-muted-foreground">
        {formatarDataActividade(actividade.data)}
      </span>
    </div>
  );
}
