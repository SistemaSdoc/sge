import { Link, router, usePage } from '@inertiajs/react';
import { AlertCircle, ArrowRight, Info } from 'lucide-react';
import { edit as editarTema } from '@/actions/App/Http/Controllers/Tenant/Pap/TemaPapController';
import { index as temaUrl } from '@/actions/App/Http/Controllers/Tenant/Pap/TemaPapController';
import {
  Alert,
  AlertAction,
  AlertDescription,
  AlertTitle,
} from '@/components/ui/alert';
import { Button } from '@/components/ui/button';

function obterUltimaSubmissao(historico, statusSubmetido) {
  return historico
    .filter((item) => item.estado_novo === statusSubmetido)
    .sort(
      (a, b) =>
        new Date(a.created_at).getTime() - new Date(b.created_at).getTime(),
    )
    .at(-1);
}

function formatarDataCurta(data) {
  const instante = new Date(data);

  if (Number.isNaN(instante.getTime())) {
    return null;
  }

  return instante.toLocaleDateString('pt-PT', {
    day: '2-digit',
    month: '2-digit',
  });
}

export function AlertaTemaPap({ grupoPap, historico, can, params }) {
  const { tema } = usePage().props.papStatuses;
  const estadosCorrigiveis = [
    tema.reprovado.value,
    tema.melhoria_solicitada.value,
    tema.melhoria_solicitada_tutor.value,
    tema.melhoria_solicitada_coordenacao.value,
  ];
  const estado = (grupoPap?.status_aprovacao ?? '').toLowerCase();

  if (estado === tema.submetido.value) {
    const submetidos = historico.filter(
      (item) => item.estado_novo === tema.submetido.value,
    );
    const ultimaSubmissao = obterUltimaSubmissao(
      historico,
      tema.submetido.value,
    );

    return (
      <Alert variant="info">
        <Info className="size-4" />
        <AlertTitle>Tema aguarda aprovação do tutor</AlertTitle>
        <AlertDescription>
          {submetidos.length > 0
            ? `Versão ${submetidos.length} submetida${ultimaSubmissao?.created_at ? ` a ${formatarDataCurta(ultimaSubmissao.created_at)}` : ''}. O tutor ainda não se pronunciou.`
            : 'O tema submetido aguarda apreciação do tutor.'}
        </AlertDescription>
        <AlertAction>
          <Button
            variant="link"
            size="xs"
            className="group justify-center gap-1.5 underline underline-offset-4"
            asChild
          >
            <Link href={temaUrl.url(params)}>
              Ver tema
              <ArrowRight
                aria-hidden="true"
                strokeWidth={1.75}
                className="size-3.5 shrink-0 transform-gpu text-foreground transition-transform duration-200 ease-in-out group-hover:-rotate-45"
              />
            </Link>
          </Button>
        </AlertAction>
      </Alert>
    );
  }

  const isReprovado = estado === tema.reprovado.value;

  if (!can?.corrigirTema || !estadosCorrigiveis.includes(estado)) {
    return null;
  }

  return (
    <Alert variant={isReprovado ? 'destructive' : 'warning'}>
      <AlertCircle className="size-4" />
      <AlertTitle>
        {isReprovado ? 'Tema reprovado' : 'Melhoria solicitada'}
      </AlertTitle>
      <AlertDescription className="mt-2">
        <span className="text-sm">
          {grupoPap.comentario_aprovacao ?? 'Sem comentário adicional.'}
        </span>
      </AlertDescription>
      <AlertAction>
        <Button
          size="xs"
          variant="outline"
          className="group justify-center gap-1.5 underline underline-offset-4"
          onClick={() =>
            router.visit(editarTema.url({ grupoPap: grupoPap.id }))
          }
        >
          {isReprovado ? 'Enviar Novo Tema' : 'Corrigir Tema'}
          <ArrowRight
            aria-hidden="true"
            strokeWidth={1.75}
            className="size-3.5 shrink-0 transform-gpu text-foreground transition-transform duration-200 ease-in-out group-hover:-rotate-45 group-hover:text-secondary"
          />
        </Button>
      </AlertAction>
    </Alert>
  );
}
