import { Head, router, usePage } from '@inertiajs/react';
import { FileText, Search } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { toast } from 'sonner';

import { destroy } from '@/actions/App/Http/Controllers/Tenant/SolicitacaoDocumentoController';
import AlertError from '@/components/alert-error';
import { EmptyState } from '@/components/empty-state';
import TablePagination from '@/components/table-pagination';
import SolicitacaoStatusSteps from '@/components/solicitacoes-documentos/status-steps';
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
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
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
import {
  resolveSolicitacaoStatus,
  solicitacaoDocumentoStatusClassNames,
  solicitacaoDocumentoStatusLabels,
} from '@/utils/solicitacao-documento-status';

import SolicitacaoForm from './components/solicitacao-form';
import PedidoDialog from '@/components/solicitacoes-documentos/pedido-dialog';

const POR_PAGINA = 10;

const TIPOS_LABEL = {
  declaracao_sem_notas: 'Declaração sem notas',
  declaracao: 'Declaração sem notas (legado)',
  historico: 'Histórico Académico',
  certificado: 'Certificado de Habilitações',
  declaracao_com_notas: 'Declaração com notas',
};

const getTipoLabel = (tipo) => TIPOS_LABEL[tipo] ?? tipo;

function EstadoBadge({ status }) {
  return (
    <Badge
      variant="secondary"
      className={`px-2 font-normal ${
        solicitacaoDocumentoStatusClassNames[status] ??
        'bg-muted text-muted-foreground'
      }`}
    >
      {solicitacaoDocumentoStatusLabels[status] ?? status}
    </Badge>
  );
}

