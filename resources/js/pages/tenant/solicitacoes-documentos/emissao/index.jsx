import { Head, router, usePage } from '@inertiajs/react';
import { Download, Printer } from 'lucide-react';
import { useMemo, useState } from 'react';
import { toast } from 'sonner';

import {
  devolverPelaTutela,
  emitir,
  emitirSelecionados,
  imprimirEmitidos,
  marcarComoLevantado,
  marcarComoPagoAction,
  processarDecisao,
} from '@/actions/App/Http/Controllers/Tenant/SolicitacaoDocumentoController';
import { EmptyState } from '@/components/empty-state';
import DocumentosHeader from '@/components/solicitacoes-documentos/header';
import PedidoDialog from '@/components/solicitacoes-documentos/pedido-dialog';
import TablePagination from '@/components/table-pagination';
import { TableSearch } from '@/components/table-search';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { imprimirPdf } from '@/lib/imprimir-pdf';
import {
  Card,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { useDialog } from '@/hooks/use-dialog';
import { resolveSolicitacaoStatusTutela } from '@/utils/solicitacao-documento-status';

const POR_PAGINA = 10;

// A instituição tutora (o próprio instituto) é sempre a primeira do select
// e a que vem seleccionada, como na emissão directa.
const CHAVE_PROPRIA = 'proprio';

// Os mesmos estados para pedidos de colégios e pedidos internos.
const ESTADOS = {
  aguarda_decisao: {
    label: 'Aguarda aprovação',
    badge: 'bg-blue-50 text-blue-700',
    mensagem: 'O pagamento foi confirmado e o pedido aguarda aprovação.',
  },
  aguarda_pagamento: {
    label: 'Aguarda pagamento',
    badge: 'bg-orange-50 text-orange-700',
    mensagem:
      'O pedido foi aprovado e aguarda confirmação manual do pagamento.',
  },
  por_emitir: {
    label: 'Por emitir',
    badge: 'bg-amber-50 text-amber-700',
    mensagem: 'Falta emitir o documento.',
  },
  emitido: {
    label: 'Emitido',
    badge: 'bg-blue-50 text-blue-700',
    mensagem: 'Documento emitido. Aguarda levantamento no instituto.',
  },
  levantado: {
    label: 'Levantado',
    badge: 'bg-green-50 text-green-700',
    mensagem: 'O documento já foi levantado.',
  },
  rejeitado: {
    label: 'Rejeitado',
    badge: 'bg-red-50 text-red-700',
    mensagem: 'Este pedido foi rejeitado.',
  },
  devolvido: {
    label: 'Devolvido',
    badge: 'bg-slate-100 text-slate-600',
    mensagem: 'Este pedido foi devolvido ao colégio.',
  },
  outro: {
    label: 'Em tratamento',
    badge: 'bg-muted text-muted-foreground',
    mensagem: 'Este pedido está a ser tratado.',
  },
};

// Pressuposto: "disponivel" = emitido e à espera de levantamento.
const ESTADO_POR_STATUS = {
  solicitado_tutela: 'por_emitir',
  emitido: 'emitido',
  pronto: 'emitido',
  disponivel: 'emitido',
  recebido_colegio: 'levantado',
  entregue: 'levantado',
  rejeitado: 'rejeitado',
  devolvido: 'devolvido',
};

const ORDEM = [
  'aguarda_pagamento',
  'aguarda_decisao',
  'por_emitir',
  'emitido',
  'levantado',
  'rejeitado',
  'devolvido',
  'outro',
];
const PRINCIPAIS = [
  'aguarda_pagamento',
  'aguarda_decisao',
  'por_emitir',
  'emitido',
  'levantado',
];
const PASSOS = ['Pedido recebido', 'Documento emitido', 'Levantado'];
const PASSOS_FEITOS = {
  por_emitir: 1,
  emitido: 2,
  levantado: 3,
  rejeitado: 0,
};

// ─── Regras de cada pedido ───────────────────────────────────────────────────
const eEspelho = (pedido) => Boolean(pedido.e_espelho_tutela);

// O servidor pode enviar a pendência de notas da classe seleccionada.
// Enquanto existir, o botão Emitir fica bloqueado e mostra o motivo.
const pendenciaDe = (pedido) => pedido.pendencia ?? null;

const podeEmitir = (pedido) =>
  (eEspelho(pedido)
    ? pedido.estado_tutela === 'solicitado'
    : pedido.can_marcar_pronto && pedido.estado_pagamento === 'pago') &&
  !pedido.data_emissao;

const podeDevolver = (pedido) =>
  eEspelho(pedido) && pedido.estado_tutela === 'solicitado';

// O instituto regista o levantamento nos dois tipos de pedido.
const podeLevantar = (pedido) =>
  (Boolean(pedido.can_marcar_levantado) || eEspelho(pedido)) &&
  Boolean(pedido.documento_gerado || pedido.data_emissao) &&
  !pedido.data_levantamento;

const estadoDe = (pedido) => {
  if (pedido.status === 'rejeitado') {
    return 'rejeitado';
  }

  if (pedido.data_levantamento) {
    return 'levantado';
  }

  if (pedido.estado_pagamento !== 'pago' && pedido.can_marcar_pago) {
    return 'aguarda_pagamento';
  }

  if (pedido.can_decidir) {
    return 'aguarda_decisao';
  }

  if (pedido.status === 'aprovado' && pedido.estado_pagamento !== 'pago') {
    return 'aguarda_pagamento';
  }

  if (podeEmitir(pedido)) {
    return 'por_emitir';
  }

  return ESTADO_POR_STATUS[resolveSolicitacaoStatusTutela(pedido)] ?? 'outro';
};

const timestamp = (pedido) => Date.parse(pedido.created_at_iso ?? '') || 0;

const nomeOrigem = (pedido) =>
  pedido.origem ??
  (eEspelho(pedido) ? 'Colégio tutelado' : 'Próprio instituto');

// A que instituição pertence o pedido: ao próprio instituto ou a um colégio tutelado.
const chaveOrigem = (pedido) =>
  eEspelho(pedido) ? `colegio:${pedido.tenant_origem_id}` : CHAVE_PROPRIA;

const mensagemErro = (err) =>
  Object.values(err || {})
    .flat()
    .map((mensagem) => String(mensagem))
    .find(Boolean);

// ─── Pequenos componentes ────────────────────────────────────────────────────
function Estado({ estado }) {
  const info = ESTADOS[estado];

  return (
    <Badge
      className={`shrink-0 border-transparent px-2 font-normal ${info.badge}`}
    >
      {info.label}
    </Badge>
  );
}

function Passos({ estado }) {
  const feitos = PASSOS_FEITOS[estado] ?? 1;

  return (
    <ol className="grid grid-cols-3 gap-2">
      {PASSOS.map((passo, indice) => (
        <li key={passo} className="flex flex-col gap-1.5">
          <span
            className={`h-1 ${indice < feitos ? 'bg-primary' : 'bg-muted'}`}
          />
          <span
            className={`text-xs ${
              indice < feitos
                ? 'font-medium text-foreground'
                : 'text-muted-foreground'
            }`}
          >
            {passo}
          </span>
        </li>
      ))}
    </ol>
  );
}

// ─── Página ──────────────────────────────────────────────────────────────────
export default function EmissaoSolicitacoesDocumentosPage() {
  const {
    solicitacoes: solicitacoesProp,
    instituicao_tipo: instituicaoTipo,
    instituicoes_tuteladas_filtro: instituicoesTuteladasFiltro = [],
    cursos_tutelados_filtro = [],
    cursos_instituicao_filtro: cursosInstituicaoFiltro = [],
    navegacao_documentos = [],
  } = usePage().props;
  const solicitacoes = Array.isArray(solicitacoesProp) ? solicitacoesProp : [];
  const { confirm } = useDialog();

  const [pedidoDetalhe, setPedidoDetalhe] = useState(null);
  const [devolucao, setDevolucao] = useState(null);
  const [motivo, setMotivo] = useState('');
  const [pagina, setPagina] = useState(1);
  const [selecionados, setSelecionados] = useState([]);
  const [impressaoAberta, setImpressaoAberta] = useState(false);
  const [impressaoSelecionados, setImpressaoSelecionados] = useState([]);
  const [emissaoEmCurso, setEmissaoEmCurso] = useState(false);
  const [filtros, setFiltros] = useState({
    pesquisa: '',
    tipo: 'todos',
    estado: 'todos',
    origem: CHAVE_PROPRIA,
    curso: 'todos',
    dataPedido: '',
  });

  const atualizarFiltros = (alteracao) => {
    setFiltros((actuais) => ({ ...actuais, ...alteracao }));
    setPagina(1);
    setSelecionados([]);
  };

  // Ao mudar de instituição, o curso e o tipo voltam a "todos".
  const escolherOrigem = (origem) =>
    atualizarFiltros({
      origem,
      curso: 'todos',
      tipo: 'todos',
      estado: 'todos',
    });

  const nomesCursos = useMemo(
    () =>
      new Map(
        cursos_tutelados_filtro.map((curso) => [String(curso.id), curso.nome]),
      ),
    [cursos_tutelados_filtro],
  );

  const nomeCurso = (pedido) =>
    pedido.curso_nome ||
    nomesCursos.get(String(pedido.curso_tutelado_shared_id)) ||
    '—';

  // Ordem estável: mais recentes primeiro. O estado NÃO decide a posição, para uma
  // linha não saltar de sítio quando se aprova, se confirma o pagamento ou se emite.
  const pedidos = useMemo(
    () => [...solicitacoes].sort((a, b) => timestamp(b) - timestamp(a)),
    [solicitacoes],
  );

  // O que este utilizador pode fazer em cada pedido.
  const permissoes = (pedido) => ({
    decisao: pedido.status !== 'rejeitado' && Boolean(pedido.can_decidir),
    aprovar: pedido.status !== 'rejeitado' && Boolean(pedido.can_aprovar),
    pagamento:
      pedido.status !== 'rejeitado' &&
      instituicaoTipo === 'instituto' &&
      Boolean(pedido.can_marcar_pago) &&
      pedido.estado_pagamento !== 'pago',
    emitir: pedido.status !== 'rejeitado' && podeEmitir(pedido),
    devolver: pedido.status !== 'rejeitado' && podeDevolver(pedido),
    levantar: pedido.status !== 'rejeitado' && podeLevantar(pedido),
  });

  const temAccao = (pedido) => {
    const p = permissoes(pedido);

    return p.pagamento || p.decisao || p.emitir || p.devolver || p.levantar;
  };

  // ─── Instituições (a tutora primeiro) e cursos ─────────────────────────────
  const nomeProprio =
    pedidos.find((pedido) => !eEspelho(pedido))?.origem ?? 'Próprio instituto';

  const colegios = new Map(
    instituicoesTuteladasFiltro.map((instituicao) => [
      `colegio:${instituicao.id}`,
      { chave: `colegio:${instituicao.id}`, nome: instituicao.nome },
    ]),
  );
  pedidos.filter(eEspelho).forEach((pedido) => {
    const chave = chaveOrigem(pedido);

    if (!colegios.has(chave)) {
      colegios.set(chave, { chave, nome: nomeOrigem(pedido) });
    }
  });

  const instituicoes = [
    { chave: CHAVE_PROPRIA, nome: nomeProprio, tutora: true },
    ...[...colegios.values()].sort((a, b) => a.nome.localeCompare(b.nome)),
  ];

  // Quantos pedidos precisam de acção em cada instituição (para não escondê-los).
  const porTratar = pedidos.reduce((acc, pedido) => {
    if (temAccao(pedido)) {
      const chave = chaveOrigem(pedido);
      acc[chave] = (acc[chave] ?? 0) + 1;
    }

    return acc;
  }, {});

  const origemActiva = instituicoes.some((i) => i.chave === filtros.origem)
    ? filtros.origem
    : CHAVE_PROPRIA;

  const instituicaoActiva = instituicoes.find(
    (instituicao) => instituicao.chave === origemActiva,
  );
  const origemHistorico =
    origemActiva === CHAVE_PROPRIA
      ? CHAVE_PROPRIA
      : origemActiva.slice('colegio:'.length);

  const daOrigem = pedidos.filter(
    (pedido) => chaveOrigem(pedido) === origemActiva,
  );

  const cursosDoCatalogo =
    origemActiva === CHAVE_PROPRIA
      ? cursosInstituicaoFiltro.map((curso) => ({
          value: `local:${curso.id}`,
          nome: curso.nome,
        }))
      : cursos_tutelados_filtro
          .filter((curso) => String(curso.tenant_id) === origemHistorico)
          .map((curso) => ({
            value: `shared:${curso.id}`,
            nome: curso.nome,
          }));
  const cursosDosPedidos = daOrigem.map((pedido) => {
    const nome = nomeCurso(pedido);
    const value = pedido.curso_tutelado_id
      ? `local:${pedido.curso_tutelado_id}`
      : pedido.curso_tutelado_shared_id
        ? `shared:${pedido.curso_tutelado_shared_id}`
        : nome && nome !== '—'
          ? `nome:${nome}`
          : null;

    return value ? { value, nome } : null;
  });
  const cursosUnicos = new Map(
    [...cursosDoCatalogo, ...cursosDosPedidos]
      .filter((curso) => curso?.nome && curso.nome !== '—')
      .map((curso) => [curso.value, curso]),
  );
  const cursos = [...cursosUnicos.values()].sort((a, b) =>
    a.nome.localeCompare(b.nome),
  );
  const cursoActivo = cursos.some((curso) => curso.value === filtros.curso)
    ? filtros.curso
    : 'todos';

  const tipos = [
    ...new Set(daOrigem.map((pedido) => pedido.tipo_label).filter(Boolean)),
  ].sort((a, b) => a.localeCompare(b));

  const contagem = daOrigem.reduce((acc, pedido) => {
    const estado = estadoDe(pedido);
    acc[estado] = (acc[estado] ?? 0) + 1;

    return acc;
  }, {});

  const termo = filtros.pesquisa.trim().toLowerCase();
  const filtrados = daOrigem.filter((pedido) => {
    if (filtros.tipo !== 'todos' && pedido.tipo_label !== filtros.tipo) {
      return false;
    }

    if (filtros.estado !== 'todos' && estadoDe(pedido) !== filtros.estado) {
      return false;
    }

    const cursoPedido = pedido.curso_tutelado_id
      ? `local:${pedido.curso_tutelado_id}`
      : pedido.curso_tutelado_shared_id
        ? `shared:${pedido.curso_tutelado_shared_id}`
        : `nome:${nomeCurso(pedido)}`;

    if (cursoActivo !== 'todos' && cursoPedido !== cursoActivo) {
      return false;
    }

    if (filtros.dataPedido && pedido.data_pedido !== filtros.dataPedido) {
      return false;
    }

    if (!termo) {
      return true;
    }

    return [
      pedido.aluno,
      pedido.numero_estudante,
      pedido.numero_processo,
      pedido.tipo_label,
      pedido.motivo,
    ]
      .filter(Boolean)
      .some((valor) => String(valor).toLowerCase().includes(termo));
  });

  const filtrosAtivos =
    filtros.tipo !== 'todos' ||
    filtros.estado !== 'todos' ||
    cursoActivo !== 'todos' ||
    Boolean(filtros.dataPedido) ||
    Boolean(termo);

  const totalPaginas = Math.max(1, Math.ceil(filtrados.length / POR_PAGINA));
  const paginaActual = Math.min(pagina, totalPaginas);
  const visiveis = filtrados.slice(
    (paginaActual - 1) * POR_PAGINA,
    paginaActual * POR_PAGINA,
  );
  const idsEmitirNaPagina = visiveis
    .filter((pedido) => permissoes(pedido).emitir && (!pendenciaDe(pedido) || !eEspelho(pedido)))
    .map((pedido) => pedido.id);
  const todosSelecionados =
    idsEmitirNaPagina.length > 0 &&
    idsEmitirNaPagina.every((id) => selecionados.includes(id));
  const podeSelecionarPagina = idsEmitirNaPagina.length > 0;

  // ─── Acções ────────────────────────────────────────────────────────────────
  const fecharDetalhe = () => setPedidoDetalhe(null);

  function handleEmitir(pedido) {
    confirm({
      title: 'Emitir documento?',
      description: eEspelho(pedido)
        ? 'O documento fica emitido e o colégio é notificado.'
        : 'O documento fica marcado como emitido.',
      confirmLabel: 'Emitir',
      confirmFn: () =>
        router.post(
          emitir(pedido.id).url,
          {},
          {
            preserveScroll: true,
            onError: (err) =>
              toast.error('Não foi possível emitir o documento.', {
                description: mensagemErro(err) ?? 'Tente novamente.',
              }),
          },
        ),
    });
  }

  function handleEmitirSelecionados() {
    if (selecionados.length === 0 || emissaoEmCurso) {
      return;
    }

    const quantidade = selecionados.length;

    confirm({
      title: 'Emitir documentos seleccionados?',
      description: `Serão emitidos ${quantidade} documentos elegíveis desta página.`,
      confirmLabel: 'Emitir seleccionados',
      confirmFn: () => {
        setEmissaoEmCurso(true);
        router.post(
          emitirSelecionados().url,
          { ids: selecionados },
          {
            preserveScroll: true,
            onSuccess: () => {
              setSelecionados([]);
              toast.success(
                `${quantidade} documento(s) enviados para emissão.`,
              );
            },
            onError: (err) => {
              setSelecionados([]);
              toast.error('Não foi possível emitir todos os documentos.', {
                description:
                  mensagemErro(err) ??
                  'Actualize a lista e verifique os documentos seleccionados.',
              });
            },
            onFinish: () => setEmissaoEmCurso(false),
          },
        );
      },
    });
  }

  function alternarSelecaoPagina(checked) {
    setSelecionados(checked ? idsEmitirNaPagina : []);
  }

  const documentosProntosImpressao = visiveis.filter(
    (pedido) => pedido.pode_imprimir && pedido.pdf_url && pedido.documento_gerado,
  );

  function abrirImpressao(pedido = null) {
    const ids = pedido
      ? [pedido.id]
      : documentosProntosImpressao.map((documento) => documento.id);

    setImpressaoSelecionados(ids);
    setImpressaoAberta(true);
  }

  async function imprimirSelecionados() {
    const parametros = new URLSearchParams();
    impressaoSelecionados.forEach((id) => parametros.append('ids[]', id));

    const aviso = toast.loading('A preparar os documentos...');

    try {
      await imprimirPdf(`${imprimirEmitidos().url}?${parametros}`);
    } catch (erro) {
      toast.error('Não foi possível imprimir.', {
        description: erro instanceof Error ? erro.message : undefined,
      });
    } finally {
      toast.dismiss(aviso);
    }
  }

  function handleDecisao(pedido, decisao) {
    const aprovado = decisao === 'aprovado';

    confirm({
      title: aprovado ? 'Aprovar pedido?' : 'Rejeitar pedido?',
      description: aprovado
        ? 'O pedido ficará disponível para ser emitido.'
        : 'O pedido será rejeitado e deixará de seguir para emissão.',
      confirmLabel: aprovado ? 'Aprovar' : 'Rejeitar',
      confirmFn: () =>
        router.post(
          processarDecisao(pedido.id).url,
          { decisao },
          {
            preserveScroll: true,
            onError: (err) =>
              toast.error('Não foi possível actualizar o pedido.', {
                description: mensagemErro(err) ?? 'Tente novamente.',
              }),
          },
        ),
    });
  }

  function handleConfirmarPagamento(pedido) {
    confirm({
      title: 'Confirmar pagamento?',
      description: 'Confirma que o pagamento deste pedido foi recebido?',
      confirmLabel: 'Confirmar pagamento',
      confirmFn: () =>
        router.post(
          marcarComoPagoAction(pedido.id).url,
          {},
          {
            preserveScroll: true,
            onError: (err) =>
              toast.error('Não foi possível confirmar o pagamento.', {
                description: mensagemErro(err) ?? 'Tente novamente.',
              }),
          },
        ),
    });
  }

  function abrirDevolucao(pedido) {
    setMotivo('');
    setDevolucao(pedido);
  }

  function handleDevolver() {
    if (!devolucao || !motivo.trim()) {
      return;
    }

    router.post(
      devolverPelaTutela(devolucao.id).url,
      { motivo },
      {
        preserveScroll: true,
        onSuccess: () => setDevolucao(null),
        onError: (err) =>
          toast.error('Não foi possível devolver o pedido.', {
            description: mensagemErro(err) ?? 'Tente novamente.',
          }),
      },
    );
  }

  function handleLevantado(pedido) {
    confirm({
      title: 'Registar levantamento',
      description: 'O documento foi entregue em mão?',
      confirmLabel: 'Marcar levantado',
      confirmFn: () =>
        router.post(
          marcarComoLevantado(pedido.id).url,
          {},
          {
            preserveScroll: true,
            onError: (err) =>
              toast.error('Não foi possível registar o levantamento.', {
                description: mensagemErro(err) ?? 'Tente novamente.',
              }),
          },
        ),
    });
  }

  // Na tabela: só a acção do passo seguinte. No modal: todas.
  function renderAcoes(pedido, completo = false) {
    const permitido = permissoes(pedido);
    const pendencia = pendenciaDe(pedido);

    if (!temAccao(pedido) && !(completo && pedido.pdf_url)) {
      return completo ? (
        <p className="text-sm text-muted-foreground">Sem acções pendentes.</p>
      ) : null;
    }

    const tamanho = completo ? 'sm' : 'xs';
    const texto = completo ? '' : 'text-[10px]';

    return (
      <div
        className={`flex flex-wrap gap-1 ${completo ? '' : 'justify-end'}`}
        onClick={(e) => e.stopPropagation()}
      >
        {permitido.pagamento && (
          <Button
            type="button"
            size={tamanho}
            variant="outline"
            className={texto}
            onClick={() => handleConfirmarPagamento(pedido)}
          >
            Confirmar pagamento
          </Button>
        )}

        {permitido.decisao && (
          <>
            {permitido.aprovar && (
              <Button
                type="button"
                size={tamanho}
                className={texto}
                onClick={() => handleDecisao(pedido, 'aprovado')}
              >
                Aprovar
              </Button>
            )}
            <Button
              type="button"
              size={tamanho}
              variant="outline"
              className={texto}
              onClick={() => handleDecisao(pedido, 'rejeitado')}
            >
              Rejeitar
            </Button>
          </>
        )}

        {permitido.emitir && (
          <Button
            type="button"
            size={tamanho}
            className={texto}
            disabled={Boolean(pendencia) && eEspelho(pedido)}
            title={pendencia ?? undefined}
            onClick={() => {
              fecharDetalhe();
              handleEmitir(pedido);
            }}
          >
            {completo && eEspelho(pedido)
              ? 'Emitir e notificar o colégio'
              : 'Emitir'}
          </Button>
        )}

        {permitido.devolver && completo && (
          <Button
            type="button"
            size={tamanho}
            variant="outline"
            onClick={() => {
              fecharDetalhe();
              abrirDevolucao(pedido);
            }}
          >
            Devolver
          </Button>
        )}

        {permitido.levantar && (
          <Button
            type="button"
            size={tamanho}
            className={texto}
            variant="outline"
            onClick={() => {
              fecharDetalhe();
              handleLevantado(pedido);
            }}
          >
            Marcar levantado
          </Button>
        )}

        {completo && pedido.pode_imprimir && pedido.pdf_url && (
          <>
            <Button
              type="button"
              size={tamanho}
              variant="outline"
              className="gap-1"
              onClick={() => {
                fecharDetalhe();
                abrirImpressao(pedido);
              }}
            >
              <Printer className="size-3" />
              Imprimir
            </Button>
            <Button asChild size={tamanho} variant="outline" className="gap-1">
              <a href={pedido.pdf_url} download>
                <Download className="size-3" />
                PDF
              </a>
            </Button>
          </>
        )}
      </div>
    );
  }

  const plural = (n, um, varios) => `${n} ${n === 1 ? um : varios}`;

  const totalPorTratar = pedidos.filter(temAccao).length;
  const descricaoPagina =
    totalPorTratar === 0
      ? 'Está tudo em dia.'
      : `Tens ${plural(totalPorTratar, 'pedido', 'pedidos')} à espera de uma acção tua.`;

  const partesResumo = [
    contagem.aguarda_decisao > 0 &&
      `${contagem.aguarda_decisao} a aguardar decisão`,
    contagem.aguarda_pagamento > 0 &&
      `${contagem.aguarda_pagamento} a aguardar pagamento`,
    contagem.por_emitir > 0 && `${contagem.por_emitir} por emitir`,
    contagem.emitido > 0 &&
      plural(
        contagem.emitido,
        'emitido a aguardar levantamento',
        'emitidos a aguardar levantamento',
      ),
  ].filter(Boolean);
  const resumo = partesResumo.length
    ? `${partesResumo.join(' · ')}.`
    : 'Não há nada por tratar nesta instituição.';

  const estadoDetalhe = pedidoDetalhe ? estadoDe(pedidoDetalhe) : null;

  return (
    <div className="mx-auto w-full max-w-7xl space-y-4 p-4 md:p-6">
      <Head title="Pedidos para emitir" />

      <DocumentosHeader
        title="Pedidos para emitir"
        description={descricaoPagina}
        links={navegacao_documentos}
      >
        <Select
          value={origemActiva}
          onValueChange={escolherOrigem}
          disabled={instituicoes.length <= 1}
        >
          <SelectTrigger className="w-full sm:w-56" aria-label="Instituição">
            <SelectValue>{instituicaoActiva?.nome}</SelectValue>
          </SelectTrigger>
          <SelectContent>
            {instituicoes.map((instituicao) => (
              <SelectItem key={instituicao.chave} value={instituicao.chave}>
                {instituicao.nome}
                {instituicao.tutora ? ' (tutora)' : ''}
                {porTratar[instituicao.chave] > 0
                  ? ` · ${porTratar[instituicao.chave]} a tratar`
                  : ''}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>

        <Select
          value={cursoActivo}
          onValueChange={(curso) => atualizarFiltros({ curso })}
          disabled={cursos.length === 0}
        >
          <SelectTrigger className="w-full sm:w-56" aria-label="Curso">
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="todos">Todos os cursos</SelectItem>
            {cursos.map((curso) => (
              <SelectItem key={curso.value} value={curso.value}>
                {curso.nome}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>

        <Select
          value={filtros.tipo}
          onValueChange={(tipo) => atualizarFiltros({ tipo })}
          disabled={tipos.length <= 1}
        >
          <SelectTrigger className="w-full sm:w-52" aria-label="Tipo">
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="todos">Todos os documentos</SelectItem>
            {tipos.map((tipo) => (
              <SelectItem key={tipo} value={tipo}>
                {tipo}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>

        <Select
          value={filtros.estado}
          onValueChange={(estado) => atualizarFiltros({ estado })}
        >
          <SelectTrigger className="w-full sm:w-48" aria-label="Estado">
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="todos">Todos os estados</SelectItem>
            {ORDEM.filter(
              (estado) => PRINCIPAIS.includes(estado) || contagem[estado] > 0,
            ).map((estado) => (
              <SelectItem key={estado} value={estado}>
                {ESTADOS[estado].label} ({contagem[estado] ?? 0})
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
      </DocumentosHeader>

      <Card className="gap-0">
        <CardHeader className="flex flex-col gap-3 border-b sm:flex-row sm:items-center sm:justify-between">
          <div className="flex flex-col gap-1">
            <CardTitle>Pedidos ({filtrados.length})</CardTitle>
            <CardDescription>{resumo}</CardDescription>
          </div>
          <div className="flex flex-wrap gap-2">
            {documentosProntosImpressao.length > 0 && (
              <Button
                type="button"
                size="sm"
                variant="outline"
                onClick={() => abrirImpressao()}
              >
                <Printer className="size-4" />
                Imprimir prontos ({documentosProntosImpressao.length})
              </Button>
            )}
            {selecionados.length > 0 && (
              <Button
                type="button"
                size="sm"
                onClick={handleEmitirSelecionados}
                disabled={emissaoEmCurso}
              >
                Emitir seleccionados ({selecionados.length})
              </Button>
            )}
          </div>
        </CardHeader>

        <TableSearch
          value={filtros.pesquisa}
          onChange={(pesquisa) => atualizarFiltros({ pesquisa })}
          onSubmit={() =>
            atualizarFiltros({ pesquisa: filtros.pesquisa.trim() })
          }
        >
          <Input
            type="date"
            value={filtros.dataPedido}
            onChange={(event) =>
              atualizarFiltros({ dataPedido: event.target.value })
            }
            aria-label="Filtrar por data do pedido"
            className="w-full sm:w-40"
          />
        </TableSearch>

        {filtrados.length === 0 ? (
          <EmptyState
            variant="table"
            title={
              daOrigem.length === 0
                ? 'Nenhum pedido nesta instituição'
                : 'Nenhum pedido encontrado'
            }
            description={
              filtrosAtivos
                ? 'Tente ajustar a pesquisa ou os filtros.'
                : 'Quando chegar um pedido, aparece aqui.'
            }
          />
        ) : (
          <Table>
            <TableHeader>
              <TableRow className="bg-muted/72">
                {podeSelecionarPagina && (
                  <TableHead className="w-10 px-4">
                    <Checkbox
                      checked={
                        todosSelecionados
                          ? true
                          : selecionados.length > 0
                            ? 'indeterminate'
                            : false
                      }
                      onCheckedChange={alternarSelecaoPagina}
                      aria-label="Seleccionar documentos elegíveis desta página"
                      disabled={emissaoEmCurso}
                    />
                  </TableHead>
                )}
                <TableHead className="px-4">Aluno</TableHead>
                <TableHead>Documento</TableHead>
                <TableHead>Estado</TableHead>
                <TableHead>Pedido em</TableHead>
                <TableHead className="px-4 text-right">Acções</TableHead>
              </TableRow>
            </TableHeader>

            <TableBody>
              {visiveis.map((pedido) => {
                return (
                  <TableRow
                    key={pedido.id}
                    className="hover:cursor-pointer"
                    onClick={() => setPedidoDetalhe(pedido)}
                  >
                    {podeSelecionarPagina && (
                      <TableCell
                        className="px-4"
                        onClick={(event) => event.stopPropagation()}
                      >
                        <Checkbox
                          checked={selecionados.includes(pedido.id)}
                          onCheckedChange={(checked) =>
                            setSelecionados((actuais) =>
                              checked
                                ? [...new Set([...actuais, pedido.id])]
                                : actuais.filter((id) => id !== pedido.id),
                            )
                          }
                          aria-label={`Seleccionar emissão de ${pedido.aluno ?? 'aluno'}`}
                          disabled={
                            !permissoes(pedido).emitir ||
                            Boolean(pendenciaDe(pedido)) ||
                            emissaoEmCurso
                          }
                        />
                      </TableCell>
                    )}
                    <TableCell className="max-w-60 px-4">
                      <p className="truncate font-medium">
                        {pedido.aluno ?? 'Aluno'}
                      </p>
                      {pedido.numero_estudante && (
                        <p className="truncate text-xs text-muted-foreground">
                          {pedido.numero_estudante}
                        </p>
                      )}
                    </TableCell>

                    <TableCell>
                      <p className="font-medium">{pedido.tipo_label}</p>
                      <p className="text-xs text-muted-foreground">
                        {pedido.numero_processo ?? 'Processo a gerar'}
                      </p>
                    </TableCell>

                    <TableCell>
                      <Estado estado={estadoDe(pedido)} />
                      {podeEmitir(pedido) && pendenciaDe(pedido) && (
                        <p className="mt-1 text-xs text-red-600">
                          {pendenciaDe(pedido)}
                        </p>
                      )}
                    </TableCell>

                    <TableCell className="text-muted-foreground">
                      {pedido.created_at ?? '—'}
                    </TableCell>

                    <TableCell className="px-4 text-right">
                      <div
                        className="flex flex-wrap justify-end gap-1"
                        onClick={(event) => event.stopPropagation()}
                      >
                        <Button
                          type="button"
                          size="xs"
                          variant="outline"
                          className="text-[10px]"
                          onClick={() => setPedidoDetalhe(pedido)}
                        >
                          Ver detalhes
                        </Button>
                        {renderAcoes(pedido)}
                      </div>
                    </TableCell>
                  </TableRow>
                );
              })}
            </TableBody>
          </Table>
        )}

        <TablePagination
          pagination={{ current_page: paginaActual, last_page: totalPaginas }}
          onPageChange={(paginaSeguinte) => {
            setPagina(paginaSeguinte);
            setSelecionados([]);
          }}
        />
      </Card>

      {/* ─── Detalhes do pedido ─────────────────────────────────────────── */}
      <Dialog open={impressaoAberta} onOpenChange={setImpressaoAberta}>
        <DialogContent className="sm:max-w-lg">
          <DialogHeader>
            <DialogTitle>Imprimir documentos prontos</DialogTitle>
            <DialogDescription>
              Selecione os documentos que pretende imprimir.
            </DialogDescription>
          </DialogHeader>

          <div className="max-h-72 space-y-2 overflow-y-auto">
            {documentosProntosImpressao.map((pedido) => (
              <label
                key={pedido.id}
                className="flex items-start gap-3 border p-3"
              >
                <Checkbox
                  checked={impressaoSelecionados.includes(pedido.id)}
                  onCheckedChange={(checked) =>
                    setImpressaoSelecionados((atuais) =>
                      checked
                        ? [...new Set([...atuais, pedido.id])]
                        : atuais.filter((id) => id !== pedido.id),
                    )
                  }
                />
                <span className="min-w-0">
                  <span className="block truncate text-sm font-medium">
                    {pedido.aluno}
                  </span>
                  <span className="block text-xs text-muted-foreground">
                    {pedido.tipo_label} · Processo{' '}
                    {pedido.numero_processo ?? 'a gerar'}
                  </span>
                </span>
              </label>
            ))}
          </div>

          <div className="flex justify-end gap-2">
            <Button variant="outline" onClick={() => setImpressaoAberta(false)}>
              Cancelar
            </Button>
            <Button
              disabled={impressaoSelecionados.length === 0}
              onClick={() => {
                imprimirSelecionados();
                setImpressaoAberta(false);
              }}
            >
              <Printer className="size-4" />
              Imprimir seleccionados ({impressaoSelecionados.length})
            </Button>
          </div>
        </DialogContent>
      </Dialog>

      {pedidoDetalhe && (
        <PedidoDialog
          pedido={pedidoDetalhe}
          onClose={fecharDetalhe}
          estado={<Estado estado={estadoDetalhe} />}
          nota={ESTADOS[estadoDetalhe].mensagem}
          passos={
            PASSOS_FEITOS[estadoDetalhe] ? (
              <Passos estado={estadoDetalhe} />
            ) : null
          }
          aviso={
            podeEmitir(pedidoDetalhe) && pendenciaDe(pedidoDetalhe)
              ? `Não é possível emitir: ${pendenciaDe(pedidoDetalhe)}`
              : null
          }
          instituicao={nomeOrigem(pedidoDetalhe)}
          curso={nomeCurso(pedidoDetalhe)}
          extras={[
            { rotulo: 'Emitido em', valor: pedidoDetalhe.data_emissao },
            { rotulo: 'Levantado em', valor: pedidoDetalhe.data_levantamento },
            {
              rotulo: 'Motivo da devolução',
              valor: pedidoDetalhe.motivo_devolucao_tutela,
              largo: true,
            },
          ]}
        >
          {renderAcoes(pedidoDetalhe, true)}
        </PedidoDialog>
      )}

      {/* ─── Devolver ao colégio ────────────────────────────────────────── */}
      <Dialog
        open={Boolean(devolucao)}
        onOpenChange={(aberto) => {
          if (!aberto) {
            setDevolucao(null);
          }
        }}
      >
        {devolucao && (
          <DialogContent className="sm:max-w-md">
            <DialogHeader>
              <DialogTitle>Devolver ao colégio</DialogTitle>
              <DialogDescription>
                {devolucao.tipo_label} · {devolucao.aluno ?? 'aluno'}
              </DialogDescription>
            </DialogHeader>

            <div className="space-y-2">
              <Label htmlFor="motivo-devolucao">
                O que o colégio deve corrigir?
              </Label>
              <Textarea
                id="motivo-devolucao"
                value={motivo}
                onChange={(e) => setMotivo(e.target.value)}
                placeholder="Explique em poucas palavras."
                rows={4}
              />
            </div>

            <div className="flex justify-end gap-2">
              <Button
                type="button"
                variant="outline"
                onClick={() => setDevolucao(null)}
              >
                Cancelar
              </Button>
              <Button
                type="button"
                variant="destructive"
                disabled={!motivo.trim()}
                onClick={handleDevolver}
              >
                Devolver
              </Button>
            </div>
          </DialogContent>
        )}
      </Dialog>
    </div>
  );
}
