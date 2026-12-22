import { usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { PapStatusBadge } from '@/pages/tenant/pap/components/pap-status-badge';
import { getTemaStatus } from '../tema/components/tema-status';

export function GrupoPapCabecalho({ grupoPap, can, onDefinirTema }) {
  const { papStatuses } = usePage().props;
  /** Estado actual do tema para apresentação no cabeçalho do grupo. */
  const estadoTema = getTemaStatus(grupoPap.status_aprovacao, papStatuses.tema);
  /** Restringe a definição do tema a utilizadores autorizados e temas em rascunho. */
  const podeDefinirTema =
    can?.definirTema &&
    grupoPap.status_aprovacao === papStatuses.tema.rascunho.value;

  return (
    <header className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
      <div className="space-y-1">
        <div className="flex flex-wrap items-center gap-2">
          <h1 className="text-lg font-semibold tracking-tight">
            {grupoPap?.tema_grupo || 'Tema por definir'}
          </h1>
          <PapStatusBadge config={estadoTema} />
        </div>

        <p className="text-sm text-muted-foreground">
          Estudo de caso: {grupoPap?.estudo_caso || 'Não definido'}
        </p>
        <p className="text-sm text-muted-foreground">
          Tutor: {grupoPap?.professor?.nome || 'Não atribuído'}
        </p>
      </div>

      {podeDefinirTema && (
        <Button
          variant="outline"
          onClick={onDefinirTema}
          className="shrink-0 hover:cursor-pointer"
        >
          Definir tema
        </Button>
      )}
    </header>
  );
}
