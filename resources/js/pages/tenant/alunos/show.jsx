import { usePage } from '@inertiajs/react';
import { AlunoHeader } from './components/show/aluno-header';
import { AlunoSidebar } from './components/show/aluno-sidebar';
import { AlunoActivity } from './components/show/aluno-activity';
import { AlunoNotas } from './components/show/aluno-notas';
import { HistoricoPendenteAlert } from './components/show/historico-pendente-alert';
import { setMobileHeader } from '@/utils/mobile-header';
import { index as mobileHeaderDestination } from '@/routes/tenant/dashboard/alunos';

export default function Show() {
  const {
    aluno,
    historicoPendente = [],
  } = usePage().props;

  setMobileHeader({
    title: aluno?.nome ?? 'Aluno',
    backUrl: mobileHeaderDestination().url,
  });

  return (
    <div className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-6">
      <AlunoHeader aluno={aluno} />

      {aluno.can?.manageHistorico && historicoPendente.length > 0 && (
        <HistoricoPendenteAlert
          aluno={aluno}
          pendentes={historicoPendente}
        />
      )}

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div className="space-y-6 lg:col-span-1">
          <AlunoSidebar aluno={aluno} />
        </div>
        <div className="space-y-6 lg:col-span-2">
          <AlunoNotas aluno={aluno} />
          <AlunoActivity aluno={aluno} />
        </div>
      </div>
    </div>
  );
}