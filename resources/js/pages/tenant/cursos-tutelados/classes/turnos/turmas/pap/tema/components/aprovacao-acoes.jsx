import { Link, usePage } from '@inertiajs/react';
import { AlertCircle, CheckCircle, XCircle } from 'lucide-react';
import { create as formAprovarCoordenacao } from '@/actions/App/Http/Controllers/Tenant/Pap/Aprovacao/Coordenacao/AprovarTemaPapController';
import { create as formReprovarCoordenacao } from '@/actions/App/Http/Controllers/Tenant/Pap/Aprovacao/Coordenacao/ReprovarTemaPapController';
import { create as formSolicitarMelhoriaCoordenacao } from '@/actions/App/Http/Controllers/Tenant/Pap/Aprovacao/Coordenacao/SolicitarMelhoriaTemaPapController';
import { create as formAprovarTutor } from '@/actions/App/Http/Controllers/Tenant/Pap/Aprovacao/Tutor/AprovarTemaPapController';
import { create as formSolicitarMelhoriaTutor } from '@/actions/App/Http/Controllers/Tenant/Pap/Aprovacao/Tutor/SolicitarMelhoriaTemaPapController';
import { Button } from '@/components/ui/button';

export function AprovacaoAcoes({
  statusAtual,
  params,
  can,
  isSidebar = false,
}) {
  const { papStatuses } = usePage().props;

  if (statusAtual === papStatuses.tema.rascunho.value) {
    return (
      <p className="text-sm text-muted-foreground">
        Os alunos ainda não submeteram o tema.
      </p>
    );
  }

  if (statusAtual === papStatuses.tema.submetido.value) {
    return (
      <div className="space-y-4">
        {!can?.aprovarComoTutor && (
          <p className="text-sm text-muted-foreground">
            Aguarda revisão do professor tutor.
          </p>
        )}

        {can?.aprovarComoTutor && (
          <div
            className={
              isSidebar
                ? 'flex flex-col gap-2'
                : 'flex flex-wrap justify-end gap-2'
            }
          >
            <Button
              asChild
              variant="outline"
              className={isSidebar ? 'w-full' : undefined}
            >
              <Link href={formSolicitarMelhoriaTutor.url(params)}>
                Solicitar Correções
              </Link>
            </Button>

            <Button asChild className={isSidebar ? 'w-full' : undefined}>
              <Link href={formAprovarTutor.url(params)}>
                Enviar para coordenação
              </Link>
            </Button>
          </div>
        )}
      </div>
    );
  }

  return (
    <div className="space-y-4">
      {(can?.aprovar || can?.reprovar || can?.solicitarMelhoria) && (
        <div
          className={
            isSidebar
              ? 'flex flex-col gap-2'
              : 'flex flex-wrap justify-end gap-2'
          }
        >
          {can?.solicitarMelhoria && (
            <Button
              asChild
              variant="outline"
              className={isSidebar ? 'w-full' : undefined}
            >
              <Link href={formSolicitarMelhoriaCoordenacao.url(params)}>
                <AlertCircle className="size-4" />
                Solicitar Melhoria
              </Link>
            </Button>
          )}

          {can?.reprovar && (
            <Button
              asChild
              variant="destructive"
              className={isSidebar ? 'w-full' : undefined}
            >
              <Link href={formReprovarCoordenacao.url(params)}>
                <XCircle className="size-4" />
                Reprovar
              </Link>
            </Button>
          )}

          {can?.aprovar && (
            <Button asChild className={isSidebar ? 'w-full' : undefined}>
              <Link href={formAprovarCoordenacao.url(params)}>
                <CheckCircle className="size-4" />
                Aprovar
              </Link>
            </Button>
          )}
        </div>
      )}
    </div>
  );
}
