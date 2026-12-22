import { Link, usePage } from '@inertiajs/react';
import { AlertCircle, ArrowRight } from 'lucide-react';
import {
  Alert,
  AlertAction,
  AlertDescription,
  AlertTitle,
} from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { urlGrupoPap } from '@/utils/pap-group-routes';

export function AlertaTrabalhoPap({
  grupoPap,
  trabalho,
  params,
  can = {},
  routeContext = 'instituicao',
}) {
  const { trabalho: estadosTrabalho } = usePage().props.papStatuses;

  const versoes = trabalho?.versoes ?? [];

  const naoSubmetido =
    !trabalho ||
    (trabalho.status === estadosTrabalho.pendente_entrega.value &&
      versoes.length === 0);

  if (naoSubmetido && can?.submeter) {
    return (
      <Alert variant="warning">
        <AlertCircle className="size-4" />
        <AlertTitle>
          {trabalho
            ? 'Trabalho teórico não submetido'
            : 'Trabalho teórico ainda não disponível'}
        </AlertTitle>

        <AlertDescription>
          {trabalho
            ? 'Nenhum ficheiro foi entregue ainda para esta fase.'
            : 'O trabalho ainda não está disponível para este grupo.'}
        </AlertDescription>

        <AlertAction>
          <Button
            variant="link"
            size="xs"
            className="group justify-center gap-1.5 underline underline-offset-4"
            asChild
          >
            <Link href={urlGrupoPap('trabalho', routeContext, params)}>
              Submeter trabalho
              <ArrowRight
                aria-hidden="true"
                strokeWidth={1.75}
                className="size-3.5 shrink-0 transform-gpu text-foreground underline-offset-4 transition-transform duration-200 ease-in-out group-hover:-rotate-45"
              />
            </Link>
          </Button>
        </AlertAction>
      </Alert>
    );
  }

  const aguardandoAnalisePeloTutor =
    trabalho.status === estadosTrabalho.em_analise_tutor.value &&
    Boolean(can?.aprovarTrabalhoComoTutor);

  const aguardandoAnalisePelaCoordenacao =
    trabalho.status === estadosTrabalho.em_analise_coordenacao.value &&
    Boolean(can?.aprovarComoCoordenacao);

  if (aguardandoAnalisePeloTutor || aguardandoAnalisePelaCoordenacao) {
    return (
      <Alert variant="warning">
        <AlertCircle className="size-4" />
        <AlertTitle>Nova versão submetida</AlertTitle>

        <AlertDescription>
          {aguardandoAnalisePeloTutor
            ? 'O grupo submeteu uma nova versão do trabalho para análise do tutor.'
            : 'O grupo submeteu uma nova versão do trabalho para análise da coordenação.'}
        </AlertDescription>

        <AlertAction>
          <Button
            variant="link"
            size="xs"
            className="group justify-center gap-1.5 underline underline-offset-4"
            asChild
          >
            <Link href={urlGrupoPap('trabalho', routeContext, params)}>
              Ver versão submetida
              <ArrowRight
                aria-hidden="true"
                strokeWidth={1.75}
                className="size-3.5 shrink-0 transform-gpu text-foreground underline-offset-4 transition-transform duration-200 ease-in-out group-hover:-rotate-45"
              />
            </Link>
          </Button>
        </AlertAction>
      </Alert>
    );
  }

  if (
    ![
      estadosTrabalho.correcao_tutor.value,
      estadosTrabalho.correcao_coordenacao.value,
      estadosTrabalho.reprovado.value,
    ].includes(trabalho.status)
  ) {
    return null;
  }

  const reprovado = trabalho.status === estadosTrabalho.reprovado.value;

  const correcaoPeloTutor =
    trabalho.status === estadosTrabalho.correcao_tutor.value;

  const utilizadorEhTutor = Boolean(grupoPap?.professor?.is_current_user);

  if (correcaoPeloTutor && utilizadorEhTutor && !can?.coordenacaoTutora) {
    return null;
  }

  return (
    <Alert variant={reprovado ? 'destructive' : 'warning'}>
      <AlertCircle className="size-4" />

      <AlertTitle>
        {reprovado ? 'Trabalho reprovado' : 'Correções solicitadas'}
      </AlertTitle>

      <AlertDescription>
        {reprovado
          ? 'O trabalho foi reprovado. Consulte a página do trabalho para mais detalhes.'
          : correcaoPeloTutor
            ? 'O tutor solicitou correções ao trabalho.'
            : 'A coordenação solicitou correções ao trabalho.'}
      </AlertDescription>

      <AlertAction>
        <Button
          variant="link"
          size="xs"
          className="group justify-center gap-1.5 underline underline-offset-4"
          asChild
        >
          <Link href={urlGrupoPap('trabalho', routeContext, params)}>
            {reprovado ? 'Ver trabalho' : 'Ver correções'}
            <ArrowRight
              aria-hidden="true"
              strokeWidth={1.75}
              className="size-3.5 shrink-0 transform-gpu text-foreground underline-offset-4 transition-transform duration-200 ease-in-out group-hover:-rotate-45"
            />
          </Link>
        </Button>
      </AlertAction>
    </Alert>
  );
}
