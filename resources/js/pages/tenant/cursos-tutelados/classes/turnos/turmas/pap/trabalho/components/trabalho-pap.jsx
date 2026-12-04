import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { store as submeterColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Trabalho/SubmeterTrabalhoPapController';
import {
  download as downloadColegio,
  downloadCorrecao as downloadCorrecaoColegio,
  visualizar as visualizarColegio,
} from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Trabalho/TrabalhoPapController';
import { store as submeterInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/Trabalho/SubmeterTrabalhoPapController';
import {
  download as downloadInstituicao,
  downloadCorrecao as downloadCorrecaoInstituicao,
  visualizar as visualizarInstituicao,
} from '@/actions/App/Http/Controllers/Tenant/Pap/Trabalho/TrabalhoPapController';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import { AcoesRevisaoTrabalho } from '@/pages/tenant/cursos-tutelados/classes/turnos/turmas/pap/trabalho/components/acoes-revisao-trabalho';
import { EstadoTrabalho } from '@/pages/tenant/cursos-tutelados/classes/turnos/turmas/pap/trabalho/components/estado-trabalho';
import { ListaVersoesTrabalho } from '@/pages/tenant/cursos-tutelados/classes/turnos/turmas/pap/trabalho/components/lista-versoes-trabalho';
import { SubmissaoTrabalho } from '@/pages/tenant/cursos-tutelados/classes/turnos/turmas/pap/trabalho/components/submissao-trabalho';

const ROTAS_POR_CONTEXTO = {
  instituicao: {
    submeter: submeterInstituicao,
    visualizar: visualizarInstituicao,
    download: downloadInstituicao,
    downloadCorrecao: downloadCorrecaoInstituicao,
  },
  colegio: {
    submeter: submeterColegio,
    visualizar: visualizarColegio,
    download: downloadColegio,
    downloadCorrecao: downloadCorrecaoColegio,
  },
};

function normalizarPermissoes(can = {}) {
  return {
    submeter: Boolean(can.submeter),
    aprovarComoTutor: Boolean(
      can.aprovarComoTutor ?? can.aprovarTrabalhoComoTutor,
    ),
    solicitarCorrecaoComoTutor: Boolean(
      can.solicitarCorrecaoComoTutor ?? can.solicitarCorrecaoTrabalhoComoTutor,
    ),
    aprovarComoCoordenacao: Boolean(can.aprovarComoCoordenacao),
    solicitarCorrecaoComoCoordenacao: Boolean(
      can.solicitarCorrecaoComoCoordenacao,
    ),
    downloadVersao: Boolean(can.downloadVersao),
  };
}

function obterDescricaoEstado(status, estados, permissoes) {
  if (status === estados.pendente_entrega.value) {
    return permissoes.submeter
      ? 'Submeta o ficheiro PDF para iniciar o processo.'
      : 'O trabalho ainda aguarda a primeira submissão.';
  }

  if (status === estados.em_analise_tutor.value) {
    return permissoes.aprovarComoTutor || permissoes.solicitarCorrecaoComoTutor
      ? 'Reveja a versão actual e escolha a acção adequada.'
      : 'A versão está a ser analisada pelo professor tutor.';
  }

  if (status === estados.correcao_tutor.value) {
    return permissoes.submeter
      ? 'Consulte as observações junto à versão e envie o PDF corrigido.'
      : 'O tutor pediu correcções ao trabalho.';
  }

  if (status === estados.em_analise_coordenacao.value) {
    return permissoes.aprovarComoCoordenacao ||
      permissoes.solicitarCorrecaoComoCoordenacao
      ? 'Reveja a versão actual e escolha a acção adequada.'
      : 'A versão está a ser analisada pela coordenação.';
  }

  if (status === estados.correcao_coordenacao.value) {
    return permissoes.submeter
      ? 'Consulte as observações junto à versão e envie o PDF corrigido. A nova versão será revista pelo tutor.'
      : 'A coordenação pediu correcções ao trabalho.';
  }

  if (status === estados.aprovado.value) {
    return 'O trabalho foi aprovado pela coordenação.';
  }

  return '';
}

export function TrabalhoPap({
  grupoPap,
  params,
  trabalho,
  can,
  errors = {},
  contexto = 'instituicao',
}) {
  const { trabalho: estados } = usePage().props.papStatuses;
  const [ficheiro, setFicheiro] = useState(null);
  const [processing, setProcessing] = useState(false);
  const rotas = ROTAS_POR_CONTEXTO[contexto];
  const permissoes = normalizarPermissoes(can);
  const status = trabalho?.status ?? estados.pendente_entrega.value;

  if (!rotas) {
    throw new Error(`Contexto de rotas do trabalho inválido: ${contexto}`);
  }

  const versoes = [...(trabalho?.versoes ?? [])].sort(
    (versaoA, versaoB) => versaoA.numero_versao - versaoB.numero_versao,
  );

  const podeSubmeter =
    permissoes.submeter &&
    [
      estados.pendente_entrega.value,
      estados.correcao_tutor.value,
      estados.correcao_coordenacao.value,
    ].includes(status);
  const mostraAcoesTutor =
    status === estados.em_analise_tutor.value &&
    (permissoes.aprovarComoTutor || permissoes.solicitarCorrecaoComoTutor);
  const mostraAcoesCoordenacao =
    status === estados.em_analise_coordenacao.value &&
    (permissoes.aprovarComoCoordenacao ||
      permissoes.solicitarCorrecaoComoCoordenacao);
  const mostraSecaoAbaixoEstado =
    podeSubmeter || mostraAcoesTutor || mostraAcoesCoordenacao;

  const descricaoEstado = obterDescricaoEstado(status, estados, permissoes);
  const descricaoSubmissao =
    status === estados.correcao_tutor.value
      ? 'Envie o PDF corrigido conforme as observações do tutor.'
      : status === estados.correcao_coordenacao.value
        ? 'Envie o PDF corrigido conforme as observações da coordenação. A nova versão será revista pelo tutor.'
        : 'Carregue a primeira versão do trabalho para iniciar a revisão.';

  const handleSubmeter = () => {
    if (!ficheiro) {
      return;
    }

    if (!params) {
      throw new Error(
        'Os parâmetros para submeter o trabalho não foram fornecidos.',
      );
    }

    const formData = new FormData();

    formData.append('ficheiro', ficheiro);

    setProcessing(true);

    router.post(rotas.submeter.url(params), formData, {
      forceFormData: true,
      preserveScroll: true,
      onSuccess: () => setFicheiro(null),
      onFinish: () => setProcessing(false),
    });
  };

  const obterUrlsVersao = (versao) => ({
    visualizar: rotas.visualizar.url({
      ...params,
      numeroVersao: versao.numero_versao,
    }),
    download: rotas.download.url({
      ...params,
      numeroVersao: versao.numero_versao,
    }),
  });

  const obterUrlCorrecao = (feedbackId) =>
    rotas.downloadCorrecao.url({ ...params, feedbackId });

  return (
    <main
      className={
        contexto === 'colegio'
          ? 'w-full pb-8'
          : 'mx-auto w-full max-w-6xl px-4 pt-4 pb-8 sm:px-6 sm:pt-6'
      }
    >
      <div className="grid min-w-0 grid-cols-1 items-start gap-6 lg:grid-cols-3">
        <div className="min-w-0 space-y-6 lg:col-span-2">
          <header className="space-y-1">
            <h1 className="text-lg font-semibold tracking-tight">
              Trabalho PAP
            </h1>

            <p className="text-sm text-muted-foreground">
              {grupoPap?.nome_grupo
                ? `Acompanhe as versões do trabalho de ${grupoPap.nome_grupo}.`
                : 'Consulte as versões e os comentários do trabalho.'}
            </p>

            <div className="pt-2 lg:hidden">
              <EstadoTrabalho status={status} estados={estados} />
            </div>
          </header>

          <ListaVersoesTrabalho
            versoes={versoes}
            canDownload={permissoes.downloadVersao}
            obterUrlsVersao={obterUrlsVersao}
            obterUrlCorrecao={obterUrlCorrecao}
          />
        </div>

        <aside className="min-w-0 lg:sticky lg:top-20 lg:col-span-1 lg:self-start">
          <Card className="gap-0 rounded-none py-0 ring-1 ring-border">
            <CardHeader className="border-b border-border px-3 pt-3">
              <CardTitle className="font-semibold">Ações</CardTitle>
              <CardDescription>{descricaoEstado}</CardDescription>
            </CardHeader>

            <CardContent
              className={
                mostraSecaoAbaixoEstado
                  ? 'hidden border-b border-border p-3 lg:block'
                  : 'hidden p-3 lg:block'
              }
            >
              <EstadoTrabalho status={status} estados={estados} />
            </CardContent>

            {podeSubmeter && (
              <CardContent className="p-3">
                <SubmissaoTrabalho
                  primeiraVersao={status === estados.pendente_entrega.value}
                  descricao={descricaoSubmissao}
                  ficheiro={ficheiro}
                  setFicheiro={setFicheiro}
                  processing={processing}
                  erro={errors.ficheiro}
                  onSubmit={handleSubmeter}
                />
              </CardContent>
            )}

            <AcoesRevisaoTrabalho
              params={params}
              contexto={contexto}
              status={status}
              estados={estados}
              can={permissoes}
            />
          </Card>
        </aside>
      </div>
    </main>
  );
}
