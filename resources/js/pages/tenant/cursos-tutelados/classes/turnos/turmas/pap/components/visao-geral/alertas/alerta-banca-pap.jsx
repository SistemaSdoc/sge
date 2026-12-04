import { Link } from '@inertiajs/react';
import { AlertCircle, ArrowRight } from 'lucide-react';
import { create as adicionarJurado } from '@/actions/App/Http/Controllers/Tenant/Pap/BancaJuriPapController';
import { index as bancaUrl } from '@/actions/App/Http/Controllers/Tenant/Pap/BancaJuriPapController';
import {
  Alert,
  AlertAction,
  AlertDescription,
  AlertTitle,
} from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { useDialog } from '@/hooks/use-dialog';

const obterTotal = (paginacao) =>
  Number.isInteger(paginacao?.meta?.total) ? paginacao.meta.total : null;

export function AlertaBancaPap({ banca, can, params }) {
  const { alert } = useDialog();
  /** A política `viewInGroup` impede alunos de consultar a banca. */
  const podeVerBanca = Boolean(can?.verBanca);

  if (!podeVerBanca || obterTotal(banca) !== 0) {
    return null;
  }

  const podeAdicionar = Boolean(can?.banca?.create);
  const podeIniciarAdicao =
    podeAdicionar || Boolean(can?.banca?.createQuandoDataDefinida);

  const href = podeAdicionar
    ? adicionarJurado.url(params)
    : bancaUrl.url(params);

  const alertarDataDefesaNecessaria = () =>
    alert({
      title: 'Pré-requisitos da banca em falta',
      description:
        'A data da defesa tem de estar definida antes de adicionar membros à banca.',
      confirmLabel: 'Entendi',
    });

  const arrow = (
    <ArrowRight
      aria-hidden="true"
      strokeWidth={1.75}
      className="size-3.5 shrink-0 transform-gpu text-foreground transition-transform duration-200 ease-in-out group-hover:-rotate-45"
    />
  );

  return (
    <Alert variant="warning">
      <AlertCircle className="size-4" />

      <AlertTitle>Sem banca definida</AlertTitle>

      <AlertDescription>
        O grupo ainda não tem membros da banca. A defesa não pode ser agendada
        sem banca.
      </AlertDescription>

      <AlertAction>
        {podeIniciarAdicao && !podeAdicionar ? (
          <Button
            variant="link"
            size="xs"
            className="group underline underline-offset-4 hover:cursor-pointer"
            onClick={alertarDataDefesaNecessaria}
          >
            Definir banca de defesa
            {arrow}
          </Button>
        ) : (
          <Button
            variant="link"
            size="xs"
            className="group underline underline-offset-4"
            asChild
          >
            <Link href={href} className="flex items-center justify-center">
              {podeAdicionar ? 'Adicionar' : 'Ver banca'}
              {arrow}
            </Link>
          </Button>
        )}
      </AlertAction>
    </Alert>
  );
}
