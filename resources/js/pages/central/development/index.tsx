import { Head, router } from '@inertiajs/react';
import { ArrowUpRight, Bug, ShieldAlert } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { index as developerErrorsIndex } from '@/actions/App/Http/Controllers/Central/DeveloperToolsController';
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
import { dashboard } from '@/routes/central';
import { setMobileHeader } from '@/utils/mobile-header';

type ErrorEvent = {
  id: string;
  severity: string;
  exception_class: string;
  message: string;
  status_code: number;
  tenant_id: string | null;
  tenant_name: string | null;
  route_name: string | null;
  method: string | null;
  source_file: string | null;
  source_line: number | null;
  environment: string;
  occurred_at: string;
};

type Filters = {
  tenant: string;
  search: string;
  status_code: string;
  date_from: string;
  date_to: string;
};

type TenantOption = {
  id: string;
  label: string;
};

type PaginatedEvents = {
  data: ErrorEvent[];
  total: number;
  current_page: number;
  last_page: number;
};

const cleanQuery = (values: Record<string, string>) =>
  Object.fromEntries(
    Object.entries(values).filter(([, value]) => value !== ''),
  );

const formatDate = (date: string) =>
  new Intl.DateTimeFormat('pt-PT', {
    dateStyle: 'short',
    timeStyle: 'short',
  }).format(new Date(date));

