import PapGroupLayout from '@/layouts/pap-group/index';
import { DocumentosCard } from './components/documentos-card';
import { download as downloadDocumento } from '@/actions/App/Http/Controllers/Tenant/Pap/GrupoPapDocumentosController';
import { show as mobileHeaderPapShow } from '@/routes/tenant/dashboard/instituicoes/cursos-tutelados/classes/turnos/turmas/pap';
import { usePage } from '@inertiajs/react';
import { setMobileHeader } from '@/utils/mobile-header';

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

  const mobileHeaderPage = usePage().props;
  setMobileHeader({
    title: 'Documentos',
    backUrl: mobileHeaderPapShow.url(
      mobileHeaderPage.grupoPap?.id ??
        mobileHeaderPage.form?.grupoPap?.id ??
        mobileHeaderPage.params?.grupoPap ??
        mobileHeaderPage.grupo?.id,
    ),
  });
  return (
    <div className="mx-auto w-full max-w-6xl p-4 sm:p-6">
      <DocumentosCard documentos={documentos} />
    </div>
  );
}

Documentos.layout = (props) => [PapGroupLayout, { grupo: props?.grupo ?? {} }];

export default Documentos;
