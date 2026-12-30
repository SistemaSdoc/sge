
import { useState } from 'react';
import {
  Card,
  CardContent,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import {
  ChevronDown,
  ChevronUp,
  GraduationCap,
} from 'lucide-react';

function valor(value) {
  if (value === null || value === undefined || value === '') {
    return '—';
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

function TabelaClassificacoes({ classificacoes }) {
  if (classificacoes.length === 0) {
    return (
      <p className="mt-4 text-sm text-muted-foreground">
        Não existem classificações registadas para esta inscrição.
      </p>
    );
  }


  return (
    <div className="mt-4 space-y-2">
      <h4 className="text-sm font-semibold">
        Classificações por disciplina
      </h4>

      <div className="overflow-x-auto border">
        <table className="w-full min-w-[520px] text-sm">
          <thead className="bg-muted/50">
            <tr className="border-b">
              <th className="px-3 py-2 text-left font-medium">
                Disciplina
              </th>
              <th className="px-3 py-2 text-center font-medium">
                MT1
              </th>
              <th className="px-3 py-2 text-center font-medium">
                MT2
              </th>
              <th className="px-3 py-2 text-center font-medium">
                MT3
              </th>
              <th className="px-3 py-2 text-center font-medium">
                MFD
              </th>
            </tr>
          </thead>

          <tbody>
            {classificacoes.map((classificacao) => (
              <tr key={classificacao.id} className="border-b last:border-0">
                <td className="px-3 py-3 font-medium">
                  {classificacao.disciplina}
                </td>
                <td className="px-3 py-3 text-center tabular-nums">
                  {valor(classificacao.mt1)}
                </td>
                <td className="px-3 py-3 text-center tabular-nums">
                  {valor(classificacao.mt2)}
                </td>
                <td className="px-3 py-3 text-center tabular-nums">
                  {valor(classificacao.mt3)}
                </td>
                <td className="px-3 py-3 text-center font-semibold tabular-nums">
                  {valor(classificacao.mfd)}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      <p className="text-xs text-muted-foreground">
        MT1, MT2 e MT3 correspondem às médias dos três trimestres.
        MFD corresponde à média final da disciplina.
      </p>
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
        <CardTitle className="text-base">
          Histórico académico
        </CardTitle>

        <p className="text-sm text-muted-foreground">
          Consulta do percurso académico e das classificações por ano lectivo.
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
            const classificacoes = item.classificacoes ?? [];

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
                          {item.disciplinas_count ?? classificacoes.length}{' '}
                          disciplinas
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
                      <Detalhe
                        label="Classe"
                        value={item.classe}
                      />

                      <Detalhe
                        label="Ano lectivo"
                        value={item.ano_lectivo}
                      />

                      <Detalhe
                        label="Total de disciplinas"
                        value={item.disciplinas_count}
                      />

                      
                    </div>

                    <TabelaClassificacoes
                      classificacoes={classificacoes}
                    />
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
