import { useDialog } from '@/hooks/use-dialog';
import { DefinirDataDefesaForm } from '../components/definir-data-defesa-form';

export function useDataDefesa(
  grupoPap,
  params,
  canDefinirData = false,
  routeContext = 'instituicao',
) {
  const { alert, openForm } = useDialog();

  const openDialog = () => {
    if (!canDefinirData) {
      alert({
        title: 'Aprovação do tema necessária',
        description:
          'A data da defesa só pode ser definida depois de o tema ser aprovado pela coordenação.',
        confirmLabel: 'Entendi',
      });

      return;
    }

    openForm({
      title: 'Definir data da defesa',
      size: 'md',
      content: (
        <DefinirDataDefesaForm
          grupoPap={grupoPap}
          params={params}
          routeContext={routeContext}
        />
      ),
    });
  };

  return { openDialog };
}
