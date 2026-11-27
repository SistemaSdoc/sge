import PapGroupLayout from '@/layouts/pap-group-layout';
import { DocumentosCard } from './components/documentos-card';
import { download as downloadDocumento } from '@/actions/App/Http/Controllers/Tenant/Pap/GrupoPapDocumentosController';

function Documentos({ grupoPap }) {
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
    .map((documento) => ({
      ...documento,
      downloadUrl: downloadDocumento.url({
        grupoPap: grupoPap.id,
        documento: documento.tipo,
      }),
    }));

  return (
    <div className="mx-auto w-full max-w-6xl p-4 sm:p-6">
      <DocumentosCard documentos={documentos} />
    </div>
  );
}

Documentos.layout = (page) => (
  <PapGroupLayout grupo={page.props?.grupo ?? {}}>{page}</PapGroupLayout>
);

export default Documentos;
