import { useDataDefesa } from '../banca/hooks/use-data-defesa';
import { AccoesRapidas } from './visao-geral/acoes-rapidas';
import { ActividadeRecente } from './visao-geral/actividade-recente';
import { AlertasGrupoPap } from './visao-geral/alertas/alertas-grupo-pap';
import { CartaoResumo } from './visao-geral/cartao-resumo';
import { DocumentosCurso } from './visao-geral/documentos-curso';
import { urlGrupoPap } from '@/utils/pap-group-routes';

export function GrupoPapVisaoGeral({
  grupoPap,
  banca,
  historico = [],
  trabalho,
  cartoesResumo = [],
  can,
  params,
  routeContext = 'instituicao',
  onEdit,
  onDefinirTema,
  onDelete,
}) {
  const defesa = useDataDefesa(
    grupoPap,
    params,
    Boolean(can?.definirData),
    routeContext,
  );

  return (
    <div className="space-y-6">
      <AlertasGrupoPap
        grupoPap={grupoPap}
        banca={banca}
        trabalho={trabalho}
        can={can}
        params={params}
        routeContext={routeContext}
      />

      <div className="grid grid-cols-1 items-stretch gap-x-4 gap-y-8 xl:grid-cols-3">
        <aside className="order-1 flex flex-col gap-8 xl:order-3 xl:col-start-3 xl:row-span-2 xl:row-start-1">
          <AccoesRapidas
            grupoPap={grupoPap}
            trabalho={trabalho}
            params={params}
            can={can}
            routeContext={routeContext}
            onEdit={onEdit}
            onDefinirTema={onDefinirTema}
            onAgendarDefesa={defesa.openDialog}
            onDelete={onDelete}
          />
          <DocumentosCurso
            grupoPap={grupoPap}
            params={params}
            routeContext={routeContext}
          />
        </aside>

        <section className="order-2 space-y-4 xl:order-1 xl:col-span-2">
          <h2 className="text-xs font-semibold tracking-wide uppercase">
            Resumo do grupo
          </h2>

          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            {cartoesResumo.map(({ chave, ...cartao }) => (
              <CartaoResumo
                key={chave}
                {...cartao}
                href={
                  chave === 'banca' && !can?.verBanca
                    ? null
                    : urlGrupoPap(chave, routeContext, params)
                }
              />
            ))}
          </div>
        </section>

        <ActividadeRecente
          historico={historico}
          trabalho={trabalho}
          grupoPapId={grupoPap.id}
          className="order-3 xl:order-2 xl:col-span-2"
        />
      </div>
    </div>
  );
}
