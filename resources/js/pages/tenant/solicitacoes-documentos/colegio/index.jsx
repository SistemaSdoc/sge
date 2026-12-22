import { Head, Link, router, usePage, usePoll } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Printer } from 'lucide-react';

import { create as pagamentoCreate } from '@/actions/App/Http/Controllers/Tenant/PagamentoController';
import {
  confirmarRecebimentoNoColegio,
  disponibilizarParaLevantamento,
  emitir,
  encaminharCertificados,
  enviarParaTutela,
  imprimirEmitidos,
  marcarComoLevantado,
  processarDecisao,
} from '@/actions/App/Http/Controllers/Tenant/SolicitacaoDocumentoController';
import AlertError from '@/components/alert-error';
import DocumentosHeader from '@/components/solicitacoes-documentos/header';
import PedidoDialog from '@/components/solicitacoes-documentos/pedido-dialog';
import SolicitacaoStatusSteps from '@/components/solicitacoes-documentos/status-steps';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { imprimirPdf } from '@/lib/imprimir-pdf';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import { useDialog } from '@/hooks/use-dialog';
import {
  resolveSolicitacaoStatus,
  resolveSolicitacaoStatusColegio,
  solicitacaoDocumentoStatusLabels,
} from '@/utils/solicitacao-documento-status';
import { BotaoAccao } from './components/botao-accao';
import { EstadoBadge } from './components/estado-badge';
import { ColegioSolicitacoesTable } from './components/solicitacoes-table';

const POR_PAGINA = 10;

// Documentos emitidos pela instituição tutora (e não pelo próprio colégio).
// Mantém igual a SolicitacaoDocumento::TIPOS_EMITIDOS_PELA_TUTELA no backend.
const TIPOS_EMITIDOS_PELA_TUTELA = ['certificado', 'declaracao_com_notas'];

// Ordem do percurso de um pedido (usada para ordenar o select de estados).
const ORDEM_ESTADOS = [
  'aguarda_pagamento',
  'aguarda_aprovacao',
  'em_processamento',
  'pendente',
  'aprovado',
  'pago',
  'pronto_tutela',
  'devolvido',
  'solicitado_tutela',
  'emitido',
  'recebido_colegio',
  'disponivel',
  'pronto',
  'entregue',
  'rejeitado',
];

// ─── Regras de cada pedido ───────────────────────────────────────────────────
const emitidoPelaTutela = (solicitacao) =>
  Boolean(solicitacao.tutela_externa) &&
  TIPOS_EMITIDOS_PELA_TUTELA.includes(solicitacao.tipo_documento);

const timestamp = (solicitacao) =>
  Date.parse(solicitacao.created_at_iso ?? '') || 0;

const mensagensDe = (err, fallback) => {
  const mensagens = Object.values(err || {})
    .flat()
    .map((mensagem) => String(mensagem));

  return mensagens.length ? mensagens : [fallback];
};

const rotuloEstado = (status) =>
  solicitacaoDocumentoStatusLabels[status] ?? status;

