import { Head, router, usePage } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import { toast } from 'sonner';

import { destroy } from '@/actions/App/Http/Controllers/Tenant/SolicitacaoDocumentoController';
import AlertError from '@/components/alert-error';
import RequestHistoryDrawer from '@/components/RequestHistoryDrawer';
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

const POR_PAGINA = 10;

const TIPOS_LABEL = {
  declaracao: 'Declaração Escolar sem Notas',
  historico: 'Histórico Académico',
  certificado: 'Certificado de Habilitações',
  declaracao_com_notas: 'Declaração Escolar com Notas',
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
    solicitacoes = [],
    ver = null,
    tipos = [],
    classes_disponiveis: classesDisponiveis = [],
    pode_certificado: podeCertificado = false,
    curso_atual: cursoAtual = null,
    turma_atual: turmaAtual = null,
    classe_atual: classeAtual = null,
    ano_lectivo_atual: anoLectivoAtual = null,
    bloqueios_tipo: bloqueiosTipo = {},
  } = usePage().props;

  const [errors, setErrors] = useState([]);
  const [novoAberto, setNovoAberto] = useState(false);
  const [chaveFormulario, setChaveFormulario] = useState(0);
  const [detalhe, setDetalhe] = useState(null);
  const [pesquisa, setPesquisa] = useState('');
  const [estado, setEstado] = useState('todos');
  const [pagina, setPagina] = useState(1);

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

  return (
    <div className="mx-auto w-full max-w-7xl space-y-4 p-4 md:p-6">
      <Head title="Os meus pedidos" />

      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 className="text-xl font-semibold sm:text-2xl">Os meus pedidos</h1>
        <div className="flex flex-wrap items-center gap-2">
          <RequestHistoryDrawer
            viewType="sent"
            items={ver === 'historico' ? solicitacoes : undefined}
            topAction
          />
        </div>
      </div>

      {errors.length > 0 && (
        <AlertError errors={errors} title="Erro ao gerir pedido" />
      )}

      <Card className="gap-0">
        <CardHeader className="flex flex-col gap-3 border-b sm:flex-row sm:items-center sm:justify-between">
          <div className="space-y-1">
            <CardTitle>Pedidos de documentos ({pedidos.length})</CardTitle>
            <CardDescription>
              Acompanhe o estado dos documentos que solicitou.
            </CardDescription>
          </div>
          <Button className="gap-1" onClick={abrirNovoPedido}>
            Adicionar pedido
          </Button>
        </CardHeader>

        <div className="flex flex-col gap-2 border-b bg-muted/40 p-3 sm:flex-row sm:items-center sm:justify-between">
          {estadosPresentes.length > 1 ? (
            <Select
              value={estado}
              onValueChange={(v) => {
                setEstado(v);
                setPagina(1);
              }}
            >
              <SelectTrigger className="w-full sm:w-48" aria-label="Estado">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="todos">Todos os estados</SelectItem>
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

          <div className="relative w-full sm:w-64">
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
          <div className="p-8 text-center">
            <p className="text-sm font-medium">
              {pedidos.length === 0
                ? 'Ainda não fez nenhum pedido'
                : 'Nenhum pedido corresponde aos filtros'}
            </p>
            {pedidos.length === 0 && (
              <Button
                variant="outline"
                size="sm"
                className="mt-3"
                onClick={abrirNovoPedido}
              >
                Fazer o primeiro pedido
              </Button>
            )}
          </div>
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
              setNovoAberto(false);
              toast.success(
                'Pedido enviado. Aguarde a análise da sua solicitação.',
              );
            }}
          />
        </DialogContent>
      </Dialog>

      <Dialog open={Boolean(detalhe)} onOpenChange={() => setDetalhe(null)}>
        <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
          {detalhe && (
            <>
              <DialogHeader>
                <DialogTitle>
                  {getTipoLabel(detalhe.tipo_documento)}
                </DialogTitle>
                <DialogDescription>
                  Processo {detalhe.numero_processo ?? 'a gerar'} · pedido em{' '}
                  {detalhe.created_at ?? '—'}
                </DialogDescription>
              </DialogHeader>

              <div className="space-y-4 text-sm [&_p]:[overflow-wrap:anywhere]">
                <EstadoBadge status={detalhe._status} />

                {detalhe._status === 'rejeitado' ? (
                  <p className="text-muted-foreground">Pedido rejeitado.</p>
                ) : (
                  <>
                    <SolicitacaoStatusSteps
                      status={detalhe._status}
                      solicitacao={detalhe}
                      isStudent
                    />
                    <p className="text-xs text-muted-foreground">
                      Pagamento:{' '}
                      {detalhe.estado_pagamento === 'pago'
                        ? 'Confirmado'
                        : 'Pendente'}
                    </p>
                  </>
                )}

                <div className="space-y-1">
                  <p>
                    <span className="font-medium">Motivo:</span>{' '}
                    {detalhe.motivo ?? '—'}
                  </p>
                  {detalhe.observacoes && (
                    <p>
                      <span className="font-medium">Observações:</span>{' '}
                      {detalhe.observacoes}
                    </p>
                  )}
                </div>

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
              </div>
            </>
          )}
        </DialogContent>
      </Dialog>
    </div>
  );
}
