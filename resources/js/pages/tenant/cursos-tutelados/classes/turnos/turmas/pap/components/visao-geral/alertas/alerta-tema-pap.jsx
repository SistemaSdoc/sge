import { Link, usePage } from '@inertiajs/react';
import { AlertCircle, ArrowRight } from 'lucide-react';
import { edit as editarTema } from '@/actions/App/Http/Controllers/Tenant/Pap/TemaPapController';
import { edit as editarTemaColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/TemaPapController';
import {
  Alert,
  AlertAction,
  AlertDescription,
  AlertTitle,
} from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { urlGrupoPap } from '@/utils/pap-group-routes';

export function AlertaTemaPap({
  grupoPap,
  can,
  params,
  routeContext = 'instituicao',
}) {
  const { tema } = usePage().props.papStatuses;

  /** Estados em que o tema pode ser corrigido ou reenviado. */
  const estadosCorrigiveis = [
    tema.reprovado.value,
    tema.melhoria_solicitada.value,
    tema.melhoria_solicitada_tutor.value,
    tema.melhoria_solicitada_coordenacao.value,
  ];

  /** Estado atual do tema normalizado para comparação. */
  const estado = (grupoPap?.status_aprovacao ?? '').toLowerCase();

  const isReprovado = estado === tema.reprovado.value;
  const aguardandoAnalisePeloTutor =
    estado === tema.submetido.value && Boolean(can?.aprovarComoTutor);
  const aguardandoAnalisePelaCoordenacao =
    estado === tema.pendente.value && Boolean(can?.aprovar);

  if (aguardandoAnalisePeloTutor) {
    return (
      <Alert variant="warning">
        <AlertCircle className="size-4" />
        <AlertTitle>Nova versão submetida</AlertTitle>

        <AlertDescription>
          O grupo submeteu uma nova versão do tema para análise do tutor.
        </AlertDescription>

        <AlertAction>
          <Button
            variant="link"
            size="xs"
            className="group justify-center gap-1.5 underline underline-offset-4"
            asChild
          >
            <Link href={urlGrupoPap('tema', routeContext, params)}>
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

  if (aguardandoAnalisePelaCoordenacao) {
    return (
      <Alert variant="warning">
        <AlertCircle className="size-4" />
        <AlertTitle>Tema submetido à coordenação</AlertTitle>

        <AlertDescription>
          O professor tutor encaminhou o tema para análise da coordenação.
        </AlertDescription>

        <AlertAction>
          <Button
            variant="link"
            size="xs"
            className="group justify-center gap-1.5 underline underline-offset-4"
            asChild
          >
            <Link href={urlGrupoPap('tema', routeContext, params)}>
              Ver tema submetido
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

  /** Só permite a acção de correção a quem tem permissão e em estados corrigíveis. */
  const podeCorrigirTema = Boolean(
    can?.corrigirTema && estadosCorrigiveis.includes(estado),
  );

  if (!podeCorrigirTema) {
    return null;
  }

  return (
    <Alert variant={isReprovado ? 'destructive' : 'warning'}>
      <AlertCircle className="size-4" />

      <AlertTitle>
        {isReprovado ? 'Tema reprovado' : 'Correções solicitadas'}
      </AlertTitle>

      <AlertDescription>
        {isReprovado ? (
          <span className="text-sm">
            {grupoPap.comentario_aprovacao ?? 'Sem comentário adicional.'}
          </span>
        ) : estado === tema.melhoria_solicitada_tutor.value ? (
          'O professor tutor solicitou algumas correções ao tema.'
        ) : (
          'Foram solicitadas algumas correções ao tema.'
        )}
      </AlertDescription>

      <AlertAction>
        <Button
          variant="link"
          size="xs"
          className="group justify-center gap-1.5 underline underline-offset-4"
          asChild
        >
          <Link
            href={
              isReprovado
                ? routeContext === 'colegio'
                  ? editarTemaColegio.url({
                      colegio: params.colegio,
                      grupoPap: grupoPap.id,
                    })
                  : editarTema.url({ grupoPap: grupoPap.id })
                : urlGrupoPap('tema', routeContext, params)
            }
          >
            {isReprovado ? 'Definir novo tema' : 'Ver correções'}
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
