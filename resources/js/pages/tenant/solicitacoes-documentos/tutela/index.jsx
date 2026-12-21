import { Head, usePage } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { useMemo, useState } from 'react';

import { EmptyState } from '@/components/empty-state';
import DocumentosHeader from '@/components/solicitacoes-documentos/header';
import PedidoDialog from '@/components/solicitacoes-documentos/pedido-dialog';
import TablePagination from '@/components/table-pagination';
import { TableSearch } from '@/components/table-search';
import { Button } from '@/components/ui/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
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
import { resolveSolicitacaoStatusTutela } from '@/utils/solicitacao-documento-status';

const POR_PAGINA = 10;

// Os pedidos dos colégios são acompanhados pela tutela a partir da emissão.
const ESTADOS = {
  por_emitir: {
    label: 'Por emitir',
    marcador: 'bg-amber-500',
    texto: 'text-amber-700',
    mensagem: 'Este pedido aguarda a emissão do documento.',
  },
  emitido: {
    label: 'Emitido',
    marcador: 'bg-blue-500',
    texto: 'text-blue-700',
    mensagem: 'Documento emitido. O colégio vai recolhê-lo.',
  },
  concluido: {
    label: 'Recebido pelo colégio',
    marcador: 'bg-emerald-500',
    texto: 'text-emerald-700',
    mensagem: 'O colégio já recebeu o documento.',
  },
  devolvido: {
    label: 'Devolvido',
    marcador: 'bg-slate-400',
    texto: 'text-slate-600',
    mensagem: 'Este pedido foi devolvido ao colégio.',
  },
  outro: {
    label: 'Em tratamento',
    marcador: 'bg-slate-400',
    texto: 'text-slate-600',
    mensagem: 'Este pedido está a ser tratado.',
  },
};

const ESTADO_POR_STATUS = {
  solicitado_tutela: 'por_emitir',
  emitido: 'emitido',
  recebido_colegio: 'concluido',
  disponivel: 'concluido',
  entregue: 'concluido',
  devolvido: 'devolvido',
};

const ORDEM = ['por_emitir', 'emitido', 'concluido', 'devolvido', 'outro'];
const PRINCIPAIS = ['por_emitir', 'emitido', 'concluido'];

const PASSOS = [
  'Pedido recebido',
  'Documento emitido',
  'Recebido pelo colégio',
];
const PASSOS_FEITOS = {
  por_emitir: 1,
  emitido: 2,
  concluido: 3,
  devolvido: 1,
  outro: 1,
};

const estadoDe = (solicitacao) =>
  ESTADO_POR_STATUS[resolveSolicitacaoStatusTutela(solicitacao)] ?? 'outro';

const timestamp = (solicitacao) =>
  Date.parse(solicitacao.created_at_iso ?? '') || 0;

