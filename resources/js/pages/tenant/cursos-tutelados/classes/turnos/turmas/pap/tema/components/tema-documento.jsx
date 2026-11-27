import { PapStatusBadge } from '@/pages/tenant/pap/components/pap-status-badge';

export function TemaDocumento({ grupoPap, config }) {
  const objectivosEspecificos = String(grupoPap.objectivos_especificos ?? '')
    .split(/\r?\n/)
    .map((objectivo) => objectivo.replace(/^\s*\d+[\.\)]\s*/, '').trim())
    .filter(Boolean);

  return (
    <article className="mx-auto w-full max-w-3xl min-w-0 space-y-5 px-1 py-4 sm:py-6">
      <header className="space-y-4 border-b pb-5">
        <div className="space-y-1">
          <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
            Proposta de tema PAP
          </p>

          <h1 className="text-xl leading-snug font-semibold sm:text-2xl">
            {grupoPap.tema_grupo || 'Tema por definir'}
          </h1>

          {grupoPap.estudo_caso && (
            <p className="text-sm text-muted-foreground">
              Estudo de caso: {grupoPap.estudo_caso}
            </p>
          )}
        </div>

        <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
          <PapStatusBadge config={config} />
        </div>
      </header>

      <div className="space-y-6">
        <section className="space-y-2">
          <h2 className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
            Problema
          </h2>

          <p className="text-sm leading-7 whitespace-pre-line">
            {grupoPap.problema || '—'}
          </p>
        </section>

        <section className="space-y-2">
          <h2 className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
            Objectivo geral
          </h2>

          <p className="text-sm leading-7 whitespace-pre-line">
            {grupoPap.objectivo_geral || '—'}
          </p>
        </section>

        <section className="space-y-3 pt-5">
          <h2 className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
            Objectivos específicos
          </h2>

          {objectivosEspecificos.length > 0 ? (
            <ol className="space-y-2">
              {objectivosEspecificos.map((objectivo, index) => (
                <li
                  key={`${index}-${objectivo}`}
                  className="flex gap-3 text-sm leading-6"
                >
                  <span className="shrink-0 font-medium text-muted-foreground tabular-nums">
                    {index + 1}.
                  </span>

                  <span>{objectivo}</span>
                </li>
              ))}
            </ol>
          ) : (
            <p className="text-sm leading-7">—</p>
          )}
        </section>
      </div>
    </article>
  );
}
