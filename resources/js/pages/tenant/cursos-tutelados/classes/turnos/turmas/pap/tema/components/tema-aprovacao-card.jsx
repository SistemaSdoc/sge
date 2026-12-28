import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { PapStatusBadge } from '@/pages/tenant/pap/components/pap-status-badge';
import { AprovacaoAcoes } from './aprovacao-acoes';

export function TemaAprovacaoCard({
  grupoPap,
  config,
  params,
  can,
  statusAtual,
}) {
  return (
    <div className="w-full space-y-6">
      <Card className="gap-0">
        <CardHeader className="border-b">
          <div className="flex items-center justify-between">
            <CardTitle>Aprovação do Tema</CardTitle>

            <PapStatusBadge config={config} />
          </div>
        </CardHeader>

        <CardContent className="space-y-6 pt-6">
          <div className="grid grid-cols-1 gap-6">
            <div>
              <p className="text-xs font-bold text-muted-foreground uppercase">
                Tema
              </p>

              <p className="mt-1 text-sm font-medium">
                {grupoPap.tema_grupo ?? '—'}
              </p>
            </div>

            <div>
              <p className="text-xs font-bold text-muted-foreground uppercase">
                Problema
              </p>

              <p className="mt-1 text-sm font-medium">
                {grupoPap.problema ?? '—'}
              </p>
            </div>

            <div>
              <p className="text-xs font-bold text-muted-foreground uppercase">
                Objectivo Geral
              </p>

              <p className="mt-1 text-sm font-medium">
                {grupoPap.objectivo_geral ?? '—'}
              </p>
            </div>

            <div>
              <p className="text-xs font-bold text-muted-foreground uppercase">
                Objectivos Específicos
              </p>

              <p className="mt-1 text-sm font-medium">
                {grupoPap.objectivos_especificos ?? '—'}
              </p>
            </div>
          </div>

          <AprovacaoAcoes statusAtual={statusAtual} params={params} can={can} />
        </CardContent>
      </Card>
    </div>
  );
}
