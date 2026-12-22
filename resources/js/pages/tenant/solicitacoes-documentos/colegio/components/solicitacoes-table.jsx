import { Download, LayersIcon, Printer } from 'lucide-react';

import { EmptyState } from '@/components/empty-state';
import { TableSearch } from '@/components/table-search';
import { Button } from '@/components/ui/button';
import {
  Card,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table';
import {
  resolveSolicitacaoStatusColegio,
} from '@/utils/solicitacao-documento-status';

import { BotaoAccao } from './botao-accao';
import { EstadoBadge } from './estado-badge';

export function ColegioSolicitacoesTable({
  solicitacoes = [],
  filtradas = [],
  visiveis = [],
  pendentesParaTutela = 0,
  filtrosAtivos = false,
  pesquisa = '',
  dataPedido = '',
  paginaActual = 1,
  totalPaginas = 1,
  rotuloEstado,
  accoesDe,
  onEnviarTodos,
  onPesquisaChange,
  onPesquisaSubmit,
  onDataPedidoChange,
  onPageChange,
  onVerDetalhes,
  onAbrirImpressao,
}) {
  return (
    <Card className="gap-0">
      <CardHeader className="flex flex-col gap-3 border-b sm:flex-row sm:items-center sm:justify-between">
        <div className="flex flex-col gap-1">
          <CardTitle>Pedidos ({filtradas.length})</CardTitle>
          <CardDescription>
            Acompanhe cada pedido, do aluno até ao levantamento.
          </CardDescription>
        </div>

        {pendentesParaTutela > 0 && (
          <Button type="button" size="sm" onClick={onEnviarTodos}>
            {`Enviar aprovados e pagos (${pendentesParaTutela})`}
          </Button>
        )}
      </CardHeader>

      <TableSearch
        value={pesquisa}
        onChange={onPesquisaChange}
        onSubmit={onPesquisaSubmit}
        children={
          <Input
            type="date"
            value={dataPedido}
            onChange={(event) => onDataPedidoChange(event.target.value)}
            aria-label="Filtrar por data do pedido"
            className="w-full sm:w-40"
          />
        }
      />

      {filtradas.length === 0 ? (
        <EmptyState
          variant="table"
          icon={LayersIcon}
          title={
            solicitacoes.length === 0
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
              const status = resolveSolicitacaoStatusColegio(pedido);
              const accoes = accoesDe(pedido);

              return (
                <TableRow
                  key={pedido.id}
                  className="hover:cursor-pointer"
                  onClick={() => onVerDetalhes(pedido)}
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
                    <EstadoBadge status={status} rotuloEstado={rotuloEstado} />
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
                        onClick={() => onVerDetalhes(pedido)}
                      >
                        Ver detalhes
                      </Button>
                      {pedido.pode_imprimir && pedido.pdf_url && (
                        <>
                          <Button asChild size="xs" variant="outline" className="text-[10px]">
                            <a href={pedido.pdf_url} download>
                              <Download className="size-3" />
                              PDF
                            </a>
                          </Button>
                          <Button
                            type="button"
                            size="xs"
                            variant="outline"
                            className="text-[10px]"
                            onClick={() => onAbrirImpressao(pedido)}
                          >
                            <Printer className="size-3" />
                            Imprimir
                          </Button>
                        </>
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
          <span className="font-medium text-orange-500">{paginaActual}</span> de{' '}
          <span className="font-medium text-orange-500">{totalPaginas}</span>
        </span>

        <div className="flex gap-1">
          <Button
            type="button"
            variant="ghost"
            size="sm"
            disabled={paginaActual <= 1}
            onClick={() => onPageChange(paginaActual - 1)}
          >
            Anterior
          </Button>
          <Button
            type="button"
            variant="ghost"
            size="sm"
            disabled={paginaActual >= totalPaginas}
            onClick={() => onPageChange(paginaActual + 1)}
          >
            Próxima
          </Button>
        </div>
      </div>
    </Card>
  );
}
