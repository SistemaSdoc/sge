import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';

function valor(value) {
  return value === null || value === undefined || value === ''
    ? '—'
    : value;
}

function valoresDiferentes(original, oficial) {
  return String(original ?? '') !== String(oficial ?? '');
}

function NotaComparativa({ label, original, oficial }) {
  const alterada = valoresDiferentes(original, oficial);

  return (
    <div className="grid grid-cols-[1fr_auto_auto] items-center gap-3 border-b py-2 last:border-0">
      <span className="text-sm text-muted-foreground">{label}</span>

      <span className="text-sm tabular-nums">
        {valor(original)}
      </span>

      <span
        className={`text-sm font-medium tabular-nums ${
          alterada ? 'text-primary' : ''
        }`}
      >
        {valor(oficial)}
        {alterada && (
          <span className="ml-1 text-xs text-muted-foreground">*</span>
        )}
      </span>
    </div>
  );
}

function Trimestre({ numero, original, oficial }) {
  const provas = ['MAC', 'Prova do professor', 'Prova trimestral'];

  return (
    <div className="border p-3">
      <h4 className="mb-3 text-sm font-semibold">{numero}º Trimestre</h4>

      <div className="grid grid-cols-[1fr_auto_auto] gap-3 border-b pb-2 text-xs font-medium text-muted-foreground">
        <span>Componente</span>
        <span>Original</span>
        <span>Oficial</span>
      </div>

      {provas.map((prova, index) => (
        <NotaComparativa
          key={prova}
          label={prova}
          original={original?.provas?.[index]}
          oficial={oficial?.provas?.[index]}
        />
      ))}

      <NotaComparativa
        label="Média trimestral"
        original={original?.media}
        oficial={oficial?.media}
      />

      <NotaComparativa
        label="Faltas"
        original={original?.faltas}
        oficial={oficial?.faltas}
      />

      <div className="mt-3 flex flex-wrap items-center justify-between gap-2">
        <span className="text-xs text-muted-foreground">Situação</span>
        <div className="flex flex-wrap gap-2">
          <Badge variant="outline">
            Original: {valor(original?.situacao)}
          </Badge>
          <Badge variant="secondary">
            Oficial: {valor(oficial?.situacao)}
          </Badge>
        </div>
      </div>
    </div>
  );
}

export function AlunoNotas({ aluno }) {
  const disciplinas = aluno?.notas ?? [];

  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">Notas e resultados</CardTitle>
        <p className="text-sm text-muted-foreground">
          Consulta das notas lançadas e dos valores oficiais após decisões
          aprovadas pelo Conselho de Notas.
        </p>
      </CardHeader>

      <CardContent className="space-y-5">
        {disciplinas.length === 0 ? (
          <p className="text-sm text-muted-foreground">
            Ainda não existem notas disponíveis para consulta.
          </p>
        ) : (
          disciplinas.map((disciplina) => (
            <section key={disciplina.id} className="space-y-3">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <h3 className="font-semibold">
                  {disciplina.disciplina}
                  {disciplina.sigla && (
                    <span className="ml-2 text-xs text-muted-foreground">
                      {disciplina.sigla}
                    </span>
                  )}
                </h3>

                <Badge variant="outline">
                  {disciplina.status_oficial ?? 'Em avaliação'}
                </Badge>
              </div>

              <div className="grid gap-3 xl:grid-cols-3">
                {[1, 2, 3].map((periodo) => (
                  <Trimestre
                    key={periodo}
                    numero={periodo}
                    original={disciplina.trimestres?.[periodo]}
                    oficial={disciplina.trimestres_oficiais?.[periodo]}
                  />
                ))}
              </div>

              <div className="bg-muted/40 p-3">
                <div className="grid gap-3 sm:grid-cols-2">
                  <div>
                    <p className="text-xs text-muted-foreground">
                      Média final original
                    </p>
                    <p className="font-semibold tabular-nums">
                      {valor(disciplina.mediaFinal)}
                    </p>
                  </div>

                  <div>
                    <p className="text-xs text-muted-foreground">
                      Média final oficial
                    </p>
                    <p className="font-semibold tabular-nums">
                      {valor(disciplina.mediaFinal_oficial)}
                    </p>
                  </div>

                  <div>
                    <p className="text-xs text-muted-foreground">
                      Faltas originais
                    </p>
                    <p className="font-medium tabular-nums">
                      {valor(disciplina.total_faltas)}
                    </p>
                  </div>

                  <div>
                    <p className="text-xs text-muted-foreground">
                      Faltas oficiais
                    </p>
                    <p className="font-medium tabular-nums">
                      {valor(disciplina.total_faltas_oficiais)}
                    </p>
                  </div>
                </div>
              </div>
            </section>
          ))
        )}

        <p className="text-xs text-muted-foreground">
          Original corresponde aos valores lançados pelo professor. Oficial
          corresponde aos valores considerados após as decisões aprovadas.
          O símbolo * identifica valores diferentes.
        </p>
      </CardContent>
    </Card>
  );
}