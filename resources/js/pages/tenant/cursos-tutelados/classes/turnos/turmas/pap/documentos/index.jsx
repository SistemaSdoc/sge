import PapGroupLayout from '@/layouts/pap-group/index';
import { DocumentosCard } from './components/documentos-card';
import { setMobileHeader } from '@/utils/mobile-header';
import { urlDocumentoPap, urlGrupoPap } from '@/utils/pap-group-routes';

function Documentos({ grupoPap, params, routeContext = 'instituicao' }) {
  const documentos = [
    {
      tipo: 'criterios-pap',
      titulo: 'Critérios PAP',
      url: grupoPap?.criterios_pap_url,
    },
    {
      tipo: 'manual-pt',
      titulo: 'Manual de PI',
      url: grupoPap?.manual_pt_url,
    },
    {
      tipo: 'estrutura-trabalho-pap',
      titulo: 'Estrutura do trabalho PAP',
      url: grupoPap?.estrutura_trabalho_pap_url,
    },
  ]
    .filter((documento) => documento.url)
    .map((documento) => {
      const parametrosDocumento = {
        ...params,
        grupoPap: grupoPap.id,
        documento: documento.tipo,
      };

      return {
        ...documento,
        url: urlDocumentoPap('visualizar', routeContext, parametrosDocumento),
        downloadUrl: urlDocumentoPap(
          'download',
          routeContext,
          parametrosDocumento,
        ),
      };
    });

  setMobileHeader({
    title: 'Documentos',
    backUrl: urlGrupoPap('overview', routeContext, params),
  });
  return (
    <div className="mx-auto w-full max-w-6xl p-4 sm:p-6">
      <DocumentosCard documentos={documentos} />
    </div>
  );
}

Documentos.layout = (props) => [PapGroupLayout, { grupo: props?.grupo ?? {} }];

export default Documentos;
