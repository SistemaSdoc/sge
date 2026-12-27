import { Head, router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { index as auditoriaIndex } from '@/actions/App/Http/Controllers/Tenant/AuditoriaController';
import { EmptyState } from '@/components/empty-state';
import TablePagination from '@/components/table-pagination';
import { Button } from '@/components/ui/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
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
import { index as dashboardIndex } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';

const fieldLabels = {
  nome: 'Nome',
  bi: 'Bilhete de identidade',
  email: 'Email',
  telefone: 'Telefone',
  roles: 'Funções',
  permissions: 'Permissões directas',
  campos_pessoais_alterados: 'Campos pessoais alterados',
  turma_id: 'Turma',
  nota_teste: 'Nota de teste',
  ano_lectivo_id: 'Ano letivo',
  aluno_id: 'Aluno',
  turma_atual_id: 'Turma anterior',
  turma_nova_id: 'Nova turma',
  is_historico: 'Histórico académico',
  accao: 'Operação',
  data_inicio: 'Início',
  data_limite: 'Data limite',
  prazo_prorrogado_ate: 'Prazo prorrogado até',
  prazo_reenvio_ate: 'Prazo para reenvio até',
  versao: 'Versão',
  fora_prazo: 'Submissão fora do prazo',
  deleted: 'Remoção',
  password: 'Palavra-passe',
  mac: 'MAC',
  nota_prova_professor: 'NPP',
  nota_prova_trimestral: 'NPT',
  media_trimestral: 'Média trimestral',
  media_final: 'Média final',
  faltas: 'Faltas',
  situacao_trimestral: 'Situação trimestral',
  situacao_anual: 'Situação anual',
  data: 'Data da aula',
  tipo: 'Tipo de aula',
  titulo: 'Título',
  conteudo_previsto: 'Conteúdo previsto',
  sumario: 'Sumário',
  tpc: 'TPC',
  observacoes: 'Observações',
  hora_inicio: 'Hora de início',
  hora_fim: 'Hora de fim',
  estado: 'Estado',
  publicado_em: 'Publicado em',
  periodo: 'Período',
  motivo: 'Motivo',
  operacao_id: 'Identificador da operação',
  decisoes_ids: 'Decisões registadas',
  decisao_origem_id: 'Decisão original',
  decisao_reversao_id: 'Decisão de reversão',
  turma_aluno_id: 'Inscrição do aluno',
  turma_disciplina_professor_id: 'Disciplina da turma',
  observacao: 'Observação',
  prazo_edicao_ate: 'Prazo de edição até',
  status: 'Estado da pauta',
  estado_pauta: 'Estado da pauta',
};

const cleanQuery = (values) =>
  Object.fromEntries(
    Object.entries(values).filter(([, value]) => value !== ''),
  );

const formatValue = (value) => {
  if (Array.isArray(value)) {
    return value.length > 0
      ? value.map((item) => fieldLabels[item] ?? item).join(', ')
      : 'Nenhum';
  }

  if (value === null || value === undefined || value === '') {
    return '—';
  }

  return String(value);
};

const formatChange = (field, change) => {
  if (change?.alterada) {
    return `${fieldLabels[field] ?? field}: alterada`;
  }

  return `${fieldLabels[field] ?? field}: ${formatValue(change?.before)} → ${formatValue(change?.after)}`;
};

const formatDate = (date) =>
  new Intl.DateTimeFormat('pt-PT', {
    dateStyle: 'short',
    timeStyle: 'short',
  }).format(new Date(date));

export default function Index({
  events,
  actions,
  categories,
  filters: initialFilters,
}) {
  const [filters, setFilters] = useState(initialFilters);
  const searchTimeout = useRef(null);

  useEffect(() => {
    return () => window.clearTimeout(searchTimeout.current);
  }, []);

  const applyFilters = (nextFilters) => {
    router.get(auditoriaIndex().url, cleanQuery(nextFilters), {
      preserveScroll: true,
      preserveState: true,
      replace: true,
    });
  };

  const clearScheduledSearch = () => {
    window.clearTimeout(searchTimeout.current);
  };

  const clearFilters = () => {
    const emptyFilters = {
      search: '',
      category: '',
      action: '',
      date_from: '',
      date_to: '',
    };

    clearScheduledSearch();
    setFilters(emptyFilters);
    applyFilters(emptyFilters);
  };

  const changePage = (page) => {
    clearScheduledSearch();
    router.get(
      auditoriaIndex().url,
      cleanQuery({ ...filters, page: String(page) }),
      { preserveScroll: true, preserveState: true },
    );
  };

  const updateFilter = (field, value) => {
    const nextFilters = { ...filters, [field]: value };
    setFilters(nextFilters);

    clearScheduledSearch();

    if (field === 'search') {
      searchTimeout.current = window.setTimeout(
        () => applyFilters(nextFilters),
        350,
      );

      return;
    }

    applyFilters(nextFilters);
  };

  const updateCategory = (value) => {
    const nextFilters = {
      ...filters,
      category: value === 'todas' ? '' : value,
      action: '',
    };

    clearScheduledSearch();
    setFilters(nextFilters);
    applyFilters(nextFilters);
  };

  const updateAction = (value) => {
    const nextFilters = {
      ...filters,
      action: value === 'todas' ? '' : value,
    };

    clearScheduledSearch();
    setFilters(nextFilters);
    applyFilters(nextFilters);
  };

  const filteredActions = actions.filter(
    (action) => !filters.category || action.category === filters.category,
  );

  setMobileHeader({
    title: 'Auditoria',
    backUrl: dashboardIndex().url,
  });

  return (
    <>
      <Head title="Auditoria" />

      <div className="mx-auto w-full max-w-7xl space-y-4 p-4 sm:p-6">
        <Card>
          <CardHeader>
            <CardTitle>Auditoria</CardTitle>
            <CardDescription>
              Consulte quem realizou cada ação, o que foi alterado e quando. Os
              filtros atualizam os registos automaticamente.
            </CardDescription>
          </CardHeader>

          <CardContent>
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
              <div className="flex flex-col gap-1.5">
                <Label htmlFor="audit-category">Categoria</Label>
                <Select
                  value={filters.category || 'todas'}
                  onValueChange={updateCategory}
                >
                  <SelectTrigger id="audit-category" className="w-full">
                    <SelectValue placeholder="Todas as categorias" />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="todas">Todas as categorias</SelectItem>
                    {categories.map((category) => (
                      <SelectItem key={category.value} value={category.value}>
                        {category.label}
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              </div>

              <div className="flex flex-col gap-1.5">
                <Label htmlFor="audit-action">Ação</Label>
                <Select
                  value={filters.action || 'todas'}
                  onValueChange={updateAction}
                >
                  <SelectTrigger id="audit-action" className="w-full">
                    <SelectValue
                      placeholder={
                        filters.category
                          ? 'Todas as ações da categoria'
                          : 'Todas as ações'
                      }
                    />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="todas">
                      {filters.category
                        ? 'Todas as ações da categoria'
                        : 'Todas as ações'}
                    </SelectItem>
                    {filteredActions.map((action) => (
                      <SelectItem key={action.value} value={action.value}>
                        {action.label}
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              </div>

              <div className="flex flex-col gap-1.5">
                <Label htmlFor="audit-search">Utilizador ou registo</Label>
                <Input
                  id="audit-search"
                  type="search"
                  value={filters.search}
                  onChange={(event) =>
                    updateFilter('search', event.target.value)
                  }
                  placeholder="Nome ou email"
                />
              </div>

              <div className="flex flex-col gap-1.5">
                <Label htmlFor="audit-date-from">De</Label>
                <Input
                  id="audit-date-from"
                  type="date"
                  value={filters.date_from}
                  max={filters.date_to || undefined}
                  onChange={(event) =>
                    updateFilter('date_from', event.target.value)
                  }
                />
              </div>

              <div className="flex flex-col gap-1.5">
                <Label htmlFor="audit-date-to">Até</Label>
                <Input
                  id="audit-date-to"
                  type="date"
                  value={filters.date_to}
                  min={filters.date_from || undefined}
                  onChange={(event) =>
                    updateFilter('date_to', event.target.value)
                  }
                />
              </div>

              <div className="flex items-end gap-2">
                <Button
                  type="button"
                  variant="outline"
                  className="w-full"
                  onClick={clearFilters}
                >
                  Limpar filtros
                </Button>
              </div>
            </div>
          </CardContent>
        </Card>

        <Card className="gap-0">
          <CardHeader className="border-b border-foreground/10">
            <CardTitle>Registos ({events.total})</CardTitle>
          </CardHeader>

          <CardContent className="p-0">
            {events.data.length === 0 ? (
              <EmptyState
                variant="table"
                title="Sem registos de auditoria"
                description="Ainda não existem registos de auditoria que correspondam a estes filtros."
              />
            ) : (
              <Table className="min-w-[850px]">
                <TableHeader>
                  <TableRow className="bg-muted/72">
                    <TableHead className="min-w-36 px-4">Data e hora</TableHead>
                    <TableHead className="min-w-44 px-4">Quem</TableHead>
                    <TableHead className="min-w-36 px-4">Ação</TableHead>
                    <TableHead className="min-w-36 px-4">Registo</TableHead>
                    <TableHead className="min-w-64 px-4">Detalhes</TableHead>
                    <TableHead className="min-w-28 px-4">IP</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {events.data.map((event) => (
                    <TableRow key={event.id} className="align-top">
                      <TableCell className="px-4">
                        {formatDate(event.occurred_at)}
                      </TableCell>
                      <TableCell className="px-4 whitespace-normal">
                        <div className="font-medium">
                          {event.actor_name ?? 'Utilizador desconhecido'}
                        </div>
                        {event.actor_email && (
                          <div className="text-xs text-muted-foreground">
                            {event.actor_email}
                          </div>
                        )}
                      </TableCell>
                      <TableCell className="px-4 whitespace-normal">
                        {event.action_label}
                      </TableCell>
                      <TableCell className="px-4 whitespace-normal">
                        {event.subject_label ?? '—'}
                      </TableCell>
                      <TableCell className="max-w-sm px-4 whitespace-normal">
                        {Object.entries(event.changes).length === 0 ? (
                          '—'
                        ) : (
                          <ul className="space-y-1 text-xs text-muted-foreground">
                            {Object.entries(event.changes).map(
                              ([field, change]) => (
                                <li key={field}>
                                  {formatChange(field, change)}
                                </li>
                              ),
                            )}
                          </ul>
                        )}
                      </TableCell>
                      <TableCell className="px-4 text-xs text-muted-foreground">
                        {event.ip_address ?? '—'}
                      </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            )}
          </CardContent>

          {events.last_page > 1 && (
            <TablePagination pagination={events} onPageChange={changePage} />
          )}
        </Card>
      </div>
    </>
  );
}