function Estado({ estado }) {
  const info = ESTADOS[estado];

  return (
    <span className={`inline-flex items-center gap-1.5 text-sm ${info.texto}`}>
      <span className={`size-2 shrink-0 ${info.marcador}`} />
      {info.label}
    </span>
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

export default function TutelaSolicitacoesDocumentosPage() {
  const {
    solicitacoes_tuteladas = [],
    cursos_tutelados_filtro = [],
    navegacao_documentos = [],
  } = usePage().props;

  const [pedidoDetalhe, setPedidoDetalhe] = useState(null);
  const [pagina, setPagina] = useState(1);
  const [pesquisa, setPesquisa] = useState('');
  const [filtros, setFiltros] = useState({
    pesquisa: '',
    estado: 'todos',
    colegio: 'todos',
    curso: 'todos',
  });

  const atualizarFiltros = (alteracao) => {
    setFiltros((actuais) => ({ ...actuais, ...alteracao }));
    setPagina(1);
  };

  const nomesCursos = useMemo(
    () =>
      new Map(
        cursos_tutelados_filtro.map((curso) => [String(curso.id), curso.nome]),
      ),
    [cursos_tutelados_filtro],
  );

  const nomeCurso = (solicitacao) =>
    solicitacao.curso_nome ||
    nomesCursos.get(String(solicitacao.curso_tutelado_shared_id)) ||
    '—';

  const pedidos = useMemo(
    () =>
      [...solicitacoes_tuteladas].sort(
        (a, b) =>
          ORDEM.indexOf(estadoDe(a)) - ORDEM.indexOf(estadoDe(b)) ||
          timestamp(b) - timestamp(a),
      ),
    [solicitacoes_tuteladas],
  );

  const contagem = pedidos.reduce((acc, pedido) => {
    const estado = estadoDe(pedido);
    acc[estado] = (acc[estado] ?? 0) + 1;

    return acc;
  }, {});

  const colegios = [
    ...new Set(pedidos.map((pedido) => pedido.origem).filter(Boolean)),
  ].sort((a, b) => a.localeCompare(b));

  const cursos = [
    ...new Set(pedidos.map(nomeCurso).filter((nome) => nome !== '—')),
  ].sort((a, b) => a.localeCompare(b));

  const termo = filtros.pesquisa.trim().toLowerCase();
  const filtrados = pedidos.filter((pedido) => {
    if (filtros.estado !== 'todos' && estadoDe(pedido) !== filtros.estado) {
      return false;
    }

    if (filtros.colegio !== 'todos' && pedido.origem !== filtros.colegio) {
      return false;
    }

    if (filtros.curso !== 'todos' && nomeCurso(pedido) !== filtros.curso) {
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
    filtros.estado !== 'todos' ||
    filtros.colegio !== 'todos' ||
    filtros.curso !== 'todos' ||
    Boolean(termo);

  const totalPaginas = Math.max(1, Math.ceil(filtrados.length / POR_PAGINA));
  const paginaActual = Math.min(pagina, totalPaginas);
  const visiveis = filtrados.slice(
    (paginaActual - 1) * POR_PAGINA,
    paginaActual * POR_PAGINA,
  );

  const estadoDetalhe = pedidoDetalhe ? estadoDe(pedidoDetalhe) : null;

  return (
    <div className="mx-auto w-full max-w-6xl space-y-4 p-4 md:p-6">
      <Head title="Solicitações da tutela" />

      <DocumentosHeader
        title="Pedidos da tutela"
        description="Consulte os pedidos dos colégios tutelados e acompanhe a emissão."
        links={navegacao_documentos}
      />

      <Card className="gap-0">
        <CardHeader className="flex flex-col gap-1 border-b">
          <div className="flex flex-col gap-1">
            <CardTitle>Pedidos dos colégios</CardTitle>
            <CardDescription>
              Documentos pedidos pelos colégios tutelados ao instituto.
            </CardDescription>
          </div>
        </CardHeader>

        <CardContent className="p-0!">
          {pedidos.length === 0 ? (
            <EmptyState
              variant="table"
              title="Ainda não há pedidos"
              description="Quando um colégio pedir um documento, aparece aqui."
            />
          ) : (
            <>
              <div className="flex flex-wrap items-center gap-2 border-b bg-muted/30 px-4 py-3">
                {colegios.length > 1 && (
                  <Select
                    value={filtros.colegio}
                    onValueChange={(colegio) => atualizarFiltros({ colegio })}
                  >
                    <SelectTrigger className="w-56">
                      <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem value="todos">Todos os colégios</SelectItem>
                      {colegios.map((colegio) => (
                        <SelectItem key={colegio} value={colegio}>
                          {colegio}
                        </SelectItem>
                      ))}
                    </SelectContent>
                  </Select>
                )}

                {cursos.length > 1 && (
                  <Select
                    value={filtros.curso}
                    onValueChange={(curso) => atualizarFiltros({ curso })}
                  >
                    <SelectTrigger className="w-56">
                      <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem value="todos">Todos os cursos</SelectItem>
                      {cursos.map((curso) => (
                        <SelectItem key={curso} value={curso}>
                          {curso}
                        </SelectItem>
                      ))}
                    </SelectContent>
                  </Select>
                )}

                <div className="ml-auto flex w-full flex-col gap-2 sm:w-auto sm:flex-row">
                  <Select
                    value={filtros.estado}
                    onValueChange={(estado) => atualizarFiltros({ estado })}
                  >
                    <SelectTrigger className="w-full sm:w-48">
                      <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem value="todos">Todos os estados</SelectItem>
                      {ORDEM.filter(
                        (estado) =>
                          PRINCIPAIS.includes(estado) || contagem[estado] > 0,
                      ).map((estado) => (
                        <SelectItem key={estado} value={estado}>
                          {ESTADOS[estado].label} ({contagem[estado] ?? 0})
                        </SelectItem>
                      ))}
                    </SelectContent>
                  </Select>

                  <div className="w-full sm:w-64">
                    <TableSearch
                      value={pesquisa}
                      onChange={setPesquisa}
                      onSubmit={() =>
                        atualizarFiltros({ pesquisa: pesquisa.trim() })
                      }
                      placeholder="Pesquisar..."
                      bare
                    />
                  </div>
                </div>
              </div>

              {filtrados.length === 0 ? (
                <EmptyState
                  variant="table"
                  title="Nenhum pedido encontrado"
                  description={
                    filtrosAtivos
                      ? 'Tente ajustar a pesquisa ou os filtros.'
                      : 'Os pedidos aparecerão aqui.'
                  }
                />
              ) : (
                <Table>
                  <TableHeader>
                    <TableRow className="bg-muted/72">
                      <TableHead className="px-4">Aluno</TableHead>
                      <TableHead>Documento</TableHead>
                      <TableHead>Colégio / Curso</TableHead>
                      <TableHead>Estado</TableHead>
                      <TableHead>Pedido em</TableHead>
                      <TableHead className="px-4 text-right">Acções</TableHead>
                    </TableRow>
                  </TableHeader>

                  <TableBody>
                    {visiveis.map((pedido) => (
                      <TableRow
                        key={pedido.id}
                        className="hover:cursor-pointer"
                        onClick={() => setPedidoDetalhe(pedido)}
                      >
                        <TableCell className="max-w-52 px-4">
                          <p className="truncate font-medium">
                            {pedido.aluno ?? 'Aluno'}
                          </p>
                          <p className="text-xs text-muted-foreground">
                            {pedido.numero_estudante ?? '—'}
                          </p>
                        </TableCell>

                        <TableCell>
                          <p className="font-medium">{pedido.tipo_label}</p>
                          <p className="text-xs text-muted-foreground">
                            {pedido.numero_processo ?? 'Processo a gerar'}
                          </p>
                        </TableCell>

                        <TableCell className="max-w-56">
                          <p className="truncate">
                            {pedido.origem ?? 'Própria instituição'}
                          </p>
                          <p className="truncate text-xs text-muted-foreground">
                            {nomeCurso(pedido)}
                          </p>
                        </TableCell>

                        <TableCell>
                          <Estado estado={estadoDe(pedido)} />
                        </TableCell>

                        <TableCell className="text-muted-foreground">
                          {pedido.created_at ?? '—'}
                        </TableCell>

                        <TableCell className="px-4 text-right">
                          <Button
                            type="button"
                            variant="outline"
                            size="xs"
                            className="text-[10px]"
                            onClick={(e) => {
                              e.stopPropagation();
                              setPedidoDetalhe(pedido);
                            }}
                          >
                            Ver pedido
                          </Button>
                        </TableCell>
                      </TableRow>
                    ))}
                  </TableBody>
                </Table>
              )}

              <TablePagination
                pagination={{
                  current_page: paginaActual,
                  last_page: totalPaginas,
                }}
                onPageChange={setPagina}
              />
            </>
          )}
        </CardContent>
      </Card>

      {pedidoDetalhe && (
        <PedidoDialog
          pedido={pedidoDetalhe}
          onClose={() => setPedidoDetalhe(null)}
          estado={<Estado estado={estadoDetalhe} />}
          nota={ESTADOS[estadoDetalhe].mensagem}
          passos={<Passos estado={estadoDetalhe} />}
          instituicao={pedidoDetalhe.origem ?? 'Própria instituição'}
          instituicaoLabel="Colégio"
          curso={nomeCurso(pedidoDetalhe)}
          mostrarCursoVazio
          className="sm:max-w-xl"
          extras={[
            { rotulo: 'Emitido em', valor: pedidoDetalhe.data_emissao },
            {
              rotulo: 'Motivo da devolução',
              valor: pedidoDetalhe.motivo_devolucao_tutela,
              largo: true,
            },
          ]}
        >
          {pedidoDetalhe.pdf_url && (
            <Button
              asChild
              size="sm"
              variant="outline"
              className="w-fit gap-1"
            >
              <a
                href={pedidoDetalhe.pdf_url}
                target="_blank"
                rel="noreferrer"
              >
                <Download className="size-3.5" />
                Descarregar PDF
              </a>
            </Button>
          )}
        </PedidoDialog>
      )}
    </div>
  );
}
