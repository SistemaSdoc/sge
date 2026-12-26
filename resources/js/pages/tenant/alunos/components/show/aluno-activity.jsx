import { useState } from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { ChevronDown, ChevronUp, GraduationCap } from 'lucide-react';

function valor(value) {
  if (value === null || value === undefined || value === '') {
    return '—';
  }

  return value;
}

function quadroHonra(value) {
  if (value === null || value === undefined || value === '') {
    return '—';
  }

  if (value === true || value === 1) {
    return 'Sim';
  }

  if (value === false || value === 0) {
    return 'Não';
  }

  return value;
}

function Detalhe({ label, value }) {
  return (
    <div className="space-y-1">
      <p className="text-xs text-muted-foreground">{label}</p>
      <p className="text-sm font-medium">{valor(value)}</p>
    </div>
  );
}

export function AlunoActivity({ aluno }) {
  const historico = aluno?.historico ?? [];
  const [expandedItems, setExpandedItems] = useState(() => new Set());

  function toggleItem(id) {
    setExpandedItems((current) => {
      const next = new Set(current);

      if (next.has(id)) {
        next.delete(id);
      } else {
        next.add(id);
      }

      return next;
    });
  }

  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">Histórico académico</CardTitle>
        <p className="text-sm text-muted-foreground">
          Consulta do percurso académico do aluno por ano lectivo.
        </p>
      </CardHeader>

      <CardContent className="space-y-3">
        {historico.length === 0 ? (
          <p className="text-sm text-muted-foreground">
            Ainda sem registos de histórico académico.
          </p>
        ) : (
          historico.map((item) => {
            const expanded = expandedItems.has(item.id);

            return (
              <section key={item.id} className="border">
                <button
                  type="button"
                  onClick={() => toggleItem(item.id)}
                  aria-expanded={expanded}
                  aria-controls={`historico-detalhe-${item.id}`}
                  className="flex w-full items-center justify-between gap-4 p-4 text-left hover:bg-muted/40"
                >
                  <div className="flex min-w-0 items-start gap-3">
                    <GraduationCap
                      size={20}
                      className="mt-0.5 shrink-0 text-muted-foreground"
                    />

                    <div className="min-w-0 space-y-1">
                      <p className="font-medium">{item.classe}</p>

                      <p className="text-sm text-muted-foreground">
                        Ano lectivo {valor(item.ano_lectivo)}
                      </p>

                      <div className="flex flex-wrap items-center gap-2 pt-1">
                        <Badge variant="outline">
                          {valor(item.resultado ?? item.status)}
                        </Badge>

                        <span className="text-xs text-muted-foreground">
                          {item.disciplinas_count ?? '—'} disciplinas
                        </span>
                      </div>
                    </div>
                  </div>

                  {expanded ? (
                    <ChevronUp
                      size={18}
                      className="shrink-0 text-muted-foreground"
                    />
                  ) : (
                    <ChevronDown
                      size={18}
                      className="shrink-0 text-muted-foreground"
                    />
                  )}
                </button>

                {expanded && (
                  <div
                    id={`historico-detalhe-${item.id}`}
                    className="border-t bg-muted/20 p-4"
                  >
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                      <Detalhe label="Classe" value={item.classe} />

                      <Detalhe label="Ano lectivo" value={item.ano_lectivo} />

                      <Detalhe
                        label="Resultado final"
                        value={item.resultado ?? item.status}
                      />

                      <Detalhe label="Situação" value={item.status} />

                      <Detalhe
                        label="Total de disciplinas"
                        value={item.disciplinas_count}
                      />

                      <Detalhe
                        label="Quadro de honra"
                        value={quadroHonra(item.quadro_honra)}
                      />
                    </div>

                    <p className="mt-4 border-t pt-3 text-xs text-muted-foreground">
                      A consulta das classificações por disciplina será
                      apresentada quando esses dados estiverem disponíveis nesta
                      página.
                    </p>
                  </div>
                )}
              </section>
            );
          })
        )}
      </CardContent>
    </Card>
  );
}
