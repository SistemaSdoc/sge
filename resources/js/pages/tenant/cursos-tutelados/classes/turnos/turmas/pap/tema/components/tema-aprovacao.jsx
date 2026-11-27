import { usePage } from '@inertiajs/react';
import {
  create as formDefinirTema,
  edit as editarTema,
} from '@/actions/App/Http/Controllers/Tenant/Pap/TemaPapController';
import { TemaAprovacaoCard } from './tema-aprovacao-card';
import { TemaEditorial } from './tema-editorial';
import { getTemaStatus } from './tema-status';

export function TemaAprovacao({
  grupoPap,
  params,
  can,
  historico = [],
  variant = 'card',
}) {
  const { papStatuses } = usePage().props;

  const statusAtual = (grupoPap.status_aprovacao || '').toLowerCase();

  const estadosCorrigiveis = [
    papStatuses.tema.reprovado.value,
    papStatuses.tema.melhoria_solicitada.value,
    papStatuses.tema.melhoria_solicitada_tutor.value,
    papStatuses.tema.melhoria_solicitada_coordenacao.value,
  ];

  const config = getTemaStatus(statusAtual, papStatuses.tema);

  const podeEditarTema =
    (statusAtual === papStatuses.tema.rascunho.value && can?.definirTema) ||
    (can?.corrigirTema && estadosCorrigiveis.includes(statusAtual));

  const urlEdicaoTema =
    statusAtual === papStatuses.tema.rascunho.value
      ? formDefinirTema.url(params)
      : editarTema.url({ grupoPap: grupoPap.id });

  if (variant === 'editorial') {
    return (
      <TemaEditorial
        grupoPap={grupoPap}
        config={config}
        historico={[...historico]}
        statusAtual={statusAtual}
        params={params}
        can={can}
        podeEditarTema={podeEditarTema}
        urlEdicaoTema={urlEdicaoTema}
      />
    );
  }

  return (
    <TemaAprovacaoCard
      grupoPap={grupoPap}
      config={config}
      params={params}
      can={can}
      statusAtual={statusAtual}
    />
  );
}
