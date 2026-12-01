import { index as bancaUrl } from '@/actions/App/Http/Controllers/Tenant/Pap/BancaJuriPapController';
import { index as elementosUrl } from '@/actions/App/Http/Controllers/Tenant/Pap/ElementoGrupoPapController';
import { index as temaUrl } from '@/actions/App/Http/Controllers/Tenant/Pap/TemaPapController';
import { show as trabalhoUrl } from '@/actions/App/Http/Controllers/Tenant/Pap/Trabalho/TrabalhoPapController';
import { useDataDefesa } from '../banca/hooks/use-data-defesa';
import { AccoesRapidas } from './visao-geral/acoes-rapidas';
import { ActividadeRecente } from './visao-geral/actividade-recente';
import { AlertasGrupoPap } from './visao-geral/alertas/alertas-grupo-pap';
import { CartaoResumo } from './visao-geral/cartao-resumo';
import { DocumentosCurso } from './visao-geral/documentos-curso';

export function GrupoPapVisaoGeral({
  grupoPap,
  banca,
  historico = [],
  trabalho,
  cartoesResumo = [],
  can,
  params,
  onEdit,
  onDefinirTema,
  onDelete,
}) {
  const defesa = useDataDefesa(grupoPap, params, Boolean(can?.definirData));

  const urlsResumo = {
    tema: temaUrl.url(params),
    trabalho: trabalhoUrl.url(params),
    integrantes: elementosUrl.url(params),
    banca: can?.verBanca ? bancaUrl.url(params) : null,
  };

  return (
    <div className="space-y-6">
      <AlertasGrupoPap
        grupoPap={grupoPap}
        banca={banca}
        historico={historico}
        trabalho={trabalho}
        can={can}
        params={params}
      />

      <div className="grid grid-cols-1 items-stretch gap-x-4 gap-y-8 xl:grid-cols-3">
        <aside className="order-1 flex flex-col gap-8 xl:order-3 xl:col-start-3 xl:row-span-2 xl:row-start-1">
          <AccoesRapidas
            grupoPap={grupoPap}
            trabalho={trabalho}
            params={params}
            can={can}
            onEdit={onEdit}
            onDefinirTema={onDefinirTema}
            onAgendarDefesa={defesa.openDialog}
            onDelete={onDelete}
          />
          <DocumentosCurso grupoPap={grupoPap} />
        </aside>

        <section className="order-2 space-y-4 xl:order-1 xl:col-span-2">
          <h2 className="text-xs font-semibold tracking-wide uppercase">
            Resumo do grupo
          </h2>

          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            {cartoesResumo.map(({ chave, ...cartao }) => (
              <CartaoResumo key={chave} {...cartao} href={urlsResumo[chave]} />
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
