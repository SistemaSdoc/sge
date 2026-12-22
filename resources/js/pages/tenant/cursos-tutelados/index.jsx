import { Head, router } from '@inertiajs/react';
import { CursosTuteladosTable } from './components/curso-tutelado-table';
import { index } from '@/actions/App/Http/Controllers/Tenant/CursoTuteladoController';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Index({ cursos, instituicao, can = {} }) {
  const handlePageChange = (page) => {
    router.visit(index({ id: instituicao?.id }).url, {
      data: { page },
      preserveScroll: true,
    });
  };

  setMobileHeader({
    title: 'Cursos Tutelados',
    backUrl: mobileHeaderParent().url,
  });

  return (
    <div className="mx-auto w-full max-w-7xl p-4 md:p-6">
      <Head title="Cursos Tutelados" />

      <CursosTuteladosTable
        data={cursos?.data || []}
        instituicaoId={instituicao?.id}
        can={can}
        pagination={{
          current_page: cursos.current_page,
          last_page: cursos.last_page,
        }}
        onPageChange={handlePageChange}
      />
    </div>
  );
}
