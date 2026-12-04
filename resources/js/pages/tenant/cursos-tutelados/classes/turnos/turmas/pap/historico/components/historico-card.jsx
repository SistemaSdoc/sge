import { Landmark } from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import { HistoricoItem } from './historico-item';

const ROTULOS_CAMPOS = {
  tema_grupo: 'Tema',
  estudo_caso: 'Estudo de caso',
  problema: 'Problema',
  objectivo_geral: 'Objectivo geral',
  objectivos_especificos: 'Objectivos específicos',
};

const ROTULOS_ESTADOS_REVISAO = {
  aguarda_correcao: 'Aguarda correção dos alunos',
  aguarda_validacao: 'Aguarda validação do tutor',
  concluida: 'Concluída',
  substituida: 'Substituída',
};

export function HistoricoCard({ historico = [], correcoesTemaHistorico = [] }) {
  return (
    <Card className="gap-0">
      <CardHeader className="border-b">
        <CardTitle>Histórico</CardTitle>

        <CardDescription>
          Registo de decisões, alterações e correções por secção.
        </CardDescription>
      </CardHeader>

      <CardContent className="p-0!">
        {historico.length === 0 && correcoesTemaHistorico.length === 0 ? (
          <EmptyState
            variant="table"
            icon={Landmark}
            title="Nenhum registo encontrado"
            description="Decida sobre a aprovação, reprovação ou solicite melhorias."
          />
        ) : (
          <>
            {historico.length > 0 && (
              <div className="divide-y">
                {historico.map((item) => (
                  <HistoricoItem key={item.id} item={item} />
                ))}
              </div>
            )}

            {correcoesTemaHistorico.length > 0 && (
              <section className="space-y-4 border-t px-6 py-5">
                <h2 className="text-sm font-semibold">Correções por ronda</h2>

                {correcoesTemaHistorico.map((revisao) => (
                  <div key={revisao.id} className="space-y-3">
                    <div className="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                      <h3 className="text-sm font-medium">
                        Ronda {revisao.numero}
                      </h3>
                      <span className="text-xs text-muted-foreground">
                        {ROTULOS_ESTADOS_REVISAO[revisao.estado] ??
                          revisao.estado}
                      </span>
                    </div>

                    <dl className="divide-y border-y">
                      {revisao.correcoes.map((correcao) => (
                        <div
                          key={`${revisao.id}-${correcao.campo}`}
                          className="space-y-1 py-3"
                        >
                          <dt className="text-xs font-medium text-muted-foreground">
                            {ROTULOS_CAMPOS[correcao.campo] ?? correcao.campo}
                          </dt>
                          <dd className="text-sm leading-6 whitespace-pre-line">
                            {correcao.comentario}
                          </dd>
                        </div>
                      ))}
                    </dl>
                  </div>
                ))}
              </section>
            )}
          </>
        )}
      </CardContent>
    </Card>
  );
}