export default function Index({
  errorEvents,
  logViewerUrl,
  tenants,
  statusCodes,
  filters: initialFilters,
  retentionDays,
}: {
  errorEvents: PaginatedEvents;
  logViewerUrl: string;
  tenants: TenantOption[];
  statusCodes: number[];
  filters: Filters;
  retentionDays: number;
}) {
  const [filters, setFilters] = useState(initialFilters);
  const searchTimeout = useRef<number | undefined>(undefined);

  useEffect(() => {
    return () => window.clearTimeout(searchTimeout.current);
  }, []);

  const applyFilters = (nextFilters: Filters) => {
    router.get(developerErrorsIndex().url, cleanQuery(nextFilters), {
      preserveScroll: true,
      preserveState: true,
      replace: true,
    });
  };

  const updateFilter = (field: keyof Filters, value: string) => {
    const nextFilters = { ...filters, [field]: value };
    setFilters(nextFilters);
    window.clearTimeout(searchTimeout.current);

    if (field === 'search') {
      searchTimeout.current = window.setTimeout(
        () => applyFilters(nextFilters),
        350,
      );

      return;
    }

    applyFilters(nextFilters);
  };

  const changePage = (page: number) => {
    window.clearTimeout(searchTimeout.current);
    router.get(
      developerErrorsIndex().url,
      cleanQuery({ ...filters, page: String(page) }),
      { preserveScroll: true, preserveState: true },
    );
  };

  setMobileHeader({
    title: 'Diagnóstico',
    backUrl: dashboard().url,
  });

  return (
    <>
      <Head title="Diagnóstico do sistema" />

      <div className="mx-auto w-full max-w-[1600px] space-y-4 p-4 sm:p-6">
        <Card>
          <CardHeader>
            <div className="flex items-start gap-3">
              <div className="flex size-10 shrink-0 items-center justify-center border border-foreground/10 bg-muted">
                <Bug aria-hidden="true" className="size-5 text-primary" />
              </div>
              <div className="space-y-1">
                <CardTitle>Diagnóstico do sistema</CardTitle>
                <CardDescription>
                  Consulte os erros de servidor e identifique o contexto de cada
                  ocorrência.
                </CardDescription>
              </div>
            </div>
          </CardHeader>
          <CardContent>
            <div className="flex flex-col gap-3 border border-amber-500/30 bg-amber-500/5 p-4 sm:flex-row sm:items-start">
              <ShieldAlert className="mt-0.5 size-4 shrink-0 text-amber-600" />
              <p className="text-xs/relaxed text-muted-foreground">
                Os registos podem conter dados técnicos sensíveis. O acesso é
                restrito a SuperAdmins e Desenvolvedores; a consola não permite
                apagar nem descarregar ficheiros de log.
              </p>
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardHeader className="gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div className="space-y-1">
              <CardTitle>Erros registados ({errorEvents.total})</CardTitle>
              <CardDescription>
                Erros de servidor capturados nos últimos {retentionDays} dias.
                Mensagens sensíveis são ocultadas; use o Log Viewer para
                analisar o stack trace completo.
              </CardDescription>
            </div>
            <Button
              asChild
              variant="outline"
              className="w-full shrink-0 sm:w-auto"
            >
              <a href={logViewerUrl}>
                Abrir visualizador de logs
                <ArrowUpRight />
              </a>
            </Button>
          </CardHeader>
          <CardContent className="space-y-4">
            <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-6">
              <div className="flex flex-col gap-1.5 xl:col-span-2">
                <Label htmlFor="error-search">Pesquisar erro</Label>
                <Input
                  id="error-search"
                  type="search"
                  value={filters.search}
                  onChange={(event) =>
                    updateFilter('search', event.target.value)
                  }
                  placeholder="Classe, mensagem, tenant ou rota"
                />
              </div>

              <div className="flex flex-col gap-1.5">
                <Label htmlFor="error-tenant">Tenant</Label>
                <Select
                  value={filters.tenant || 'todos'}
                  onValueChange={(value) =>
                    updateFilter('tenant', value === 'todos' ? '' : value)
                  }
                >
                  <SelectTrigger id="error-tenant" className="w-full">
                    <SelectValue placeholder="Todos os tenants" />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="todos">Todos os tenants</SelectItem>
                    {tenants.map((tenant) => (
                      <SelectItem key={tenant.id} value={tenant.id}>
                        {tenant.label}
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              </div>

              <div className="flex flex-col gap-1.5">
                <Label htmlFor="error-status">Código</Label>
                <Select
                  value={filters.status_code || 'todos'}
                  onValueChange={(value) =>
                    updateFilter('status_code', value === 'todos' ? '' : value)
                  }
                >
                  <SelectTrigger id="error-status" className="w-full">
                    <SelectValue placeholder="Todos os erros 5xx" />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="todos">Todos os erros 5xx</SelectItem>
                    {statusCodes.map((statusCode) => (
                      <SelectItem key={statusCode} value={String(statusCode)}>
                        {statusCode}
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              </div>

              <div className="flex flex-col gap-1.5">
                <Label htmlFor="error-date-from">De</Label>
                <Input
                  id="error-date-from"
                  type="date"
                  value={filters.date_from}
                  max={filters.date_to || undefined}
                  onChange={(event) =>
                    updateFilter('date_from', event.target.value)
                  }
                />
              </div>

              <div className="flex flex-col gap-1.5">
                <Label htmlFor="error-date-to">Até</Label>
                <Input
                  id="error-date-to"
                  type="date"
                  value={filters.date_to}
                  min={filters.date_from || undefined}
                  onChange={(event) =>
                    updateFilter('date_to', event.target.value)
                  }
                />
              </div>
            </div>

            {errorEvents.data.length === 0 ? (
              <EmptyState
                variant="table"
                title="Sem erros registados"
                description="Ainda não existem erros de servidor que correspondam a estes filtros."
              />
            ) : (
              <div className="overflow-x-auto">
                <Table className="min-w-[1100px]">
                  <TableHeader>
                    <TableRow className="bg-muted/72">
                      <TableHead className="min-w-36 px-4">Data/hora</TableHead>
                      <TableHead className="min-w-24 px-4">Código</TableHead>
                      <TableHead className="min-w-40 px-4">Tenant</TableHead>
                      <TableHead className="min-w-48 px-4">Exceção</TableHead>
                      <TableHead className="min-w-64 px-4">Mensagem</TableHead>
                      <TableHead className="min-w-40 px-4">Rota</TableHead>
                      <TableHead className="min-w-48 px-4">Origem</TableHead>
                    </TableRow>
                  </TableHeader>
                  <TableBody>
                    {errorEvents.data.map((event) => (
                      <TableRow key={event.id} className="align-top">
                        <TableCell className="px-4">
                          {formatDate(event.occurred_at)}
                          <div className="text-xs text-muted-foreground">
                            {event.environment}
                          </div>
                        </TableCell>
                        <TableCell className="px-4">
                          <Badge variant="destructive">
                            {event.status_code}
                          </Badge>
                        </TableCell>
                        <TableCell className="px-4 whitespace-normal">
                          {event.tenant_name ?? 'Central'}
                          {event.tenant_id && (
                            <div className="text-xs text-muted-foreground">
                              {event.tenant_id}
                            </div>
                          )}
                        </TableCell>
                        <TableCell className="px-4 whitespace-normal">
                          <div className="font-medium">
                            {event.exception_class}
                          </div>
                          {event.severity === 'critical' && (
                            <div className="text-xs font-medium text-destructive">
                              Crítico
                            </div>
                          )}
                        </TableCell>
                        <TableCell className="max-w-sm px-4 whitespace-normal">
                          {event.message}
                        </TableCell>
                        <TableCell className="px-4 whitespace-normal">
                          {event.method && `${event.method} `}
                          {event.route_name ?? '—'}
                        </TableCell>
                        <TableCell
                          className="max-w-64 px-4 text-xs whitespace-normal text-muted-foreground"
                          title={event.source_file ?? undefined}
                        >
                          {event.source_file?.split('/').pop() ?? '—'}
                          {event.source_line && `:${event.source_line}`}
                        </TableCell>
                      </TableRow>
                    ))}
                  </TableBody>
                </Table>
              </div>
            )}
          </CardContent>
          {errorEvents.last_page > 1 && (
            <TablePagination
              pagination={errorEvents}
              onPageChange={changePage}
            />
          )}
        </Card>
      </div>
    </>
  );
}
