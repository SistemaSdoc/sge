import { Head, Link, router, usePage } from '@inertiajs/react';
import { Download, LayersIcon, Send } from 'lucide-react';
import { useState } from 'react';

import { create as pagamentoCreate } from '@/actions/App/Http/Controllers/Tenant/PagamentoController';
import {
  confirmarRecebimentoNoColegio,
  disponibilizarParaLevantamento,
  emitir,
  encaminharCertificados,
  enviarParaTutela,
  marcarComoLevantado,
  processarDecisao,
} from '@/actions/App/Http/Controllers/Tenant/SolicitacaoDocumentoController';
import AlertError from '@/components/alert-error';
import { EmptyState } from '@/components/empty-state';
import RequestHistoryDrawer from '@/components/RequestHistoryDrawer';
import DocumentosHeader from '@/components/solicitacoes-documentos/header';
import SolicitacaoStatusSteps from '@/components/solicitacoes-documentos/status-steps';
import { TableSearch } from '@/components/table-search';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
  Card,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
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
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table';
import { useDialog } from '@/hooks/use-dialog';
import {
  resolveSolicitacaoStatus,
  solicitacaoDocumentoStatusClassNames,
  solicitacaoDocumentoStatusLabels,
} from '@/utils/solicitacao-documento-status';

const POR_PAGINA = 10;

// Documentos emitidos pela instituição tutora (e não pelo próprio colégio).
// Mantém igual a SolicitacaoDocumento::TIPOS_EMITIDOS_PELA_TUTELA no backend.
const TIPOS_EMITIDOS_PELA_TUTELA = ['certificado', 'declaracao_com_notas'];

