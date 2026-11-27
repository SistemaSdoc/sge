import { TemaDocumento } from './tema-documento';
import { TemaHistoricoSidebar } from './tema-historico-sidebar';

export function TemaEditorial({
  grupoPap,
  config,
  historico,
  statusAtual,
  params,
  can,
  podeEditarTema,
  urlEdicaoTema,
}) {
  return (
    <div className="grid min-w-0 grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
      <TemaDocumento grupoPap={grupoPap} config={config} />

      <aside className="h-[min(70dvh,36rem)] min-w-0 lg:sticky lg:top-16 lg:h-[calc(100dvh-4rem)] lg:self-start">
        <TemaHistoricoSidebar
          historico={historico}
          statusAtual={statusAtual}
          params={params}
          can={can}
          podeEditarTema={podeEditarTema}
          urlEdicaoTema={urlEdicaoTema}
        />
      </aside>
    </div>
  );
}
