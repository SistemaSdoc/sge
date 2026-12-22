import { usePage } from '@inertiajs/react';
import {
  create as formDefinirTema,
  edit as editarTema,
} from '@/actions/App/Http/Controllers/Tenant/Pap/TemaPapController';
import { edit as editarTemaColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/TemaPapController';
import { TemaAprovacaoCard } from './tema-aprovacao-card';
import { TemaEditorial } from './tema-editorial';
import { getTemaStatus } from './tema-status';

export function TemaAprovacao({
  grupoPap,
  params,
  can,
  routeContext = 'instituicao',
  correcoesTema = [],
  variant = 'card',
}) {
  /** Estados de aprovação partilhados pela página Inertia. */
  const { papStatuses } = usePage().props;

  /** Estado actual do tema em minúsculas. */
  const statusAtual = (grupoPap.status_aprovacao || '').toLowerCase();

  /** Estados em que o tema pode ser corrigido. */
  const estadosCorrigiveis = [
    papStatuses.tema.reprovado.value,
    papStatuses.tema.melhoria_solicitada.value,
    papStatuses.tema.melhoria_solicitada_tutor.value,
    papStatuses.tema.melhoria_solicitada_coordenacao.value,
  ];

  /** Texto e estilo correspondentes ao estado actual. */
  const config = getTemaStatus(statusAtual, papStatuses.tema);

  /** Indica se o utilizador pode definir ou corrigir o tema. */
  const podeEditarTema =
    (statusAtual === papStatuses.tema.rascunho.value && can?.definirTema) ||
    (can?.corrigirTema && estadosCorrigiveis.includes(statusAtual));

  /** Endereço de edição adequado ao estado do tema. */
  const urlEdicaoTema = podeEditarTema
    ? statusAtual === papStatuses.tema.rascunho.value
      ? formDefinirTema.url(params)
      : routeContext === 'colegio'
        ? editarTemaColegio.url({
            colegio: params.colegio,
            grupoPap: grupoPap.id,
          })
        : editarTema.url({ grupoPap: grupoPap.id })
    : null;

  if (variant === 'editorial') {
    return (
      <TemaEditorial
        key={statusAtual}
        grupoPap={grupoPap}
        correcoesTema={correcoesTema}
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