// Ordem do percurso de um pedido (usada para ordenar o select de estados).
const ORDEM_ESTADOS = [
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
  TIPOS_EMITIDOS_PELA_TUTELA.includes(solicitacao.tipo_documento);

const timestamp = (solicitacao) =>
  Date.parse(solicitacao.created_at_iso ?? '') || 0;

const mensagensDe = (err, fallback) => {
  const mensagens = Object.values(err || {})
    .flat()
    .map((mensagem) => String(mensagem));

  return mensagens.length ? mensagens : [fallback];
};

// "aprovado" passa a significar "aguarda pagamento": só depois de pago se trata o pedido.
const rotuloEstado = (status) =>
  status === 'aprovado'
    ? 'Aguarda pagamento'
    : (solicitacaoDocumentoStatusLabels[status] ?? status);

const nomeResponsavel = (solicitacao) =>
  solicitacao.pagamento_pendente
    ? 'Aguarda pagamento'
    : solicitacao.responsavel_instituicao_id ===
        solicitacao.instituicao_tutora_id
      ? 'Aguarda a instituição tutora'
      : 'Aguarda a secretaria do colégio';

// ─── Pequenos componentes ────────────────────────────────────────────────────
function EstadoBadge({ status }) {
  return (
    <Badge
      className={`shrink-0 border-transparent px-2 font-normal ${
        solicitacaoDocumentoStatusClassNames[status] ??
        'bg-slate-100 text-slate-700'
      }`}
    >
      {rotuloEstado(status)}
    </Badge>
  );
}

function Campo({ rotulo, children, className = '' }) {
  return (
    <div className={className}>
      <p className="text-xs text-muted-foreground">{rotulo}</p>
      <div className="mt-0.5 text-sm wrap-break-word">{children}</div>
    </div>
  );
}

function BotaoAccao({ accao, completo = false, aoClicar }) {
  const tamanho = completo ? 'sm' : 'xs';
  const classe = completo ? '' : 'text-[10px]';
  const rotulo = completo ? accao.label : (accao.curto ?? accao.label);

  if (accao.href) {
    return (
      <Button
        asChild
        size={tamanho}
        variant={accao.variante ?? 'outline'}
        className={classe}
      >
        <Link href={accao.href}>{rotulo}</Link>
      </Button>
    );
  }

  return (
    <Button
      type="button"
      size={tamanho}
      variant={accao.variante ?? 'outline'}
      className={classe}
      onClick={() => {
        aoClicar?.();
        accao.executar();
      }}
    >
      {rotulo}
    </Button>
  );
}

// ─── Página ──────────────────────────────────────────────────────────────────
export default function ColegioSolicitacoesDocumentosPage() {
  const {
    solicitacoes = [],
    ver = null,
    navegacao_documentos = [],
  } = usePage().props;
  const { confirm } = useDialog();

  const [errors, setErrors] = useState([]);
  const [pedidoDetalhe, setPedidoDetalhe] = useState(null);
  const [pagina, setPagina] = useState(1);
  const [filtros, setFiltros] = useState({
    pesquisa: '',
    tipo: 'todos',
    estado: 'todos',
  });

  const atualizarFiltros = (alteracao) => {
    setFiltros((actuais) => ({ ...actuais, ...alteracao }));
    setPagina(1);
  };

  const fecharDetalhe = () => setPedidoDetalhe(null);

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
      ['pronto_tutela', 'devolvido'].includes(
        resolveSolicitacaoStatus(solicitacao),
      ),
  );

  function handleEnviarTodos() {
    confirm({
      title: 'Solicitar emissão de todos os documentos',
      description: `Serão enviados ${pendentesParaTutela.length} pedidos (certificados e declarações com notas) aprovados e pagos à instituição tutora.`,
      confirmLabel: 'Solicitar emissão',
      confirmFn: () =>
        postar(
          encaminharCertificados().url,
          {},
          'Erro ao encaminhar os documentos.',
        ),
    });
  }

  // Lista, por ordem de prioridade, o que o colégio pode fazer neste pedido.
  function accoesDe(solicitacao) {
    const status = resolveSolicitacaoStatus(solicitacao);

    if (status === 'rejeitado') {
      return [];
    }

    const pelaTutela = emitidoPelaTutela(solicitacao);
    const isResponsible = Boolean(
      solicitacao.can_marcar_pago ||
      solicitacao.can_marcar_pronto ||
      solicitacao.can_marcar_levantado,
    );
    const accoes = [];

    if (['pendente', 'pago'].includes(status) && solicitacao.can_decidir) {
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
      ['pronto_tutela', 'devolvido'].includes(status)
    ) {
      accoes.push({
        chave: 'enviar',
        label:
          status === 'devolvido'
            ? 'Reencaminhar à instituição tutora'
            : 'Solicitar emissão à instituição tutora',
        curto: status === 'devolvido' ? 'Reencaminhar' : 'Pedir à tutela',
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

    if (
      ['disponivel', 'pronto'].includes(status) &&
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
      status === 'aprovado' &&
      solicitacao.estado_pagamento !== 'pago' &&
      Boolean(solicitacao.aluno_id)
    ) {
      accoes.push({
        chave: 'pagamento',
        label: 'Registar pagamento',
        variante: 'secondary',
        href: pagamentoCreate.url({
          query: { aluno_id: solicitacao.aluno_id },
        }),
      });
    }

    return accoes;
  }

  // ─── Dados da tabela ───────────────────────────────────────────────────────
  const comAccao = (solicitacao) => accoesDe(solicitacao).length > 0;

  const pedidos = [...solicitacoes].sort(
    (a, b) =>
      Number(comAccao(b)) - Number(comAccao(a)) || timestamp(b) - timestamp(a),
  );

  const contagem = pedidos.reduce((acc, pedido) => {
    const status = resolveSolicitacaoStatus(pedido);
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

    if (
      filtros.estado !== 'todos' &&
      resolveSolicitacaoStatus(pedido) !== filtros.estado
    ) {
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
    filtros.tipo !== 'todos' || filtros.estado !== 'todos' || Boolean(termo);

  const totalPaginas = Math.max(1, Math.ceil(filtrados.length / POR_PAGINA));
  const paginaActual = Math.min(pagina, totalPaginas);
  const visiveis = filtrados.slice(
    (paginaActual - 1) * POR_PAGINA,
    paginaActual * POR_PAGINA,
  );

  const totalComAccao = pedidos.filter(comAccao).length;
  const descricaoPagina =
    totalComAccao === 0
      ? 'Está tudo em dia. Os novos pedidos aparecem aqui.'
      : totalComAccao === 1
        ? 'Tens 1 pedido à espera de uma acção tua.'
        : `Tens ${totalComAccao} pedidos à espera de uma acção tua.`;

  const statusDetalhe = pedidoDetalhe
    ? resolveSolicitacaoStatus(pedidoDetalhe)
    : null;
  const accoesDetalhe = pedidoDetalhe ? accoesDe(pedidoDetalhe) : [];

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

      <DocumentosHeader
        title="Pedidos de documentos"
        description={descricaoPagina}
        links={navegacao_documentos}
        action={
          <RequestHistoryDrawer
            viewType="received"
            items={ver === 'historico' ? solicitacoes : undefined}
            topAction
          />
        }
      >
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
          disabled={estados.length <= 1}
        >
          <SelectTrigger className="w-full sm:w-56" aria-label="Estado">
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="todos">Todos os estados</SelectItem>
            {estados.map((estado) => (
              <SelectItem key={estado} value={estado}>
                {rotuloEstado(estado)} ({contagem[estado]})
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
      </DocumentosHeader>

      {errors.length > 0 && <AlertError errors={errors} title="Erro" />}

      <Card className="gap-0">
        <CardHeader className="flex flex-col gap-3 border-b sm:flex-row sm:items-center sm:justify-between">
          <div className="flex flex-col gap-1">
            <CardTitle>Pedidos ({filtrados.length})</CardTitle>
            <CardDescription>
              Acompanhe cada pedido, desde o aluno até ao levantamento.
            </CardDescription>
          </div>

          {pendentesParaTutela.length > 0 && (
            <Button type="button" size="sm" onClick={handleEnviarTodos}>
              <Send className="size-4" />
              {`Solicitar emissão de todos (${pendentesParaTutela.length})`}
            </Button>
          )}
        </CardHeader>

        <TableSearch
          value={filtros.pesquisa}
          onChange={(pesquisa) => atualizarFiltros({ pesquisa })}
          onSubmit={() =>
            atualizarFiltros({ pesquisa: filtros.pesquisa.trim() })
          }
        />

        {filtrados.length === 0 ? (
          <EmptyState
            variant="table"
            icon={LayersIcon}
            title={
              pedidos.length === 0
                ? 'Nenhum pedido de documento'
                : 'Nenhum pedido encontrado'
            }
            description={
              filtrosAtivos
                ? 'Tente ajustar a pesquisa ou os filtros.'
                : 'Quando um aluno pedir um documento, aparece aqui.'
            }
          />
        ) : (
          <Table>
            <TableHeader>
              <TableRow className="bg-muted/72">
                <TableHead className="px-4">Aluno</TableHead>
                <TableHead>Documento</TableHead>
                <TableHead>Estado</TableHead>
                <TableHead>Pedido em</TableHead>
                <TableHead className="px-4 text-right">Acções</TableHead>
              </TableRow>
            </TableHeader>

            <TableBody>
              {visiveis.map((pedido) => {
                const status = resolveSolicitacaoStatus(pedido);
                const accoes = accoesDe(pedido);
                const semResponsavel =
                  status === 'aprovado' &&
                  !pedido.pagamento_pendente &&
                  !(
                    pedido.can_marcar_pago ||
                    pedido.can_marcar_pronto ||
                    pedido.can_marcar_levantado
                  );

                return (
                  <TableRow
                    key={pedido.id}
                    className="hover:cursor-pointer"
                    onClick={() => setPedidoDetalhe(pedido)}
                  >
                    <TableCell className="max-w-60 px-4">
                      <p className="truncate font-medium">
                        {pedido.aluno ?? 'Aluno'}
                      </p>
                    </TableCell>

                    <TableCell>
                      <p className="font-medium">{pedido.tipo_label}</p>
                      <p className="text-xs text-muted-foreground">
                        {pedido.numero_processo ?? 'Processo a gerar'}
                      </p>
                    </TableCell>

                    <TableCell>
                      <EstadoBadge status={status} />
                      {semResponsavel && (
                        <p className="mt-1 text-xs text-muted-foreground">
                          {nomeResponsavel(pedido)}
                        </p>
                      )}
                    </TableCell>

                    <TableCell className="text-muted-foreground">
                      {pedido.created_at ?? '—'}
                    </TableCell>

                    <TableCell className="px-4 text-right">
                      <div
                        className="flex flex-wrap justify-end gap-1"
                        onClick={(e) => e.stopPropagation()}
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
                        {pedido.pdf_url && (
                          <Button
                            asChild
                            size="xs"
                            variant="outline"
                            className="gap-1 text-[10px]"
                          >
                            <a
                              href={pedido.pdf_url}
                              target="_blank"
                              rel="noreferrer"
                              download
                              aria-label="Descarregar certificado emitido"
                              title="Descarregar documento emitido"
                            >
                              <Download className="size-3" />
                              PDF
                            </a>
                          </Button>
                        )}
                        {accoes.slice(0, 2).map((accao) => (
                          <BotaoAccao key={accao.chave} accao={accao} />
                        ))}
                      </div>
                    </TableCell>
                  </TableRow>
                );
              })}
            </TableBody>
          </Table>
        )}

        <div className="flex items-center justify-between border-t px-4 py-3 text-sm text-muted-foreground">
          <span>
            Página{' '}
            <span className="font-medium text-orange-500">{paginaActual}</span>{' '}
            de{' '}
            <span className="font-medium text-orange-500">{totalPaginas}</span>
          </span>

          <div className="flex gap-1">
            <Button
              type="button"
              variant="ghost"
              size="sm"
              disabled={paginaActual <= 1}
              onClick={() => setPagina(paginaActual - 1)}
            >
              Anterior
            </Button>
            <Button
              type="button"
              variant="ghost"
              size="sm"
              disabled={paginaActual >= totalPaginas}
              onClick={() => setPagina(paginaActual + 1)}
            >
              Próxima
            </Button>
          </div>
        </div>
      </Card>

      {/* ─── Detalhes do pedido ─────────────────────────────────────────── */}
      <Dialog
        open={Boolean(pedidoDetalhe)}
        onOpenChange={(aberto) => {
          if (!aberto) {
            fecharDetalhe();
          }
        }}
      >
        {pedidoDetalhe && (
          <DialogContent className="max-h-[85vh] overflow-y-auto sm:max-w-2xl">
            <DialogHeader>
              <DialogTitle>{pedidoDetalhe.tipo_label}</DialogTitle>
              <DialogDescription>
                Pedido de {pedidoDetalhe.aluno ?? 'aluno'} · processo{' '}
                {pedidoDetalhe.numero_processo ?? 'a gerar'}
              </DialogDescription>
            </DialogHeader>

            <div className="space-y-3 border bg-muted/30 p-3">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <EstadoBadge status={statusDetalhe} />
                {notaEstado(pedidoDetalhe, statusDetalhe) && (
                  <span className="text-xs text-muted-foreground">
                    {notaEstado(pedidoDetalhe, statusDetalhe)}
                  </span>
                )}
              </div>

              {statusDetalhe !== 'rejeitado' && (
                <SolicitacaoStatusSteps
                  status={statusDetalhe}
                  solicitacao={pedidoDetalhe}
                  className="mt-2"
                />
              )}
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
              <Campo rotulo="Aluno">
                <span className="font-medium">
                  {pedidoDetalhe.aluno ?? 'Aluno'}
                </span>
              </Campo>
              <Campo rotulo="Pedido em">
                {pedidoDetalhe.created_at ?? '—'}
              </Campo>
              {pedidoDetalhe.numero_registro_tutora && (
                <Campo rotulo="Nº de registo">
                  {pedidoDetalhe.numero_registro_tutora}
                </Campo>
              )}
              {pedidoDetalhe.encaminhado_para_tutela && (
                <Campo rotulo="Encaminhado à tutela em">
                  {pedidoDetalhe.encaminhado_em}
                </Campo>
              )}
              {pedidoDetalhe.data_levantamento && (
                <Campo rotulo="Levantado em">
                  {pedidoDetalhe.data_levantamento}
                </Campo>
              )}
              <Campo rotulo="Motivo" className="sm:col-span-2">
                {pedidoDetalhe.motivo ?? '—'}
              </Campo>
              {pedidoDetalhe.observacoes && (
                <Campo rotulo="Observações" className="sm:col-span-2">
                  {pedidoDetalhe.observacoes}
                </Campo>
              )}
              {statusDetalhe === 'devolvido' &&
                pedidoDetalhe.motivo_devolucao_tutela && (
                  <Campo rotulo="Motivo da devolução" className="sm:col-span-2">
                    <span className="text-orange-700">
                      {pedidoDetalhe.motivo_devolucao_tutela}
                    </span>
                  </Campo>
                )}
            </div>

            {(accoesDetalhe.length > 0 || pedidoDetalhe.pdf_url) && (
              <div className="flex flex-wrap gap-2">
                {accoesDetalhe.map((accao) => (
                  <BotaoAccao
                    key={accao.chave}
                    accao={accao}
                    completo
                    aoClicar={fecharDetalhe}
                  />
                ))}

                {pedidoDetalhe.pdf_url && (
                  <Button asChild size="sm" variant="outline" className="gap-1">
                    <a
                      href={pedidoDetalhe.pdf_url}
                      target="_blank"
                      rel="noreferrer"
                    >
                      <Download className="size-3.5" />
                      Descarregar PDF emitido
                    </a>
                  </Button>
                )}
              </div>
            )}
          </DialogContent>
        )}
      </Dialog>
    </div>
  );
}