export default function SolicitacoesDocumentosPage() {
  const {
    solicitacoes: solicitacoesProp,
    tipos = [],
    classes_disponiveis: classesDisponiveis = [],
    pode_certificado: podeCertificado = false,
    curso_atual: cursoAtual = null,
    turma_atual: turmaAtual = null,
    classe_atual: classeAtual = null,
    ano_lectivo_atual: anoLectivoAtual = null,
    bloqueios_tipo: bloqueiosTipo = {},
    tem_dividas_pendentes: temDividasPendentes = false,
    total_dividas_pendentes: totalDividasPendentes = 0,
    user = null,
  } = usePage().props;
  const solicitacoes = Array.isArray(solicitacoesProp) ? solicitacoesProp : [];

  const page = usePage();
  const flashDivida =
    page.props.flash?.solicitacao_documento_divida ??
    page.props.solicitacao_documento_divida ??
    null;

  const [errors, setErrors] = useState([]);
  const [novoAberto, setNovoAberto] = useState(false);
  const [chaveFormulario, setChaveFormulario] = useState(0);
  const [detalhe, setDetalhe] = useState(null);
  const [dividaModalAberto, setDividaModalAberto] = useState(Boolean(flashDivida));
  const [pesquisa, setPesquisa] = useState('');
  const [estado, setEstado] = useState('todos');
  const [pagina, setPagina] = useState(1);

  useEffect(() => {
    if (flashDivida) {
      setDividaModalAberto(true);
    }
  }, [flashDivida]);

  const abrirNovoPedido = () => {
    setChaveFormulario((chave) => chave + 1);
    setNovoAberto(true);
  };

  const pedidos = useMemo(
    () =>
      solicitacoes.map((s) => ({ ...s, _status: resolveSolicitacaoStatus(s) })),
    [solicitacoes],
  );

  const estadosPresentes = useMemo(
    () => [...new Set(pedidos.map((p) => p._status))],
    [pedidos],
  );

  const filtrados = useMemo(() => {
    const termo = pesquisa.trim().toLowerCase();

    return pedidos.filter((p) => {
      if (estado !== 'todos' && p._status !== estado) {
        return false;
      }

      if (!termo) {
        return true;
      }

      return [getTipoLabel(p.tipo_documento), p.motivo, p.numero_processo]
        .filter(Boolean)
        .some((v) => String(v).toLowerCase().includes(termo));
    });
  }, [pedidos, estado, pesquisa]);

  const totalPaginas = Math.max(1, Math.ceil(filtrados.length / POR_PAGINA));
  const paginaActual = Math.min(pagina, totalPaginas);
  const visiveis = filtrados.slice(
    (paginaActual - 1) * POR_PAGINA,
    paginaActual * POR_PAGINA,
  );

  const handleDelete = (solicitacao) => {
    if (!solicitacao?.can_delete || solicitacao._status !== 'entregue') {
      return;
    }

    if (
      !window.confirm(
        'Tem a certeza que pretende apagar este pedido? Esta ação não pode ser anulada.',
      )
    ) {
      return;
    }

    router.delete(destroy(solicitacao.id).url, {
      preserveScroll: true,
      onSuccess: () => {
        setDetalhe(null);
        router.reload({ only: ['solicitacoes'] });
      },
      onError: () => setErrors(['Não foi possível apagar o pedido.']),
    });
  };

  const semPedidos = pedidos.length === 0;

  return (
    <div className="mx-auto w-full max-w-7xl space-y-4 p-4 md:p-6">
      <Head title="Os meus pedidos" />

      <h1 className="text-xl font-semibold sm:text-2xl">Os meus pedidos</h1>

      {errors.length > 0 && (
        <AlertError errors={errors} title="Erro ao gerir pedido" />
      )}

      <Card className="gap-0">
        <CardHeader className="flex flex-col gap-3 border-b sm:flex-row sm:items-center sm:justify-between">
          <div className="space-y-1">
            <CardTitle>Pedidos ({filtrados.length})</CardTitle>
            <CardDescription>
              Acompanhe todos os seus pedidos.
            </CardDescription>
          </div>
          <Button className="gap-1" onClick={abrirNovoPedido}>
            Adicionar pedido
          </Button>
        </CardHeader>

        <div className="flex flex-row items-center justify-end gap-2 border-b bg-muted/40 p-3">
          {pedidos.length > 0 ? (
            <Select
              value={estado}
              onValueChange={(v) => {
                setEstado(v);
                setPagina(1);
              }}
            >
              <SelectTrigger
                className="min-w-0 flex-1 sm:w-52 sm:flex-none"
                aria-label="Estado"
              >
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="todos">Todos</SelectItem>
                {estadosPresentes.map((s) => (
                  <SelectItem key={s} value={s}>
                    {solicitacaoDocumentoStatusLabels[s] ?? s}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          ) : (
            <span />
          )}

          <div className="relative min-w-0 flex-1 sm:w-64 sm:flex-none">
            <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
            <Input
              value={pesquisa}
              onChange={(e) => {
                setPesquisa(e.target.value);
                setPagina(1);
              }}
              placeholder="Pesquisar"
              className="pl-8"
            />
          </div>
        </div>

        {visiveis.length === 0 ? (
          <EmptyState
            variant="table"
            icon={FileText}
            title={
              semPedidos
                ? 'Ainda não fez nenhum pedido'
                  : 'Nenhum pedido corresponde aos filtros'
            }
            description={
              semPedidos
                ? 'Quando solicitar um documento, poderá acompanhar aqui o estado do pedido.'
                : 'Tente ajustar a pesquisa ou o estado seleccionado.'
            }
            action={
              semPedidos
                ? {
                    label: 'Fazer o primeiro pedido',
                    onClick: abrirNovoPedido,
                    variant: 'outline',
                  }
                : undefined
            }
          />
        ) : (
          <Table>
            <TableHeader>
              <TableRow className="bg-muted/72">
                <TableHead className="px-4">Documento</TableHead>
                <TableHead>Estado</TableHead>
                <TableHead className="px-4 text-right">Pedido em</TableHead>
                <TableHead className="px-4 text-right">Acções</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {visiveis.map((s) => (
                <TableRow
                  key={s.id}
                  className="hover:cursor-pointer"
                  onClick={() => setDetalhe(s)}
                >
                  <TableCell className="max-w-72 px-4">
                    <p className="truncate font-medium">
                      {getTipoLabel(s.tipo_documento)}
                    </p>
                    <p className="truncate text-xs text-muted-foreground">
                      Processo {s.numero_processo ?? 'a gerar'}
                    </p>
                  </TableCell>
                  <TableCell>
                    <EstadoBadge status={s._status} />
                  </TableCell>
                  <TableCell className="px-4 text-right text-muted-foreground">
                    {s.created_at ?? '—'}
                  </TableCell>
                  <TableCell className="px-4 text-right">
                    <Button
                      type="button"
                      size="xs"
                      variant="outline"
                      className="text-[10px]"
                      onClick={(event) => {
                        event.stopPropagation();
                        setDetalhe(s);
                      }}
                    >
                      Ver detalhes
                    </Button>
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        )}

        <TablePagination
          pagination={{ current_page: paginaActual, last_page: totalPaginas }}
          onPageChange={setPagina}
        />
      </Card>

      <Dialog open={novoAberto} onOpenChange={setNovoAberto}>
        <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
          <DialogHeader>
            <DialogTitle>Novo pedido</DialogTitle>
            <DialogDescription>
              Escolha o documento e indique o motivo.
            </DialogDescription>
          </DialogHeader>
          <SolicitacaoForm
            key={chaveFormulario}
            tipos={tipos}
            classesDisponiveis={classesDisponiveis}
            podeCertificado={podeCertificado}
            cursoAtual={cursoAtual}
            turmaAtual={turmaAtual}
            classeAtual={classeAtual}
            anoLectivoAtual={anoLectivoAtual}
            bloqueiosTipo={bloqueiosTipo}
            onSuccess={() => {
              setErrors([]);
              setNovoAberto(false);

              if (temDividasPendentes) {
                setDividaModalAberto(true);
              }

              toast.success(
                'Pedido enviado. Aguarde a análise da sua solicitação.',
              );
            }}
          />
        </DialogContent>
      </Dialog>

      {dividaModalAberto && (
        <Dialog open={dividaModalAberto} onOpenChange={setDividaModalAberto}>
          <DialogContent className="sm:max-w-md">
            <DialogHeader>
              <DialogTitle>Pedido registado com dívidas pendentes</DialogTitle>
              <DialogDescription>
                O pedido de {flashDivida?.tipo_documento ?? 'documento'} foi
                enviado. Tens {flashDivida?.total_pendencias ?? totalDividasPendentes}{' '}
                {Number(flashDivida?.total_pendencias ?? totalDividasPendentes) === 1
                  ? 'dívida pendente'
                  : 'dívidas pendentes'}.
              </DialogDescription>
            </DialogHeader>
            <div className="space-y-2 border border-amber-500/30 bg-amber-50 p-3 text-sm text-amber-900">
              <p>
                Dirija-se à tesouraria da instituição para liquidar as dívidas
                pendentes.
              </p>
              <p>
                Depois da confirmação do pagamento, poderá regularizar
                o emolumento deste pedido. O documento não poderá ser emitido enquanto
                existir dívida pendente.
              </p>
            </div>
            <DialogFooter className="sm:justify-end">
              <Button onClick={() => setDividaModalAberto(false)}>
                Entendido
              </Button>
            </DialogFooter>
          </DialogContent>
        </Dialog>
      )}

      {detalhe && (
        <PedidoDialog
          pedido={detalhe}
          onClose={() => setDetalhe(null)}
          titulo={getTipoLabel(detalhe.tipo_documento)}
          descricao={`Processo ${detalhe.numero_processo ?? 'a gerar'}`}
          curso={detalhe.curso_nome ?? '—'}
          semAluno
          className="sm:max-w-lg"
          estado={<EstadoBadge status={detalhe._status} />}
          nota={detalhe._status === 'rejeitado' ? 'Pedido rejeitado.' : null}
          passos={
            detalhe._status !== 'rejeitado' ? (
              <SolicitacaoStatusSteps
                status={detalhe._status}
                solicitacao={detalhe}
                isStudent
              />
            ) : null
          }
          extras={[
            {
              rotulo: 'Pagamento',
              valor:
                detalhe.estado_pagamento === 'pago' ? 'Confirmado' : 'Pendente',
            },
          ]}
        >
          {detalhe.can_delete && detalhe._status === 'entregue' && (
            <div className="flex justify-end">
              <Button
                variant="destructive"
                size="sm"
                onClick={() => handleDelete(detalhe)}
              >
                Apagar pedido
              </Button>
            </div>
          )}
        </PedidoDialog>
      )}
    </div>
  );
}