import { Head, router } from '@inertiajs/react';
import {
  BarChart3,
  Building2,
  CircleCheck,
  CircleX,
  School,
  UserMinus,
  Search,
  Users,
} from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import {
  Bar,
  BarChart,
  CartesianGrid,
  Cell,
  Legend,
  Pie,
  PieChart,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from 'recharts';

import {
  Card,
  CardAction,
  CardContent,
  CardDescription,
  CardFooter,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import {
  InputGroup,
  InputGroupAddon,
  InputGroupButton,
  InputGroupInput,
} from '@/components/ui/input-group';
import {
  Pagination,
  PaginationContent,
  PaginationItem,
  PaginationNext,
  PaginationPrevious,
} from '@/components/ui/pagination';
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

const INTERVALO_MS = 15000;
const PROPS = ['totais', 'por_ano'];
const POR_PAGINA = 10;

// Paleta dos gráficos do SGE
const SGE = {
  azulEscuro: '#14315c',
  azul: '#00a6f4',
  laranja: '#f7941d',
  verde: '#00bc7d',
};

const COR = {
  publicas: SGE.azulEscuro,
  privadas: SGE.laranja,
  rapazes: SGE.azulEscuro,
  raparigas: SGE.azul,
  aprovados: SGE.verde,
  reprovados: SGE.laranja,
  desistentes: SGE.azulEscuro,
};

const fmt = (n) => Number(n ?? 0).toLocaleString('pt-AO');
const pct = (a, b) =>
  b ? `${((a / b) * 100).toFixed(1).replace('.', ',')}%` : '—';

// Mesmo visual do TooltipContent do SGE: fundo foreground, texto background, sem cantos
const tooltipProps = {
  cursor: false,
  formatter: (v) => fmt(v),
  wrapperStyle: { zIndex: 10 },
  contentStyle: {
    borderRadius: 0,
    border: 'none',
    background: 'var(--foreground)',
    padding: '6px 12px',
    fontSize: 12,
  },
  labelStyle: { color: 'var(--background)', fontWeight: 500 },
  itemStyle: { color: 'var(--background)', padding: 0 },
};

const tick = { fontSize: 12, fill: 'var(--muted-foreground)' };
const legendProps = {
  verticalAlign: 'bottom',
  iconType: 'square',
  iconSize: 8,
  wrapperStyle: { fontSize: 12 },
};

/** Pede ao servidor só as props indicadas, de X em X milissegundos. */
function useTempoReal(only, ms) {
  const [ligado, setLigado] = useState(true);
  const [atualizadoEm, setAtualizadoEm] = useState(() => new Date());
  const emCurso = useRef(false);

  useEffect(() => {
    const actualizar = () => {
      if (document.hidden || emCurso.current) return;
      emCurso.current = true;
      router.reload({
        only,
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
          setLigado(true);
          setAtualizadoEm(new Date());
        },
        onFinish: () => {
          emCurso.current = false;
          if (!navigator.onLine) setLigado(false);
        },
      });
    };

    const id = setInterval(actualizar, ms);
    const aoPerder = () => setLigado(false);
    window.addEventListener('online', actualizar);
    window.addEventListener('offline', aoPerder);

    return () => {
      clearInterval(id);
      window.removeEventListener('online', actualizar);
      window.removeEventListener('offline', aoPerder);
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [ms]);

  return { ligado, atualizadoEm };
}

function StatCard({ icon: Icon, label, valor, descricao }) {
  return (
    <Card size="sm">
      <CardHeader>
        <CardDescription>{label}</CardDescription>
        <CardTitle className="text-2xl tabular-nums">{valor}</CardTitle>
        {Icon && (
          <CardAction>
            <div className="flex size-9 items-center justify-center bg-muted text-muted-foreground">
              <Icon className="size-4" />
            </div>
          </CardAction>
        )}
        {descricao && (
          <p className="col-span-full text-xs text-muted-foreground">
            {descricao}
          </p>
        )}
      </CardHeader>
    </Card>
  );
}

/** Painel de gráfico construído com o Card do SGE. */
function Painel({ titulo, descricao, className = '', children }) {
  return (
    <Card className={`h-full ${className}`}>
      <CardHeader className="border-b">
        <CardTitle>{titulo}</CardTitle>
        {descricao && <CardDescription>{descricao}</CardDescription>}
      </CardHeader>
      <CardContent className="flex-1">{children}</CardContent>
    </Card>
  );
}

function Vazio({ texto }) {
  return (
    <p className="py-16 text-center text-xs text-muted-foreground">{texto}</p>
  );
}

/** Rosca ao estilo do SGE: total ao centro e legenda com valor e percentagem. */
function Rosca({ dados }) {
  const total = dados.reduce((soma, d) => soma + Number(d.value ?? 0), 0);
  // Sem dados, mostra um anel neutro
  const fatias = total
    ? dados
    : [{ name: 'Sem dados', value: 1, cor: 'var(--muted)' }];

  return (
    <div className="flex flex-col gap-4">
      <div className="relative">
        <ResponsiveContainer width="100%" height={170}>
          <PieChart>
            <Pie
              data={fatias}
              dataKey="value"
              nameKey="name"
              innerRadius={58}
              outerRadius={80}
              startAngle={0}
              endAngle={-360}
              stroke="none"
            >
              {fatias.map((d) => (
                <Cell key={d.name} fill={d.cor} />
              ))}
            </Pie>
            {total > 0 && <Tooltip {...tooltipProps} />}
          </PieChart>
        </ResponsiveContainer>

        <div className="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
          <span className="text-2xl font-semibold tabular-nums">
            {fmt(total)}
          </span>
          <span className="text-xs text-muted-foreground">Total</span>
        </div>
      </div>

      <ul className="flex flex-col gap-2 text-sm">
        {dados.map((d) => (
          <li key={d.name} className="flex items-center gap-2">
            <span className="size-2 shrink-0" style={{ background: d.cor }} />
            <span className="flex-1 truncate text-muted-foreground">
              {d.name}
            </span>
            <span className="font-semibold tabular-nums">{fmt(d.value)}</span>
            <span className="w-14 text-right text-muted-foreground tabular-nums">
              {total ? pct(d.value, total) : '0%'}
            </span>
          </li>
        ))}
      </ul>
    </div>
  );
}

/** Rodapé com a mesma estrutura do TablePagination do SGE. */
function Paginacao({ pagina, ultima, onPageChange }) {
  const isFirst = pagina === 1;
  const isLast = pagina === ultima;

  return (
    <CardFooter className="justify-between border-t py-4">
      <span className="text-muted-foreground">
        Página <span className="font-bold text-secondary">{pagina}</span> de{' '}
        <span className="font-bold text-secondary">{ultima}</span>
      </span>

      <Pagination className="w-auto">
        <PaginationContent>
          <PaginationItem>
            <PaginationPrevious
              onClick={() => !isFirst && onPageChange(pagina - 1)}
              className={isFirst ? 'pointer-events-none opacity-50' : ''}
            />
          </PaginationItem>
          <PaginationItem>
            <PaginationNext
              onClick={() => !isLast && onPageChange(pagina + 1)}
              className={isLast ? 'pointer-events-none opacity-50' : ''}
            />
          </PaginationItem>
        </PaginationContent>
      </Pagination>
    </CardFooter>
  );
}

export default function Estatisticas({ totais, por_ano = [] }) {
  const { ligado, atualizadoEm } = useTempoReal(PROPS, INTERVALO_MS);

  // Por omissão, o ano mais recente
  const [anoId, setAnoId] = useState(null);
  const maisRecente = por_ano.length ? por_ano[por_ano.length - 1].id : null;

  useEffect(() => {
    if (anoId !== null && !por_ano.some((a) => String(a.id) === String(anoId)))
      setAnoId(null);
  }, [por_ano, anoId]);

  const idActivo = anoId ?? maisRecente;
  const ano = useMemo(
    () => por_ano.find((a) => String(a.id) === String(idActivo)) ?? null,
    [por_ano, idActivo],
  );

  const total = ano?.total ?? 0;
  const aprovados = ano?.aprovados ?? 0;
  const reprovados = ano?.reprovados ?? 0;
  const desistentes = ano?.desistentes ?? 0;

  // Filtros e paginação da tabela
  const [pesquisa, setPesquisa] = useState('');
  const [aprovacao, setAprovacao] = useState('todos');
  const [pagina, setPagina] = useState(1);

  const linhas = por_ano.filter((a) => {
    const taxa = a.total ? a.aprovados / a.total : 0;
    return (
      String(a.ano).toLowerCase().includes(pesquisa.trim().toLowerCase()) &&
      (aprovacao === 'todos' ||
        (aprovacao === 'alta' ? taxa >= 0.5 : taxa < 0.5))
    );
  });
  const ultima = Math.max(1, Math.ceil(linhas.length / POR_PAGINA));
  const actual = Math.min(pagina, ultima);
  const visiveis = linhas.slice((actual - 1) * POR_PAGINA, actual * POR_PAGINA);

  return (
    <>
      <Head title="Painel geral" />

      <div className="mx-auto flex w-full max-w-7xl flex-col gap-4 p-4 md:p-6">
        {/* Cabeçalho */}
        <div className="flex flex-wrap items-center justify-between gap-4">
          <div className="flex items-center gap-3">
            <div className="flex size-9 items-center justify-center bg-muted text-muted-foreground">
              <BarChart3 className="size-4" />
            </div>
            <div>
              <h1 className="font-heading text-lg font-medium">Painel geral</h1>
              <p className="text-xs text-muted-foreground">
                Dados consolidados de todas as instituições
              </p>
            </div>
          </div>

          <div className="ml-auto flex flex-wrap items-center justify-end gap-4">
            <div className="flex items-center gap-2 text-xs text-muted-foreground">
              <span
                className={`size-2 rounded-full motion-reduce:animate-none ${
                  ligado ? 'animate-pulse bg-green-600' : 'bg-orange-600'
                }`}
              />
              {ligado
                ? `Em tempo real · actualizado às ${atualizadoEm.toLocaleTimeString('pt-PT')}`
                : 'Sem ligação · a mostrar últimos dados'}
            </div>

            <label className="flex items-center gap-2 text-xs text-muted-foreground">
              Ano lectivo
              <Select
                value={String(idActivo ?? '')}
                onValueChange={setAnoId}
                disabled={por_ano.length === 0}
              >
                <SelectTrigger
                  className="w-32 bg-card text-foreground focus-visible:border-foreground/30 focus-visible:ring-0"
                  aria-label="Ano lectivo"
                >
                  <SelectValue placeholder="Sem anos" />
                </SelectTrigger>
                <SelectContent position="popper" align="end">
                  {por_ano.map((a) => (
                    <SelectItem key={a.id} value={String(a.id)}>
                      {a.ano}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </label>
          </div>
        </div>

        {/* KPIs */}
        <div className="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
          <StatCard
            icon={School}
            label="Escolas públicas"
            valor={fmt(totais.instituicoes_publicas)}
          />
          <StatCard
            icon={Building2}
            label="Escolas privadas"
            valor={fmt(totais.instituicoes_privadas)}
          />
          <StatCard
            icon={Users}
            label="Alunos matriculados"
            valor={fmt(total)}
            descricao={`${fmt(ano?.rapazes)} rapazes · ${fmt(ano?.raparigas)} raparigas`}
          />
          <StatCard
            icon={CircleCheck}
            label="Aprovados"
            valor={fmt(aprovados)}
            descricao={`${pct(aprovados, total)} dos matriculados`}
          />
          <StatCard
            icon={CircleX}
            label="Reprovados"
            valor={fmt(reprovados)}
            descricao={`${pct(reprovados, total)} dos matriculados`}
          />
          <StatCard
            icon={UserMinus}
            label="Desistentes"
            valor={fmt(desistentes)}
            descricao={`${pct(desistentes, total)} dos matriculados`}
          />
        </div>

        {/* Linha 1 de gráficos */}
        <div className="grid grid-cols-1 gap-4 lg:grid-cols-3">
          <Painel
            titulo="Escolas públicas e privadas"
            descricao="Total de instituições registadas"
          >
            <Rosca
              dados={[
                {
                  name: 'Públicas',
                  value: totais.instituicoes_publicas,
                  cor: COR.publicas,
                },
                {
                  name: 'Privadas',
                  value: totais.instituicoes_privadas,
                  cor: COR.privadas,
                },
              ]}
            />
          </Painel>

          <Painel
            className="lg:col-span-2"
            titulo="Alunos matriculados"
            descricao="Por ano lectivo e género"
          >
            {por_ano.length === 0 ? (
              <Vazio texto="Sem matrículas registadas." />
            ) : (
              <ResponsiveContainer width="100%" height={260}>
                <BarChart data={por_ano} barGap={2}>
                  <CartesianGrid vertical={false} stroke="var(--border)" />
                  <XAxis
                    dataKey="ano"
                    tickLine={false}
                    axisLine={false}
                    tick={tick}
                  />
                  <YAxis
                    tickLine={false}
                    axisLine={false}
                    width={40}
                    tick={tick}
                  />
                  <Tooltip {...tooltipProps} />
                  <Legend {...legendProps} />
                  <Bar
                    dataKey="rapazes"
                    name="Rapazes"
                    fill={COR.rapazes}
                    maxBarSize={22}
                  />
                  <Bar
                    dataKey="raparigas"
                    name="Raparigas"
                    fill={COR.raparigas}
                    maxBarSize={22}
                  />
                </BarChart>
              </ResponsiveContainer>
            )}
          </Painel>
        </div>

        {/* Linha 2 de gráficos */}
        <div className="grid grid-cols-1 gap-4 lg:grid-cols-3">
          <Painel
            titulo="Resultado final"
            descricao={ano ? `Ano lectivo ${ano.ano}` : 'Sem ano seleccionado'}
          >
            <Rosca
              dados={[
                { name: 'Aprovados', value: aprovados, cor: COR.aprovados },
                { name: 'Reprovados', value: reprovados, cor: COR.reprovados },
                {
                  name: 'Desistentes',
                  value: desistentes,
                  cor: COR.desistentes,
                },
              ]}
            />
          </Painel>

          <Painel
            className="lg:col-span-2"
            titulo="Evolução dos resultados"
            descricao="Aprovados, reprovados e desistentes por ano"
          >
            {por_ano.length === 0 ? (
              <Vazio texto="Sem resultados registados." />
            ) : (
              <ResponsiveContainer
                width="100%"
                height={Math.max(280, por_ano.length * 40 + 60)}
              >
                <BarChart data={por_ano} layout="vertical">
                  <CartesianGrid horizontal={false} stroke="var(--border)" />
                  <XAxis
                    type="number"
                    tickLine={false}
                    axisLine={false}
                    tick={tick}
                  />
                  <YAxis
                    type="category"
                    dataKey="ano"
                    tickLine={false}
                    axisLine={false}
                    width={72}
                    tick={tick}
                  />
                  <Tooltip {...tooltipProps} />
                  <Legend {...legendProps} />
                  <Bar
                    dataKey="aprovados"
                    name="Aprovados"
                    stackId="r"
                    fill={COR.aprovados}
                    maxBarSize={22}
                  />
                  <Bar
                    dataKey="reprovados"
                    name="Reprovados"
                    stackId="r"
                    fill={COR.reprovados}
                    maxBarSize={22}
                  />
                  <Bar
                    dataKey="desistentes"
                    name="Desistentes"
                    stackId="r"
                    fill={COR.desistentes}
                    maxBarSize={22}
                  />
                </BarChart>
              </ResponsiveContainer>
            )}
          </Painel>
        </div>

        {/* Tabela: cabeçalho, filtros, linhas e paginação */}
        <Card className="gap-0 py-0">
          <CardHeader className="border-b py-4">
            <CardTitle>Resumo por ano lectivo</CardTitle>
            <CardDescription>Lista de resultados por ano</CardDescription>
          </CardHeader>

          <div className="flex flex-wrap items-center justify-end gap-3 border-b bg-muted/30 px-4 py-3">
            <InputGroup className="w-full bg-card sm:w-80">
              <InputGroupInput
                value={pesquisa}
                onChange={(e) => {
                  setPesquisa(e.target.value);
                  setPagina(1);
                }}
                placeholder="Pesquisar..."
                aria-label="Pesquisar ano lectivo"
              />
              <InputGroupAddon align="inline-end" className="border-l">
                <InputGroupButton size="icon-xs" aria-label="Pesquisar">
                  <Search />
                </InputGroupButton>
              </InputGroupAddon>
            </InputGroup>

            <Select
              value={aprovacao}
              onValueChange={(valor) => {
                setAprovacao(valor);
                setPagina(1);
              }}
            >
              <SelectTrigger
                className="w-full bg-card focus-visible:border-foreground/30 focus-visible:ring-0 sm:w-52"
                aria-label="Filtrar por aprovação"
              >
                <SelectValue />
              </SelectTrigger>
              <SelectContent position="popper" align="end">
                <SelectItem value="todos">Todos</SelectItem>
                <SelectItem value="alta">Aprovação de 50% ou mais</SelectItem>
                <SelectItem value="baixa">Aprovação abaixo de 50%</SelectItem>
              </SelectContent>
            </Select>
          </div>

          <CardContent className="px-0">
            <Table>
              <TableHeader className="bg-muted/50">
                <TableRow>
                  <TableHead className="pl-4">Ano</TableHead>
                  <TableHead className="text-center">Rapazes</TableHead>
                  <TableHead className="text-center">Raparigas</TableHead>
                  <TableHead className="text-center">Total</TableHead>
                  <TableHead className="text-center">Aprovados</TableHead>
                  <TableHead className="text-center">Reprovados</TableHead>
                  <TableHead className="text-center">Desistentes</TableHead>
                  <TableHead className="pr-4 text-right">Aprovação</TableHead>
                </TableRow>
              </TableHeader>

              <TableBody>
                {visiveis.length === 0 && (
                  <TableRow>
                    <TableCell
                      colSpan={8}
                      className="py-8 text-center text-muted-foreground"
                    >
                      Sem resultados.
                    </TableCell>
                  </TableRow>
                )}

                {visiveis.map((a) => (
                  <TableRow key={a.id}>
                    <TableCell className="py-3 pl-4 font-medium">
                      {a.ano}
                    </TableCell>
                    <TableCell className="text-center tabular-nums">
                      {fmt(a.rapazes)}
                    </TableCell>
                    <TableCell className="text-center tabular-nums">
                      {fmt(a.raparigas)}
                    </TableCell>
                    <TableCell className="text-center tabular-nums">
                      {fmt(a.total)}
                    </TableCell>
                    <TableCell className="text-center tabular-nums">
                      {fmt(a.aprovados)}
                    </TableCell>
                    <TableCell className="text-center tabular-nums">
                      {fmt(a.reprovados)}
                    </TableCell>
                    <TableCell className="text-center tabular-nums">
                      {fmt(a.desistentes)}
                    </TableCell>
                    <TableCell className="pr-4 text-right tabular-nums">
                      {pct(a.aprovados, a.total)}
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </CardContent>

          <Paginacao pagina={actual} ultima={ultima} onPageChange={setPagina} />
        </Card>
      </div>
    </>
  );
}
