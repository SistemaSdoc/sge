import { Link, usePage } from '@inertiajs/react';
import { AlertCircle, ArrowRight } from 'lucide-react';
import { show as trabalhoUrl } from '@/actions/App/Http/Controllers/Tenant/Pap/Trabalho/TrabalhoPapController';
import {
  Alert,
  AlertAction,
  AlertDescription,
  AlertTitle,
} from '@/components/ui/alert';
import { Button } from '@/components/ui/button';

function obterUltimoFeedback(trabalho) {
  return (trabalho?.versoes ?? [])
    .flatMap((versao) => versao.feedbacks ?? [])
    .at(-1);
}

export function AlertaTrabalhoPap({ trabalho, params }) {
  const { trabalho: estadosTrabalho } = usePage().props.papStatuses;
  const versoes = trabalho?.versoes ?? [];
  const naoSubmetido =
    !trabalho ||
    (trabalho.status === estadosTrabalho.pendente_entrega.value &&
      versoes.length === 0);

  if (naoSubmetido) {
    return (
      <Alert variant="warning">
        <AlertCircle className="size-4" />
        <AlertTitle>
          {trabalho
            ? 'Trabalho escrito não submetido'
            : 'Trabalho escrito ainda não disponível'}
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
            <Link href={trabalhoUrl.url(params)}>
              Ver trabalho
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
  const feedback = obterUltimoFeedback(trabalho);

  return (
    <Alert variant={reprovado ? 'destructive' : 'warning'}>
      <AlertCircle className="size-4" />
      <AlertTitle>
        {reprovado
          ? 'Trabalho reprovado'
          : trabalho.status === estadosTrabalho.correcao_tutor.value
            ? 'Correção solicitada pelo tutor'
            : 'Correção solicitada pela coordenação'}
      </AlertTitle>
      <AlertDescription>
        {feedback?.comentario ??
          'Consulte a secção do trabalho para mais detalhes.'}
      </AlertDescription>
      <AlertAction>
        <Button
          variant="outline"
          size="xs"
          className="group justify-center gap-1.5 underline underline-offset-4"
          asChild
        >
          <Link href={trabalhoUrl.url(params)}>
            Ver trabalho
            <ArrowRight
              aria-hidden="true"
              strokeWidth={1.75}
              className="size-3.5 shrink-0 transform-gpu text-foreground transition-transform duration-200 ease-in-out group-hover:-rotate-45 group-hover:text-secondary"
            />
          </Link>
        </Button>
      </AlertAction>
    </Alert>
  );
}
