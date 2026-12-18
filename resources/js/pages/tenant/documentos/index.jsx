import { Head, usePage } from '@inertiajs/react';
import { DocumentoTable } from './components/documento-table';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Index() {
  const { documentos, classes } = usePage().props;

  setMobileHeader({
    title: 'Documentos Escolares',
    backUrl: mobileHeaderParent().url,
  });
  return (
    <div className="mx-auto w-full max-w-7xl p-4 md:p-6">
      <Head title="Documentos Escolares" />

      <DocumentoTable documentos={documentos ?? []} classes={classes ?? []} />
    </div>
  );
}
