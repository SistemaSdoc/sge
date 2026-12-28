import {
  download as downloadDocumentoColegio,
  visualizar as visualizarDocumentoColegio,
} from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/GrupoPapDocumentosController';
import { index as bancaInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/BancaJuriPapController';
import { index as elementosInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/ElementoGrupoPapController';
import documentosInstituicao from '@/actions/App/Http/Controllers/Tenant/Pap/GrupoPapDocumentosController';
import {
  download as downloadDocumentoInstituicao,
  visualizar as visualizarDocumentoInstituicao,
} from '@/actions/App/Http/Controllers/Tenant/Pap/GrupoPapDocumentosController';
import historicoInstituicao from '@/actions/App/Http/Controllers/Tenant/Pap/GrupoPapHistoricoController';
import { index as temaInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/TemaPapController';
import { show as trabalhoInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/Trabalho/TrabalhoPapController';
import {
  banca as bancaColegio,
  documentos as documentosColegio,
  historico as historicoColegio,
  integrantes as integrantesColegio,
  show as overviewColegio,
  tema as temaColegio,
  trabalho as trabalhoColegio,
} from '@/routes/tenant/dashboard/colegios/cursos/classes/turnos/turmas/pap';
import { show as overviewInstituicao } from '@/routes/tenant/dashboard/instituicoes/cursos-tutelados/classes/turnos/turmas/pap';
const ROTAS_POR_CONTEXTO = {
  instituicao: {
    overview: (params) => overviewInstituicao.url(params.grupoPap),
    tema: (params) => temaInstituicao.url(params),
    trabalho: (params) => trabalhoInstituicao.url(params),
    integrantes: (params) => elementosInstituicao.url(params),
    banca: (params) => bancaInstituicao.url(params),
    documentos: (params) => documentosInstituicao.url(params),
    historico: (params) => historicoInstituicao.url(params),
  },
  colegio: {
    overview: (params) => overviewColegio.url(params),
    tema: (params) => temaColegio.url(params),
    trabalho: (params) => trabalhoColegio.url(params),
    integrantes: (params) => integrantesColegio.url(params),
    banca: (params) => bancaColegio.url(params),
    documentos: (params) => documentosColegio.url(params),
    historico: (params) => historicoColegio.url(params),
  },
};

const ROTAS_DOCUMENTOS_POR_CONTEXTO = {
  instituicao: {
    visualizar: (params) =>
      visualizarDocumentoInstituicao.url({
        grupoPap: params.grupoPap,
        documento: params.documento,
      }),
    download: (params) =>
      downloadDocumentoInstituicao.url({
        grupoPap: params.grupoPap,
        documento: params.documento,
      }),
  },
  colegio: {
    visualizar: (params) => visualizarDocumentoColegio.url(params),
    download: (params) => downloadDocumentoColegio.url(params),
  },
};

export function urlDocumentoPap(
  acao,
  routeContext = 'instituicao',
  params = {},
) {
  const rota = ROTAS_DOCUMENTOS_POR_CONTEXTO[routeContext]?.[acao];

  if (!rota) {
    throw new Error(
      `Rota de documento PAP inválida para o contexto "${routeContext}" e acção "${acao}".`,
    );
  }

  return rota(params);
}

export function urlGrupoPap(
  section,
  routeContext = 'instituicao',
  params = {},
) {
  const route = ROTAS_POR_CONTEXTO[routeContext]?.[section];

  if (!route) {
    throw new Error(
      `Rota PAP inválida para o contexto "${routeContext}" e secção "${section}".`,
    );
  }

  return route(params);
}

export function obterParametrosGrupoPap(pageProps = {}) {
  if (pageProps.params ?? pageProps.routeParams) {
    return pageProps.params ?? pageProps.routeParams;
  }

  const grupoPapId =
    pageProps.grupoPap?.id ??
    pageProps.form?.grupoPap?.id ??
    pageProps.grupo?.id;

  return grupoPapId ? { grupoPap: grupoPapId } : {};
}

export function urlGrupoPapDaPagina(pageProps = {}, section = 'overview') {
  return urlGrupoPap(
    section,
    pageProps.routeContext ?? 'instituicao',
    obterParametrosGrupoPap(pageProps),
  );
}

export function obterGrupoPapLayout(pageProps = {}) {
  const grupo = pageProps.grupo ?? pageProps.grupoPap ?? {};
  const params = obterParametrosGrupoPap(pageProps);

  return {
    id: grupo.id ?? params.grupoPap,
    nome: grupo.nome ?? grupo.nome_grupo,
    routeContext: pageProps.routeContext ?? grupo.routeContext ?? 'instituicao',
    params,
    can: {
      ...grupo.can,
      ...pageProps.can,
      verBanca: pageProps.can?.verBanca ?? grupo.can?.verBanca ?? true,
      verListaGrupos:
        pageProps.can?.verListaGrupos ?? grupo.can?.verListaGrupos ?? true,
    },
    turma: grupo.turma ?? pageProps.turma ?? null,
  };
}
