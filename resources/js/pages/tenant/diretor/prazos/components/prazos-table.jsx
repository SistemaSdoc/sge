import { ChevronDownIcon, LayersIcon } from 'lucide-react';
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
import {
  Collapsible,
  CollapsibleContent,
  CollapsibleTrigger,
} from '@/components/ui/collapsible';

function agruparPorPeriodo(prazos, periodos) {
  const grupos = new Map();

  prazos.forEach((prazo) => {
    const periodo = prazo.periodo || 'Sem período';
    grupos.set(periodo, [...(grupos.get(periodo) ?? []), prazo]);
  });

  const ordemPeriodos = new Map(
    periodos.map((periodo, index) => [periodo.value, index]),
  );

  return [...grupos.entries()].sort(([periodoA], [periodoB]) => {
    const ordemA = ordemPeriodos.get(periodoA) ?? Number.MAX_SAFE_INTEGER;
    const ordemB = ordemPeriodos.get(periodoB) ?? Number.MAX_SAFE_INTEGER;

    return ordemA - ordemB || periodoA.localeCompare(periodoB, 'pt');
  });
}

export default function PrazosTable({
  prazos = [],
  periodos = [],
  pagination = {},
  onPageChange,
  onCreate,
}) {
  const totalCompletos = prazos.filter((prazo) => prazo.completo).length;
  const totalEmCurso = prazos.filter((prazo) => prazo.em_curso).length;
  const grupos = agruparPorPeriodo(prazos, periodos);

  const contarSubmissoesAvaliadas = (prazosDoPeriodo) =>
    prazosDoPeriodo.reduce(
      (total, prazo) => total + (prazo.submissoes_avaliadas?.length ?? 0),
      0,
    );

  return (
    <Card className="mx-auto w-full max-w-7xl gap-0">
      <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2 border-b py-3">
        <div className="min-w-0">
          <CardTitle className="text-base">Prazos criados</CardTitle>
          <CardDescription className="text-xs">
            Abra um período para consultar os prazos criados.
          </CardDescription>
        </div>

        <CardAction className="flex flex-wrap items-center gap-2">
          {totalCompletos > 0 && (
            <Badge variant="secondary" className="text-[10px]">
              {totalCompletos} completos
            </Badge>
          )}
          {totalEmCurso > 0 && (
            <Badge variant="outline" className="text-[10px]">
              {totalEmCurso} em curso
            </Badge>
          )}
          <Button onClick={onCreate} size="sm">
            Novo Prazo
          </Button>
        </CardAction>
      </CardHeader>

      <CardContent className="space-y-3 p-4">
        {grupos.length === 0 ? (
          <EmptyState
            variant="table"
            icon={LayersIcon}
            title="Nenhum prazo criado"
            description="Comece por criar o primeiro prazo de provas."
            action={{
              label: 'Criar prazo',
              onClick: onCreate,
              variant: 'outline',
            }}
          />
        ) : (
          <div className="space-y-3">
            {grupos.map(([periodo, prazosDoPeriodo]) => (
              <Collapsible key={periodo} defaultOpen>
                <div className="overflow-hidden rounded-none border">
                  <CollapsibleTrigger asChild>
                    <Button
                      type="button"
                      variant="ghost"
                      className="h-auto w-full justify-between rounded-none px-4 py-3 text-left hover:bg-muted/60"
                    >
                      <span className="flex items-center gap-3">
                        <span className="font-semibold">{periodo}</span>
                        <Badge variant="secondary">
                          {contarSubmissoesAvaliadas(prazosDoPeriodo)}{' '}
                          {contarSubmissoesAvaliadas(prazosDoPeriodo) === 1
                            ? 'submissão avaliada'
                            : 'submissões avaliadas'}
                        </Badge>
                      </span>
                      <ChevronDownIcon className="size-4 shrink-0 transition-transform [[data-state=open]_&]:rotate-180" />
                    </Button>
                  </CollapsibleTrigger>

                  <CollapsibleContent>
                    <div className="divide-y border-t">
                      {prazosDoPeriodo.map((prazo) => (
                        <div key={prazo.id} className="space-y-3 px-4 py-3">
                          <div className="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                            <div className="min-w-0">
                              <p className="font-medium">{prazo.titulo}</p>
                              <p className="text-xs text-muted-foreground">
                                Limite: {prazo.data_limite}
                                {(prazo.classe?.nome || prazo.abrangencia) &&
                                  ` · ${prazo.classe?.nome || prazo.abrangencia}`}
                              </p>
                            </div>
                            <div className="flex shrink-0 flex-wrap items-center gap-2">
                              <Badge
                                variant={
                                  prazo.completo ? 'secondary' : 'outline'
                                }
                              >
                                {prazo.status_label}
                              </Badge>
                              <Badge variant="secondary">
                                {prazo.total_submetidas}/{prazo.total_esperado}{' '}
                                submetidas
                              </Badge>
                            </div>
                          </div>

                          {prazo.submissoes_avaliadas?.length > 0 ? (
                            <div className="space-y-2 border-l pl-3">
                              {prazo.submissoes_avaliadas.map((submissao) => (
                                <div
                                  key={`${prazo.id}-${submissao.id}`}
                                  className="grid grid-cols-1 items-center gap-3 sm:grid-cols-[minmax(0,1fr)_auto_auto]"
                                >
                                  <div className="min-w-0">
                                    <p className="font-medium">
                                      {submissao.disciplinas?.length
                                        ? submissao.disciplinas.join(', ')
                                        : 'Disciplina não identificada'}
                                    </p>
                                    {(submissao.classe || submissao.turma) && (
                                      <p className="text-xs text-muted-foreground">
                                        {[submissao.classe, submissao.turma]
                                          .filter(Boolean)
                                          .join(' · ')}
                                      </p>
                                    )}
                                  </div>

                                  <Button
                                    size="sm"
                                    className="w-full bg-primary font-semibold text-primary-foreground hover:bg-primary/90 sm:w-auto"
                                    asChild
                                  >
                                    <a
                                      href={submissao.url_prova}
                                      target="_blank"
                                      rel="noreferrer"
                                    >
                                      Visualizar prova
                                    </a>
                                  </Button>
                                  <Button
                                    size="sm"
                                    className="w-full bg-primary font-semibold text-primary-foreground hover:bg-primary/90 sm:w-auto"
                                    asChild
                                  >
                                    <a
                                      href={submissao.url_chave}
                                      target="_blank"
                                      rel="noreferrer"
                                    >
                                      Visualizar chave
                                    </a>
                                  </Button>
                                </div>
                              ))}
                            </div>
                          ) : (
                            <p className="text-xs text-muted-foreground">
                              Não há submissões avaliadas neste prazo.
                            </p>
                          )}
                        </div>
                      ))}
                    </div>
                  </CollapsibleContent>
                </div>
              </Collapsible>
            ))}
          </div>
        )}
      </CardContent>

      {pagination && pagination.total > 0 && (
        <TablePagination pagination={pagination} onPageChange={onPageChange} />
      )}
    </Card>
  );
}
