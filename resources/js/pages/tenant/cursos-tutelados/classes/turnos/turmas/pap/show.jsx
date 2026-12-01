import PapGroupLayout from '@/layouts/pap-group/index';
import { GrupoPapCabecalho } from './components/grupo-pap-cabecalho';
import { GrupoPapVisaoGeral } from './components/grupo-pap-visao-geral';
import { useGrupoPapActions } from './hooks/use-grupo-pap-actions';
import { index as mobileHeaderPapIndex } from '@/routes/tenant/dashboard/instituicoes/cursos-tutelados/classes/turnos/turmas/pap';
import { usePage } from '@inertiajs/react';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Show({
  grupoPap,
  banca,
  historico,
  trabalho,
  cartoesResumo,
  can,
  params,
}) {
  const { editarGrupo, definirTema, removerGrupo } = useGrupoPapActions(params);

  const mobileHeaderPage = usePage().props;

  setMobileHeader({
    title: 'Visão Geral',
    backUrl: mobileHeaderPapIndex.url(
      mobileHeaderPage.params ?? mobileHeaderPage,
    ),
  });

  return (
    <div className="mx-auto w-full max-w-6xl space-y-4 p-4 sm:p-6">
      <GrupoPapCabecalho
        grupoPap={grupoPap}
        can={can}
        onDefinirTema={definirTema}
      />

      <GrupoPapVisaoGeral
        grupoPap={grupoPap}
        banca={banca}
        historico={historico}
        trabalho={trabalho}
        cartoesResumo={cartoesResumo}
        can={can}
        params={params}
        onEdit={editarGrupo}
        onDefinirTema={definirTema}
        onDelete={removerGrupo}
      />
    </div>
  );
}

Show.layout = (props) => [PapGroupLayout, { grupo: props?.grupo ?? {} }];
