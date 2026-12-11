import { Head, Link, router } from '@inertiajs/react';
import { ClipboardCheck, FileText, Search } from 'lucide-react';
import { useState } from 'react';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { EmptyState } from '@/components/empty-state';
import TablePagination from '@/components/table-pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import { Field, FieldGroup, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import {
  Select,
  SelectContent,
  SelectGroup,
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
  temas as temasRoute,
  trabalhos as trabalhosRoute,
} from '@/routes/tenant/dashboard/pap';
import { setMobileHeader } from '@/utils/mobile-header';
import { urlGrupoPap } from '@/utils/pap-group-routes';

const FILAS = [
  { value: 'a-tratar', label: 'A tratar' },
  { value: 'aguarda-aluno', label: 'A aguardar aluno' },
  { value: 'concluidos', label: 'Concluídos' },
  { value: 'todos', label: 'Todos' },
];

function badgeVariant(status) {
  const normalizado = status?.toLocaleLowerCase('pt-PT') ?? '';

  if (normalizado.includes('aprovado')) {
    return 'success';
  }

  if (normalizado.includes('reprovado')) {
    return 'destructive';
  }

  if (normalizado.includes('correção')) {
    return 'outline';
  }

  return 'secondary';
}

function formatarData(data) {
  if (!data) {
    return '—';
  }

  const dataValida = new Date(data);

  return Number.isNaN(dataValida.getTime())
    ? '—'
    : new Intl.DateTimeFormat('pt-PT', {
        dateStyle: 'short',
        timeStyle: 'short',
      }).format(dataValida);
}

