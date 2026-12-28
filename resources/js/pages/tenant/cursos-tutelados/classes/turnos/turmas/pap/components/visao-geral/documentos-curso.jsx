import { ExternalLink } from 'lucide-react';
import { PDF } from '@/components/icons/pdf';
import { Button } from '@/components/ui/button';
import { urlDocumentoPap } from '@/utils/pap-group-routes';

export function DocumentosCurso({
  grupoPap,
  params,
  routeContext = 'instituicao',
}) {
  const documentos = [
    {
      tipo: 'criterios-pap',
      titulo: 'Critérios PAP',
      url: grupoPap?.criterios_pap_url,
    },
    {
      tipo: 'manual-pt',
      titulo: 'Manual de PT',
      url: grupoPap?.manual_pt_url,
    },
    {
      tipo: 'estrutura-trabalho-pap',
      titulo: 'Estrutura do trabalho PAP',
      url: grupoPap?.estrutura_trabalho_pap_url,
    },
  ].filter((documento) => documento.url);

  return (
    <section className="space-y-4">
      <h3 className="text-xs font-semibold tracking-wide uppercase">
        Documentos auxiliares
      </h3>

      <div className="flex flex-col gap-2">
        {documentos.length === 0 ? (
          <p className="text-xs text-muted-foreground">
            Não existem documentos disponíveis para este curso.
          </p>
        ) : (
          documentos.map((documento) => (
            <Button
              key={documento.titulo}
              variant="outline"
              size="lg"
              className="group w-full justify-between"
              asChild
            >
              <a
                href={urlDocumentoPap('visualizar', routeContext, {
                  ...params,
                  grupoPap: grupoPap.id,
                  documento: documento.tipo,
                })}
                target="_blank"
                rel="noreferrer"
              >
                <PDF className="h-4 w-auto shrink-0" aria-hidden="true" />

                <span>{documento.titulo}</span>

                <ExternalLink className="ml-auto size-4 shrink-0 text-foreground transition-colors duration-200 group-hover:text-secondary" />
              </a>
            </Button>
          ))
        )}
      </div>
    </section>
  );
}
