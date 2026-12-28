import { router } from '@inertiajs/react';
import { LayersIcon } from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import {
  Card,
  CardAction,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import TablePagination from '@/components/table-pagination';
import { cn } from '@/lib/utils';

export default function SubmissoesCards({
  submissoes = [],
  totais = {},
  pagination = {},
  onPageChange,
  onViewPrazos,
  onCreate,
}) {
  const isEmpty = submissoes.length === 0;

  return (
    <Card className="mx-auto w-full max-w-7xl gap-0">
      <CardHeader className="flex flex-col gap-3 border-b md:flex-row md:items-center md:justify-between">
        <div className="min-w-0 md:flex-1">
          <CardTitle>Submissões</CardTitle>
          <CardDescription>
            {totais.total ?? 0}{' '}
            {totais.total === 1
              ? 'submissão registrada'
              : 'submissões registradas'}
          </CardDescription>
        </div>
        <CardAction className="flex flex-wrap items-center gap-2">
          {(totais.pendentes ?? 0) > 0 && (
            <Badge variant="outline" className="text-[10px]">
              {totais.pendentes} pendente
              {totais.pendentes === 1 ? '' : 's'}
            </Badge>
          )}
          {(totais.aprovadas ?? 0) > 0 && (
            <Badge variant="secondary" className="text-[10px]">
              ✓ {totais.aprovadas} aprovada
              {totais.aprovadas === 1 ? '' : 's'}
            </Badge>
          )}
          <Button
            variant="outline"
            onClick={onViewPrazos}
            className="w-full md:w-auto"
          >
            Ver prazos
          </Button>
          <Button onClick={onCreate} className="w-full md:w-auto">
            Novo Prazo
          </Button>
        </CardAction>
      </CardHeader>

      <CardContent className="p-4">
        {isEmpty ? (
          <EmptyState
            variant="table"
            icon={LayersIcon}
            title="Nenhuma submissão"
            description="Ainda não há provas submetidas para os prazos criados."
            action={{
              label: 'Criar prazo',
              onClick: onCreate,
              variant: 'outline',
            }}
          />
        ) : (
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            {submissoes.map((sub) => {
              const aprovada = sub.estado === 'aprovado';

              return (
                <button
                  key={sub.id}
                  type="button"
                  onClick={() =>
                    sub.urls?.ver_prazo && router.visit(sub.urls.ver_prazo)
                  }
                  className={cn(
                    'group flex flex-col gap-2 border bg-card p-4 text-left transition-colors',
                    'hover:border-foreground/30 hover:bg-muted/20',
                    'focus:outline-none focus-visible:ring-2 focus-visible:ring-foreground/20',
                    aprovada && 'bg-muted/15',
                  )}
                >
                  {/* Linha 1: título + estado */}
                  <div className="flex min-w-0 items-start justify-between gap-2">
                    <h3
                      className="truncate text-sm leading-tight font-semibold"
                      title={sub.prazo_titulo}
                    >
                      {sub.prazo_titulo}
                    </h3>
                    <Badge
                      variant={aprovada ? 'secondary' : 'outline'}
                      className="shrink-0 text-[10px]"
                    >
                      {sub.estado_label}
                    </Badge>
                  </div>

                  {/* Linha 2: professor · turma */}
                  <p className="truncate text-xs text-muted-foreground">
                    {sub.professor_nome}
                    {sub.turma_nome && sub.turma_nome !== '—' && (
                      <> · {sub.turma_nome}</>
                    )}
                  </p>

                  {/* Linha 3: data */}
                  <p className="text-[11px] text-muted-foreground">
                    {sub.data_submissao}
                  </p>
                </button>
              );
            })}
          </div>
        )}
      </CardContent>

      {pagination && pagination.total > 0 && (
        <TablePagination pagination={pagination} onPageChange={onPageChange} />
      )}
    </Card>
  );
}
