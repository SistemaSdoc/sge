import PapGroupLayout from '@/layouts/pap-group-layout';
import { HistoricoCard } from './components/historico-card';

function Historico({ historico }) {
  return (
    <div className="mx-auto w-full max-w-6xl p-4 sm:p-6">
      <HistoricoCard historico={historico} />
    </div>
  );
}

Historico.layout = (page) => (
  <PapGroupLayout grupo={page.props?.grupo ?? {}}>{page}</PapGroupLayout>
);

export default Historico;
