import { Head, router } from '@inertiajs/react';
import {
  BarChart3,
  Building2,
  FileDown,
  FileSpreadsheet,
  GraduationCap,
  School,
  Users,
} from 'lucide-react';
import {
  Bar,
  BarChart,
  Cell,
  LabelList,
  Line,
  LineChart,
  Pie,
  PieChart,
  ResponsiveContainer,
  XAxis,
  YAxis,
} from 'recharts';

import { Button } from '@/components/ui/button';
import {
  Card,
  CardAction,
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

// Paleta dos gráficos do SGE
const COR = {
  azulEscuro: '#14315c',
  azul: '#00a6f4',
  laranja: '#f7941d',
  verde: '#00bc7d',
};
const fmt = (n) =>
  Number(n ?? 0)
    .toLocaleString('pt-PT')
    .replace(/\./g, ' ');
const pct = (a, b) => (b ? `${Math.round((a / b) * 100)}%` : '0%');
const tick = { fontSize: 12, fill: 'var(--muted-foreground)' };

function Painel({ titulo, descricao, children }) {
  return (
    <Card className="h-full break-inside-avoid">
      <CardHeader className="border-b">
        <CardTitle>{titulo}</CardTitle>
        {descricao && <CardDescription>{descricao}</CardDescription>}
      </CardHeader>
      <CardContent className="flex-1">{children}</CardContent>
    </Card>
  );
}

function Filtro({ label, valor, opcoes, onChange }) {
  return (
    <label className="flex items-center gap-2 text-xs text-muted-foreground">
      {label}
      <Select value={valor} onValueChange={onChange}>
        <SelectTrigger className="w-36 bg-card text-foreground focus-visible:border-foreground/30 focus-visible:ring-0">
          <SelectValue />
        </SelectTrigger>
        <SelectContent position="popper">
          {opcoes.map((o) => (
            <SelectItem key={o.value} value={o.value}>
              {o.label}
            </SelectItem>
          ))}
        </SelectContent>
      </Select>
    </label>
  );
}

function Legenda({ cor, children }) {
  return (
    <span className="flex items-center gap-2 text-xs text-muted-foreground">
      <span className="size-2" style={{ background: cor }} />
      {children}
    </span>
  );
}

function Rosca({ titulo, descricao, centro, itens }) {
  const soma = itens.reduce((t, i) => t + i.valor, 0);

  return (
    <Painel titulo={titulo} descricao={descricao}>
      <div className="relative">
        <ResponsiveContainer width="100%" height={170}>
          <PieChart>
            <Pie
              data={itens}
              dataKey="valor"
              innerRadius={58}
              outerRadius={80}
              startAngle={0}
              endAngle={-360}
              stroke="none"
              isAnimationActive={false}
            >
              {itens.map((i) => (
                <Cell key={i.nome} fill={i.cor} />
              ))}
            </Pie>
          </PieChart>
        </ResponsiveContainer>
        <div className="absolute inset-0 flex flex-col items-center justify-center">
          <span className="text-2xl font-semibold tabular-nums">
            {fmt(centro)}
          </span>
          <span className="text-xs text-muted-foreground">Total</span>
        </div>
      </div>

      <ul className="mt-4 flex flex-col gap-2 text-sm">
        {itens.map((i) => (
          <li key={i.nome} className="flex items-center gap-2">
            <span className="size-2" style={{ background: i.cor }} />
            <span className="flex-1 text-muted-foreground">{i.nome}</span>
            <span className="font-semibold tabular-nums">{fmt(i.valor)}</span>
            <span className="w-12 text-right text-muted-foreground tabular-nums">
              {pct(i.valor, soma)}
            </span>
          </li>
        ))}
      </ul>
    </Painel>
  );
}

/** Gera um CSV com separador ";" que o Excel abre directamente. */
function exportarExcel({ totais, provincias, classes, evolucao }) {
  const linhas = [
    ['Indicador', 'Valor'],
    ['Instituições públicas', totais.publicas],
    ['Instituições privadas', totais.privadas],
    ['Total de alunos', totais.alunos],
    ['Total de professores', totais.professores],
    [],
    ['Província', 'Alunos em públicas', 'Alunos em privadas'],
    ...provincias.map((p) => [p.nome, p.publicas, p.privadas]),
    [],
    ['Classe', 'Alunos'],
    ...classes.map((c) => [c.classe, c.alunos]),
    [],
    ['Ano lectivo', 'Alunos'],
    ...evolucao.map((e) => [e.ano, e.alunos]),
  ];
  const celula = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;
  const csv = linhas.map((l) => l.map(celula).join(';')).join('\r\n');
  const url = URL.createObjectURL(
    new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8' }),
  );
  const link = document.createElement('a');
  link.href = url;
  link.download = 'relatorio-estatistico-nacional.csv';
  link.click();
  URL.revokeObjectURL(url);
}

export default function RelatorioNacional({ dados, filtros, opcoes }) {
  const {
    totais,
    genero,
    evolucao,
    provincias,
    classes,
    reportaram,
    actualizado_em,
    ilustrativo,
  } = dados;
  const instituicoes = totais.publicas + totais.privadas;
  const maximo = Math.max(1, ...provincias.map((p) => p.publicas + p.privadas));

  const filtrar = (chave, valor) =>
    router.get(
      '/ministerio',
      { ...filtros, [chave]: valor },
      { preserveState: true, preserveScroll: true },
    );

  const indicadores = [
    ['Instituições', instituicoes, Building2],
    ['Escolas públicas', totais.publicas, School],
    ['Escolas privadas', totais.privadas, Building2],
    ['Total de alunos', totais.alunos, GraduationCap],
    ['Total de professores', totais.professores, Users],
  ];

  return (
    <>
      <Head title="Relatório Estatístico Nacional" />

      <div className="mx-auto flex w-full max-w-7xl flex-col gap-4 p-4 md:p-6">
        <div className="flex flex-wrap items-center justify-between gap-4">
          <div className="flex items-center gap-3">
            <div className="flex size-9 items-center justify-center bg-muted text-muted-foreground">
              <BarChart3 className="size-4" />
            </div>
            <div>
              <h1 className="font-heading text-lg font-medium">
                Relatório Estatístico Nacional
              </h1>
              <p className="text-xs text-muted-foreground">
                República de Angola · Ministério da Educação · dados
                consolidados de todas as instituições
              </p>
            </div>
          </div>
          <div className="ml-auto flex gap-2 print:hidden">
            <Button variant="outline" onClick={() => exportarExcel(dados)}>
              <FileSpreadsheet />
              Exportar Excel
            </Button>
            <Button onClick={() => window.print()}>
              <FileDown />
              Exportar PDF
            </Button>
          </div>
        </div>

        <div className="flex flex-wrap items-center justify-end gap-4 bg-card px-4 py-3 ring-1 ring-foreground/10">
          {ilustrativo && (
            <span className="mr-auto text-xs text-muted-foreground">
              Valores ilustrativos · pré-visualização do layout
            </span>
          )}
          <Filtro
            label="Ano lectivo"
            valor={filtros.ano}
            opcoes={opcoes.anos}
            onChange={(v) => filtrar('ano', v)}
          />
          <Filtro
            label="Província"
            valor={filtros.provincia}
            opcoes={opcoes.provincias}
            onChange={(v) => filtrar('provincia', v)}
          />
          <Filtro
            label="Tipo"
            valor={filtros.tipo}
            opcoes={opcoes.tipos}
            onChange={(v) => filtrar('tipo', v)}
          />
        </div>

        <div className="grid grid-cols-2 gap-4 lg:grid-cols-5">
          {indicadores.map(([label, valor, Icone]) => (
            <Card key={label} size="sm">
              <CardHeader>
                <CardDescription>{label}</CardDescription>
                <CardTitle className="text-2xl tabular-nums">
                  {fmt(valor)}
                </CardTitle>
                <CardAction>
                  <div className="flex size-9 items-center justify-center bg-muted text-muted-foreground">
                    <Icone className="size-4" />
                  </div>
                </CardAction>
              </CardHeader>
            </Card>
          ))}
        </div>

        <div className="grid grid-cols-1 gap-4 lg:grid-cols-3">
          <Rosca
            titulo="Instituições por natureza"
            descricao="Públicas e privadas"
            centro={instituicoes}
            itens={[
              { nome: 'Públicas', valor: totais.publicas, cor: COR.azulEscuro },
              { nome: 'Privadas', valor: totais.privadas, cor: COR.laranja },
            ]}
          />
          <Rosca
            titulo="Alunos por género"
            descricao="Distribuição dos matriculados"
            centro={totais.alunos}
            itens={[
              { nome: 'Feminino', valor: genero.feminino, cor: COR.azul },
              {
                nome: 'Masculino',
                valor: genero.masculino,
                cor: COR.azulEscuro,
              },
            ]}
          />
          <Painel
            titulo="Evolução de alunos"
            descricao="Em milhares, por ano lectivo"
          >
            <ResponsiveContainer width="100%" height={200}>
              <LineChart
                data={evolucao.map((e) => ({
                  ...e,
                  mil: Math.round(e.alunos / 1000),
                }))}
                margin={{ top: 24, left: 20, right: 20 }}
              >
                <XAxis dataKey="ano" tickLine={false} tick={tick} />
                <YAxis hide domain={[0, 'dataMax']} />
                <Line
                  dataKey="mil"
                  stroke={COR.azul}
                  strokeWidth={2}
                  dot={{ r: 4, fill: COR.azul }}
                  isAnimationActive={false}
                >
                  <LabelList
                    dataKey="mil"
                    position="top"
                    offset={10}
                    fontSize={12}
                    fontWeight={700}
                  />
                </Line>
              </LineChart>
            </ResponsiveContainer>
          </Painel>
        </div>

        <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
          <Painel titulo="Alunos por província" descricao="Público e privado">
            <div className="flex flex-col gap-3">
              {provincias.map((p) => {
                const total = p.publicas + p.privadas;
                return (
                  <div key={p.nome}>
                    <div className="mb-1 flex justify-between text-sm">
                      <span>{p.nome}</span>
                      <span className="font-bold tabular-nums">
                        {fmt(total)}
                      </span>
                    </div>
                    <div
                      className="flex h-6 overflow-hidden"
                      style={{ width: `${(total / maximo) * 100}%` }}
                    >
                      <div
                        style={{ flex: p.publicas, background: COR.azulEscuro }}
                      />
                      <div
                        style={{ flex: p.privadas, background: COR.laranja }}
                      />
                    </div>
                  </div>
                );
              })}
              <div className="flex gap-4">
                <Legenda cor={COR.azulEscuro}>Públicas</Legenda>
                <Legenda cor={COR.laranja}>Privadas</Legenda>
              </div>
            </div>
          </Painel>

          <Painel titulo="Alunos por classe" descricao="Em milhares">
            <ResponsiveContainer width="100%" height={300}>
              <BarChart
                data={classes.map((c) => ({ ...c, mil: c.alunos / 1000 }))}
                margin={{ top: 24 }}
              >
                <XAxis dataKey="classe" tickLine={false} tick={tick} />
                <Bar
                  dataKey="mil"
                  fill={COR.azulEscuro}
                  maxBarSize={36}
                  isAnimationActive={false}
                >
                  <LabelList
                    dataKey="mil"
                    position="top"
                    fontSize={12}
                    fontWeight={600}
                    formatter={(v) => v.toFixed(1).replace('.', ',')}
                  />
                </Bar>
              </BarChart>
            </ResponsiveContainer>
          </Painel>
        </div>

        <div className="flex flex-wrap justify-between gap-2 text-xs text-muted-foreground">
          <span>
            {reportaram} de {instituicoes} instituições reportaram · última
            actualização: {actualizado_em}
          </span>
          <span>Emitido pelo SGE</span>
        </div>
      </div>
    </>
  );
}