export default function FilasPap({
  tipo,
  items,
  instituicoes = [],
  cursosFiltro = [],
  anosLectivos = [],
  filaOptions = FILAS,
  statusOptions = [],
  filters = {},
  can = {},
}) {
  const isTemas = tipo === 'temas';
  const titulo = isTemas ? 'Temas PAP' : 'Trabalhos PAP';
  const Route = isTemas ? temasRoute : trabalhosRoute;
  const Icon = isTemas ? ClipboardCheck : FileText;
  const rows = items?.data ?? [];
  const [search, setSearch] = useState(filters.search ?? '');

  setMobileHeader({ title: titulo, backUrl: mobileHeaderParent().url });

  const urlDaPagina = (nextFilters = {}) =>
    Route.url({
      query: Object.fromEntries(
        Object.entries(nextFilters).filter(
          ([, value]) => value !== undefined && value !== null && value !== '',
        ),
      ),
    });

  const visitar = (nextFilters, options = {}) => {
    router.get(
      urlDaPagina(nextFilters),
      {},
      {
        preserveScroll: true,
        preserveState: true,
        replace: true,
        only: ['items', 'filters'],
        ...options,
      },
    );
  };

  const alterarFiltro = (chave, valor, adicionais = {}) => {
    visitar({
      ...filters,
      ...adicionais,
      [chave]: valor,
      page: 1,
    });
  };

  const submeterPesquisa = (event) => {
    event.preventDefault();
    visitar({ ...filters, search, page: 1 });
  };

  const mudarPagina = (page) => {
    visitar({ ...filters, page });
  };

  const alterarFila = (fila) =>
    urlDaPagina({ ...filters, fila, status: 'todos', page: 1 });
  const urlDoModulo = (route) =>
    route.url({ query: { ...filters, status: 'todos', page: 1 } });

  const abrirGrupo = (item) =>
    urlGrupoPap(
      isTemas ? 'tema' : 'trabalho',
      item.routeContext,
      item.routeParams,
    );

  return (
    <div className="mx-auto flex w-full max-w-7xl flex-col gap-5 p-4 md:p-6">
      <Head title={titulo} />

      <Card className="gap-0">
        <CardHeader className="border-b">
          <div className="flex items-start gap-3">
            <Icon
              className="mt-1 size-5 shrink-0 text-primary"
              aria-hidden="true"
            />
            <div className="min-w-0">
              <CardTitle>{titulo}</CardTitle>
              <CardDescription className="mt-1">
                {isTemas
                  ? 'Acompanha as propostas de tema e identifica a próxima pessoa responsável pela análise.'
                  : 'Acompanha as versões submetidas e separa as revisões pendentes das entregas e dos resultados.'}
              </CardDescription>
            </div>
          </div>
        </CardHeader>

        <CardContent className="flex flex-col gap-5 p-4">
          <nav aria-label="Módulos PAP" className="flex flex-wrap gap-2">
            <Button asChild size="sm" variant={isTemas ? 'default' : 'outline'}>
              <Link href={urlDoModulo(temasRoute)}>Temas</Link>
            </Button>
            <Button
              asChild
              size="sm"
              variant={!isTemas ? 'default' : 'outline'}
            >
              <Link href={urlDoModulo(trabalhosRoute)}>Trabalhos</Link>
            </Button>
          </nav>

          <nav aria-label="Filas PAP" className="flex flex-wrap gap-2">
            {filaOptions.map((fila) => (
              <Button
                key={fila.value}
                asChild
                size="sm"
                variant={filters.fila === fila.value ? 'secondary' : 'ghost'}
              >
                <Link href={alterarFila(fila.value)}>{fila.label}</Link>
              </Button>
            ))}
          </nav>

          <form onSubmit={submeterPesquisa}>
            <FieldGroup className="grid gap-3 md:grid-cols-2 xl:grid-cols-5">
              <Field>
                <FieldLabel htmlFor="pap-search">Pesquisar</FieldLabel>
                <Input
                  id="pap-search"
                  value={search}
                  onChange={(event) => setSearch(event.target.value)}
                  placeholder={
                    isTemas ? 'Grupo ou tema' : 'Grupo, tema ou ficheiro'
                  }
                />
              </Field>

              {can.selecionarInstituicao && (
                <Field>
                  <FieldLabel htmlFor="pap-instituicao">Instituição</FieldLabel>
                  <Select
                    value={filters.instituicao_id || ''}
                    onValueChange={(value) =>
                      alterarFiltro('instituicao_id', value, {
                        curso_id: 'todos',
                      })
                    }
                  >
                    <SelectTrigger id="pap-instituicao" className="w-full">
                      <SelectValue placeholder="Instituição" />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectGroup>
                        {can.selecionarTodasInstituicoes && (
                          <SelectItem value="todas">
                            Todas as instituições
                          </SelectItem>
                        )}
                        {instituicoes.map((instituicao) => (
                          <SelectItem
                            key={instituicao.id}
                            value={String(instituicao.id)}
                          >
                            {instituicao.nome}
                          </SelectItem>
                        ))}
                      </SelectGroup>
                    </SelectContent>
                  </Select>
                </Field>
              )}

              {cursosFiltro.length > 0 && (
                <Field>
                  <FieldLabel htmlFor="pap-curso">Curso</FieldLabel>
                  <Select
                    value={filters.curso_id || 'todos'}
                    onValueChange={(value) => alterarFiltro('curso_id', value)}
                  >
                    <SelectTrigger id="pap-curso" className="w-full">
                      <SelectValue placeholder="Todos os cursos" />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectGroup>
                        <SelectItem value="todos">Todos os cursos</SelectItem>
                        {cursosFiltro.map((curso) => (
                          <SelectItem key={curso.id} value={String(curso.id)}>
                            {curso.nome}
                          </SelectItem>
                        ))}
                      </SelectGroup>
                    </SelectContent>
                  </Select>
                </Field>
              )}

              {can.selecionarAnoLectivo && (
                <Field>
                  <FieldLabel htmlFor="pap-ano-lectivo">Ano lectivo</FieldLabel>
                  <Select
                    value={filters.ano_lectivo_id || 'todos'}
                    onValueChange={(value) =>
                      alterarFiltro('ano_lectivo_id', value)
                    }
                  >
                    <SelectTrigger id="pap-ano-lectivo" className="w-full">
                      <SelectValue placeholder="Todos os anos lectivos" />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectGroup>
                        <SelectItem value="todos">
                          Todos os anos lectivos
                        </SelectItem>
                        {anosLectivos.map((ano) => (
                          <SelectItem key={ano.id} value={String(ano.id)}>
                            {ano.nome}
                          </SelectItem>
                        ))}
                      </SelectGroup>
                    </SelectContent>
                  </Select>
                </Field>
              )}

              <Field>
                <FieldLabel htmlFor="pap-status">Estado</FieldLabel>
                <Select
                  value={filters.status || 'todos'}
                  onValueChange={(value) => alterarFiltro('status', value)}
                >
                  <SelectTrigger id="pap-status" className="w-full">
                    <SelectValue placeholder="Todos os estados" />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectGroup>
                      <SelectItem value="todos">Todos os estados</SelectItem>
                      {statusOptions.map((status) => (
                        <SelectItem key={status.value} value={status.value}>
                          {status.label}
                        </SelectItem>
                      ))}
                    </SelectGroup>
                  </SelectContent>
                </Select>
              </Field>
            </FieldGroup>

            <div className="mt-3 flex justify-end">
              <Button type="submit" size="sm">
                <Search data-icon="inline-start" />
                Pesquisar
              </Button>
            </div>
          </form>

          <Card className="gap-0">
            <CardHeader className="border-b py-3">
              <CardTitle className="text-sm">
                {filaOptions.find((fila) => fila.value === filters.fila)
                  ?.label ?? 'A tratar'}
              </CardTitle>
              <CardDescription>
                {items?.total ?? 0} registos encontrados
              </CardDescription>
            </CardHeader>

            {rows.length === 0 ? (
              <EmptyState
                icon={Icon}
                title="Nenhum registo encontrado"
                description="Não há itens para esta fila e para os filtros seleccionados."
                variant="table"
              />
            ) : (
              <CardContent className="p-0">
                <Table>
                  <TableHeader>
                    <TableRow className="bg-muted/72">
                      <TableHead className="min-w-44 px-4">Grupo PAP</TableHead>
                      <TableHead className="min-w-52 px-4">
                        {isTemas ? 'Tema' : 'Versão submetida'}
                      </TableHead>
                      <TableHead className="min-w-44 px-4">
                        Curso e turma
                      </TableHead>
                      <TableHead className="min-w-36 px-4">Tutor</TableHead>
                      <TableHead className="min-w-44 px-4">Estado</TableHead>
                      <TableHead className="min-w-36 px-4">
                        Actualizado
                      </TableHead>
                      <TableHead className="min-w-24 px-4 text-right">
                        Acção
                      </TableHead>
                    </TableRow>
                  </TableHeader>
                  <TableBody>
                    {rows.map((item) => (
                      <TableRow key={item.id}>
                        <TableCell className="px-4">
                          <div className="font-medium">{item.nome_grupo}</div>
                          <div className="text-muted-foreground">
                            {item.instituicao ?? 'Instituição não indicada'}
                          </div>
                        </TableCell>
                        <TableCell className="max-w-72 px-4">
                          <div
                            className="truncate"
                            title={isTemas ? item.tema : item.versao}
                          >
                            {isTemas
                              ? item.tema || 'Tema não definido'
                              : item.versao
                                ? `Versão ${item.numero_versao ?? ''} · ${item.versao}`
                                : 'A aguardar primeira entrega'}
                          </div>
                        </TableCell>
                        <TableCell className="px-4">
                          <div>{item.curso ?? '—'}</div>
                          <div className="text-muted-foreground">
                            {[item.classe, item.turno, item.turma]
                              .filter(Boolean)
                              .join(' · ') || 'Turma não indicada'}
                          </div>
                        </TableCell>
                        <TableCell className="px-4">
                          {item.tutor || 'Sem tutor atribuído'}
                        </TableCell>
                        <TableCell className="px-4">
                          <Badge variant={badgeVariant(item.status)}>
                            {item.status}
                          </Badge>
                        </TableCell>
                        <TableCell className="px-4">
                          {formatarData(item.actualizado_em)}
                        </TableCell>
                        <TableCell className="px-4 text-right">
                          <Link
                            href={abrirGrupo(item)}
                            className="font-medium text-primary underline-offset-4 hover:underline"
                          >
                            Abrir
                          </Link>
                        </TableCell>
                      </TableRow>
                    ))}
                  </TableBody>
                </Table>
                <TablePagination
                  pagination={items}
                  onPageChange={mudarPagina}
                />
              </CardContent>
            )}
          </Card>
        </CardContent>
      </Card>
    </div>
  );
}