// ─── Página ──────────────────────────────────────────────────────────────────
export default function ColegioSolicitacoesDocumentosPage() {
  const {
    solicitacoes: solicitacoesProp,
    anos_lectivos: anosLectivos = [],
    url_novo_pedido,
    navegacao_documentos = [],
  } = usePage().props;
  const solicitacoes = Array.isArray(solicitacoesProp) ? solicitacoesProp : [];
  const { confirm } = useDialog();
  usePoll(10000, { only: ['solicitacoes'] });

  const [errors, setErrors] = useState([]);
  const [pedidoDetalhe, setPedidoDetalhe] = useState(null);
  const [impressaoAberta, setImpressaoAberta] = useState(false);
  const [impressaoSelecionados, setImpressaoSelecionados] = useState([]);
  const [pagina, setPagina] = useState(1);
  const [ordemPedidos, setOrdemPedidos] = useState(() =>
    solicitacoes.map((solicitacao) => solicitacao.id),
  );
  const [filtros, setFiltros] = useState({
    pesquisa: '',
    tipo: 'todos',
    estado: 'todos',
    anoLectivo: 'todos',
    dataPedido: '',
  });

  const atualizarFiltros = (alteracao) => {
    setFiltros((actuais) => ({ ...actuais, ...alteracao }));
    setPagina(1);
  };

  const fecharDetalhe = () => setPedidoDetalhe(null);

  useEffect(() => {
    const idsRecebidos = solicitacoes.map((solicitacao) => solicitacao.id);

    setOrdemPedidos((ordemActual) => {
      const idsAnteriores = new Set(ordemActual);
      const idsRecebidosSet = new Set(idsRecebidos);
      const novosIds = idsRecebidos.filter((id) => !idsAnteriores.has(id));
      const idsMantidos = ordemActual.filter((id) => idsRecebidosSet.has(id));

      if (novosIds.length === 0 && idsMantidos.length === ordemActual.length) {
        return ordemActual;
      }

      return [...novosIds, ...idsMantidos];
    });
  }, [solicitacoes]);

  // ─── Acções ────────────────────────────────────────────────────────────────
  function postar(url, dados, fallback) {
    router.post(url, dados, {
      preserveScroll: true,
      onSuccess: () => setErrors([]),
      onError: (err) => {
        setErrors(mensagensDe(err, fallback));
        window.scrollTo(0, 0);
      },
    });
  }

  const pendentesParaTutela = solicitacoes.filter(
    (solicitacao) =>
      emitidoPelaTutela(solicitacao) &&
      solicitacao.tutela_externa &&
      solicitacao.aprovado &&
      solicitacao.pago &&
      (!solicitacao.estado_tutela || solicitacao.estado_tutela === 'devolvido'),
  );

  function handleEnviarTodos() {
    confirm({
      title: 'Enviar aprovados e pagos à tutela',
      description: `Serão enviados ${pendentesParaTutela.length} pedidos aprovados e pagos à tutela.`,
      confirmLabel: 'Enviar aprovados e pagos à tutela',
      confirmFn: () =>
        postar(
          encaminharCertificados().url,
          {},
          'Erro ao encaminhar os documentos.',
        ),
    });
  }

  // Lista, por ordem de prioridade, o que o colégio pode fazer neste pedido.
  // Na tabela aparece só a primeira; o resto fica no modal de detalhes.
  function accoesDe(solicitacao) {
    const status = resolveSolicitacaoStatus(solicitacao);
    const statusAluno = solicitacao.status_aluno ?? status;

    if (statusAluno === 'rejeitado') {
      return [];
    }

    const pelaTutela = emitidoPelaTutela(solicitacao);
    const isResponsible = Boolean(
      solicitacao.can_marcar_pago ||
      solicitacao.can_marcar_pronto ||
      solicitacao.can_marcar_levantado,
    );
    const accoes = [];

    if (
      !solicitacao.aprovado &&
      statusAluno !== 'entregue' &&
      solicitacao.can_decidir
    ) {
      if (solicitacao.can_aprovar) {
        accoes.push({
          chave: 'aprovar',
          label: 'Aprovar',
          variante: 'default',
          executar: () =>
            postar(
              processarDecisao(solicitacao.id).url,
              { decisao: 'aprovado' },
              'Ocorreu um erro ao processar a decisão.',
            ),
        });
      }

      accoes.push({
        chave: 'rejeitar',
        label: 'Rejeitar',
        variante: 'destructive',
        executar: () =>
          postar(
            processarDecisao(solicitacao.id).url,
            { decisao: 'rejeitado' },
            'Ocorreu um erro ao processar a decisão.',
          ),
      });
    }

    if (
      pelaTutela &&
      solicitacao.tutela_externa &&
      (!solicitacao.estado_tutela || solicitacao.estado_tutela === 'devolvido') &&
      solicitacao.status !== 'rejeitado'
    ) {
      accoes.push({
        chave: 'enviar',
        label:
          solicitacao.estado_tutela === 'devolvido'
            ? 'Reencaminhar à instituição tutora'
            : 'Enviar à tutela',
        curto: 'Enviar à tutela',
        variante: 'default',
        executar: () =>
          postar(
            enviarParaTutela(solicitacao.id).url,
            {},
            'Erro ao enviar para a tutela.',
          ),
      });
    }

    if (pelaTutela && solicitacao.estado_tutela === 'emitido') {
      accoes.push({
        chave: 'receber',
        label: 'Confirmar recepção no colégio',
        curto: 'Confirmar recepção',
        executar: () =>
          postar(
            confirmarRecebimentoNoColegio(solicitacao.id).url,
            {},
            'Erro ao confirmar a recepção no colégio.',
          ),
      });
    }

    if (pelaTutela && solicitacao.estado_tutela === 'recebido_colegio') {
      accoes.push({
        chave: 'avisar',
        label: 'Avisar aluno para levantamento',
        curto: 'Avisar aluno',
        disabled: !(solicitacao.aprovado && solicitacao.pago),
        title: !(solicitacao.aprovado && solicitacao.pago)
          ? 'Falta aprovar e registar o pagamento'
          : undefined,
        executar: () =>
          postar(
            disponibilizarParaLevantamento(solicitacao.id).url,
            {},
            'Erro ao avisar o aluno.',
          ),
      });
    }

    if (
      !pelaTutela &&
      status === 'pago' &&
      !solicitacao.data_emissao &&
      solicitacao.can_marcar_pronto
    ) {
      accoes.push({
        chave: 'pronto',
        label: 'Marcar documento pronto',
        curto: 'Marcar pronto',
        executar: () =>
          confirm({
            title: 'Marcar como pronto',
            description: 'Deseja marcar este documento como pronto?',
            confirmLabel: 'Marcar como pronto',
            confirmFn: () =>
              postar(
                emitir(solicitacao.id).url,
                {
                  numero_registro_tutora:
                    solicitacao.numero_registro_tutora || 'REGISTO MANUAL',
                },
                'Erro ao marcar como pronto.',
              ),
          }),
      });
    }

    const documentoDisponivel = pelaTutela
      ? solicitacao.estado_tutela === 'disponivel'
      : status === 'pronto';

    if (
      documentoDisponivel &&
      solicitacao.aprovado &&
      solicitacao.pago &&
      !solicitacao.data_levantamento &&
      isResponsible
    ) {
      accoes.push({
        chave: 'levantado',
        label: 'Marcar como levantado',
        curto: 'Marcar levantado',
        executar: () =>
          confirm({
            title: 'Registar levantamento',
            description: 'Deseja registar o levantamento do documento?',
            confirmLabel: 'Registar levantamento',
            confirmFn: () =>
              postar(
                marcarComoLevantado(solicitacao.id).url,
                {},
                'Erro ao registar levantamento.',
              ),
          }),
      });
    }

    if (
      ['aguarda_pagamento', 'aguarda_aprovacao'].includes(statusAluno) &&
      !solicitacao.pago &&
      Boolean(solicitacao.aluno_id)
    ) {
      accoes.push({
        chave: 'pagamento',
        label: 'Registar pagamento',
        variante: 'secondary',
        href: pagamentoCreate.url({
          query: {
            aluno_id: solicitacao.aluno_id,
            solicitacao_documento_id: solicitacao.id,
            retorno: 'pedidos-documentos',
          },
        }),
      });
    }

    return accoes.sort(
      (a, b) => Number(b.chave === 'pagamento') - Number(a.chave === 'pagamento'),
    );
  }

  function abrirImpressao(pedido = null) {
    setImpressaoSelecionados(
      pedido
        ? [pedido.id]
        : documentosProntosImpressao.map((documento) => documento.id),
    );
    setImpressaoAberta(true);
  }

  async function imprimirSelecionados() {
    const parametros = new URLSearchParams();
    impressaoSelecionados.forEach((id) => parametros.append('ids[]', id));

    try {
      await imprimirPdf(`${imprimirEmitidos().url}?${parametros}`);
    } catch (erro) {
      alert(erro instanceof Error ? erro.message : 'Não foi possível imprimir.');
    }
  }

  // ─── Dados da tabela ───────────────────────────────────────────────────────
  const comAccao = (solicitacao) => accoesDe(solicitacao).length > 0;
  const posicaoPorId = new Map(ordemPedidos.map((id, index) => [id, index]));

  const pedidos = [...solicitacoes].sort((a, b) => {
    const posicaoA = posicaoPorId.get(a.id);
    const posicaoB = posicaoPorId.get(b.id);

    if (posicaoA !== undefined && posicaoB !== undefined) {
      return posicaoA - posicaoB;
    }

    if (posicaoA === undefined && posicaoB !== undefined) {
      return -1;
    }

    if (posicaoA !== undefined && posicaoB === undefined) {
      return 1;
    }

    return (
      timestamp(b) - timestamp(a) || String(b.id).localeCompare(String(a.id))
    );
  });

  const contagem = pedidos.reduce((acc, pedido) => {
    const status = resolveSolicitacaoStatusColegio(pedido);
    acc[status] = (acc[status] ?? 0) + 1;

    return acc;
  }, {});

  const estados = Object.keys(contagem).sort((a, b) => {
    const ia = ORDEM_ESTADOS.indexOf(a);
    const ib = ORDEM_ESTADOS.indexOf(b);

    return (ia === -1 ? 99 : ia) - (ib === -1 ? 99 : ib);
  });

  const tipos = [
    ...new Set(pedidos.map((pedido) => pedido.tipo_label).filter(Boolean)),
  ].sort((a, b) => a.localeCompare(b));

  const termo = filtros.pesquisa.trim().toLowerCase();
  const filtrados = pedidos.filter((pedido) => {
    if (filtros.tipo !== 'todos' && pedido.tipo_label !== filtros.tipo) {
      return false;
    }

    const statusColegio = resolveSolicitacaoStatusColegio(pedido);

    if (filtros.estado !== 'todos' && statusColegio !== filtros.estado) {
      return false;
    }

    if (
      filtros.anoLectivo !== 'todos' &&
      String(pedido.ano_lectivo_id ?? '') !== filtros.anoLectivo
    ) {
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
    filtros.anoLectivo !== 'todos' ||
    Boolean(filtros.dataPedido) ||
    Boolean(termo);

  const totalPaginas = Math.max(1, Math.ceil(filtrados.length / POR_PAGINA));
  const paginaActual = Math.min(pagina, totalPaginas);
  const visiveis = filtrados.slice(
    (paginaActual - 1) * POR_PAGINA,
    paginaActual * POR_PAGINA,
  );

  const documentosProntosImpressao = visiveis.filter(
    (pedido) => pedido.pode_imprimir && pedido.pdf_url,
  );

  const totalComAccao = pedidos.filter(comAccao).length;
  const descricaoPagina =
    totalComAccao === 0
      ? 'Está tudo em dia. Os novos pedidos aparecem aqui.'
      : totalComAccao === 1
        ? 'Tens 1 pedido à espera de uma acção tua.'
        : `Tens ${totalComAccao} pedidos à espera de uma acção tua.`;

  const pedidoDetalheActual = pedidoDetalhe
    ? (solicitacoes.find((pedido) => pedido.id === pedidoDetalhe.id) ??
      pedidoDetalhe)
    : null;
  const statusDetalhe = pedidoDetalheActual
    ? resolveSolicitacaoStatusColegio(pedidoDetalheActual)
    : null;
  const accoesDetalhe = pedidoDetalheActual
    ? accoesDe(pedidoDetalheActual)
    : [];

  const notaEstado = (solicitacao, status) => {
    if (status === 'solicitado_tutela') {
      return 'A instituição tutora está a preparar o documento.';
    }

    if (status === 'rejeitado') {
      return emitidoPelaTutela(solicitacao)
        ? 'Pedido rejeitado pela tutela.'
        : 'Pedido rejeitado.';
    }

    return null;
  };

  return (
    <div className="mx-auto w-full max-w-7xl space-y-4 p-4 md:p-6">
      <Head title="Pedidos de documentos" />

      {/* Um só botão no topo: o histórico passou para o filtro de estado. */}
      <DocumentosHeader
        title="Pedidos de documentos"
        description={descricaoPagina}
        links={navegacao_documentos}
        action={
          <Button asChild size="sm">
            <Link href={url_novo_pedido}>Novo pedido à tutela</Link>
          </Button>
        }
      >
        <Select
          value={filtros.anoLectivo}
          onValueChange={(anoLectivo) => atualizarFiltros({ anoLectivo })}
        >
          <SelectTrigger className="w-full sm:w-48" aria-label="Ano lectivo">
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="todos">Todos os anos lectivos</SelectItem>
            {anosLectivos.map((ano) => (
              <SelectItem key={ano.id} value={String(ano.id)}>
                {ano.nome}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>

        <Select
          value={filtros.tipo}
          onValueChange={(tipo) => atualizarFiltros({ tipo })}
          disabled={tipos.length <= 1}
        >
          <SelectTrigger className="w-full sm:w-56" aria-label="Documento">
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
          <SelectTrigger className="w-full sm:w-56" aria-label="Estado">
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="todos">Todos</SelectItem>
            {estados.map((estado) => (
              <SelectItem key={estado} value={estado}>
                {rotuloEstado(estado)}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
      </DocumentosHeader>

      {errors.length > 0 && <AlertError errors={errors} title="Erro" />}

      <ColegioSolicitacoesTable
        solicitacoes={pedidos}
        filtradas={filtrados}
        visiveis={visiveis}
        pendentesParaTutela={pendentesParaTutela.length}
        filtrosAtivos={filtrosAtivos}
        pesquisa={filtros.pesquisa}
        paginaActual={paginaActual}
        totalPaginas={totalPaginas}
        rotuloEstado={rotuloEstado}
        accoesDe={accoesDe}
        onEnviarTodos={handleEnviarTodos}
        onPesquisaChange={(pesquisa) => atualizarFiltros({ pesquisa })}
        onPesquisaSubmit={() =>
          atualizarFiltros({ pesquisa: filtros.pesquisa.trim() })
        }
        dataPedido={filtros.dataPedido}
        onDataPedidoChange={(dataPedido) => atualizarFiltros({ dataPedido })}
        onPageChange={setPagina}
        onVerDetalhes={setPedidoDetalhe}
        onAbrirImpressao={abrirImpressao}
      />

      {documentosProntosImpressao.length > 0 && (
        <Button
          type="button"
          size="sm"
          variant="outline"
          className="fixed right-6 bottom-6 z-40 shadow-lg"
          onClick={() => abrirImpressao()}
        >
          <Printer className="size-4" />
          Imprimir prontos ({documentosProntosImpressao.length})
        </Button>
      )}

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
              <label key={pedido.id} className="flex items-start gap-3 border p-3">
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
                  <span className="block truncate text-sm font-medium">{pedido.aluno}</span>
                  <span className="block text-xs text-muted-foreground">
                    {pedido.tipo_label} · Processo {pedido.numero_processo ?? 'a gerar'}
                  </span>
                </span>
              </label>
            ))}
          </div>

          <div className="flex justify-end gap-2">
            <Button variant="outline" onClick={() => setImpressaoAberta(false)}>Cancelar</Button>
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

      {pedidoDetalheActual && (
        <PedidoDialog
          pedido={pedidoDetalheActual}
          onClose={fecharDetalhe}
          estado={
            <EstadoBadge status={statusDetalhe} rotuloEstado={rotuloEstado} />
          }
          nota={notaEstado(pedidoDetalheActual, statusDetalhe)}
          passos={
            statusDetalhe !== 'rejeitado' ? (
              <SolicitacaoStatusSteps
                status={statusDetalhe}
                solicitacao={pedidoDetalheActual}
                className="mt-2"
              />
            ) : null
          }
          className="sm:max-w-2xl"
          extras={[
            {
              rotulo: 'Nº de registo',
              valor: pedidoDetalheActual.numero_registro_tutora,
            },
            {
              rotulo: 'Encaminhado à tutela em',
              valor: pedidoDetalheActual.encaminhado_para_tutela
                ? pedidoDetalheActual.encaminhado_em
                : null,
            },
            {
              rotulo: 'Levantado em',
              valor: pedidoDetalheActual.data_levantamento,
            },
            {
              rotulo: 'Motivo da devolução',
              valor:
                statusDetalhe === 'devolvido' &&
                pedidoDetalheActual.motivo_devolucao_tutela ? (
                  <span className="text-orange-700">
                    {pedidoDetalheActual.motivo_devolucao_tutela}
                  </span>
                ) : null,
              largo: true,
            },
          ]}
        >
          {accoesDetalhe.length > 0 && (
            <div className="flex flex-wrap gap-2">
              {accoesDetalhe.map((accao) => (
                <BotaoAccao
                  key={accao.chave}
                  accao={accao}
                  completo
                  aoClicar={fecharDetalhe}
                />
              ))}
            </div>
          )}
        </PedidoDialog>
      )}
    </div>
  );
}