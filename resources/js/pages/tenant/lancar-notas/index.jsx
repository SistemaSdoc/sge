import { useMemo, useState } from 'react';
import { Link } from '@inertiajs/react';
import { ClipboardPenLine, Search } from 'lucide-react';

import { EmptyState } from '@/components/empty-state';
import { Input } from '@/components/ui/input';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table';
import { Button } from '@/components/ui/button';

export default function LancarNotas({ atribuicoes = [] }) {
  const [pesquisa, setPesquisa] = useState('');

  const atribuicoesFiltradas = useMemo(() => {
    const termo = pesquisa.trim().toLowerCase();

    if (!termo) {
      return atribuicoes;
    }

    return atribuicoes.filter((item) =>
      [item.disciplina, item.turma, item.classe, item.turno, item.ano_lectivo]
        .filter(Boolean)
        .some((valor) => valor.toLowerCase().includes(termo)),
    );
  }, [atribuicoes, pesquisa]);

  return (
    <div className="mx-auto w-full max-w-7xl space-y-6 p-6">
      <div>
        <h1 className="text-xl font-bold">Lançar notas</h1>
        <p className="text-muted-foreground">
          Selecione a disciplina e a turma onde pretende lançar notas.
        </p>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Disciplinas e turmas</CardTitle>
          <CardDescription>
            {atribuicoes.length} atribuições disponíveis para lançamento.
          </CardDescription>
        </CardHeader>

        <CardContent className="space-y-4">
          <div className="relative max-w-md">
            <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
            <Input
              value={pesquisa}
              onChange={(event) => setPesquisa(event.target.value)}
              placeholder="Pesquisar disciplina, turma ou classe..."
              className="pl-9"
            />
          </div>

          {atribuicoesFiltradas.length === 0 ? (
            <EmptyState
              icon={ClipboardPenLine}
              title={
                atribuicoes.length === 0
                  ? 'Nenhuma disciplina disponível'
                  : 'Nenhum resultado encontrado'
              }
              description={
                atribuicoes.length === 0
                  ? 'Não existem disciplinas e turmas autorizadas para lançamento de notas.'
                  : 'Experimente pesquisar com outros termos.'
              }
            />
          ) : (
            <div className="overflow-x-auto">
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>Disciplina</TableHead>
                    <TableHead>Turma</TableHead>
                    <TableHead>Classe</TableHead>
                    <TableHead>Turno</TableHead>
                    <TableHead>Ano lectivo</TableHead>
                    <TableHead className="text-right">Acção</TableHead>
                  </TableRow>
                </TableHeader>

                <TableBody>
                  {atribuicoesFiltradas.map((item) => (
                    <TableRow key={item.id}>
                      <TableCell className="font-medium">
                        {item.disciplina}
                      </TableCell>
                      <TableCell>{item.turma}</TableCell>
                      <TableCell>{item.classe ?? '—'}</TableCell>
                      <TableCell>{item.turno ?? '—'}</TableCell>
                      <TableCell>{item.ano_lectivo ?? '—'}</TableCell>
                      <TableCell className="text-right">
                        <Button asChild size="sm">
                          <Link href={item.url}>
                            Lançar nota
                          </Link>
                        </Button>
                      </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            </div>
          )}
        </CardContent>
      </Card>
    </div>
  );
}
