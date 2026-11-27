import PapGroupLayout from '@/layouts/pap-group-layout';
import { TemaAprovacao } from './components/tema-aprovacao';

function Tema({ grupoPap, params, can, historico }) {
  return (
    <div className="w-full max-w-none pr-0 pl-4 sm:pl-6">
      <TemaAprovacao
        grupoPap={grupoPap}
        params={params}
        can={can}
        historico={historico}
        variant="editorial"
      />
    </div>
  );
}

Tema.layout = (page) => (
  <PapGroupLayout grupo={page.props?.grupo ?? {}}>{page}</PapGroupLayout>
);

export default Tema;
