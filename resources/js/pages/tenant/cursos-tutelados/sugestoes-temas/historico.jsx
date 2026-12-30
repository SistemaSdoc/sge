import { Head, Link, router } from '@inertiajs/react';
import { ArrowUpLeft, Search, BookOpenText } from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
import { Button } from '@/components/ui/button';
import {
  Card,
  CardAction,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table';
import TablePagination from '@/components/table-pagination';
import { useTableSearch } from '@/hooks/use-table-search';
import {
  historicoSugestoesTemas,
  show as showCurso,
} from '@/actions/App/Http/Controllers/Tenant/CursoTuteladoController';
import { ESTADO_CONFIG } from '../components/tabs/tab-sugestoes-temas';

export default function HistoricoSugestoesTemas({
  instituicao,
  cursoTutelado,
  sugestoes = {},
  filters = {},
}) {
  const { search, onChange, submit, applied } = useTableSearch(
    filters.search,
    {
      only: ['sugestoes', 'filters'],
      searchParam: 'search',
      pageParam: 'page',
    },
  );

  const params = {
    instituicao: instituicao.id,
    cursoTutelado: cursoTutelado.id,
  };
  const voltarParaSugestoes = showCurso(params, {
    query: { tab: 'sugestoes-temas' },
  }).url;
  const registos = sugestoes.data ?? [];

  const mudarPagina = (page) => {
    const query = Object.fromEntries(new URLSearchParams(window.location.search));

    router.get(
      historicoSugestoesTemas(params).url,
      { ...query, page },
      { preserveState: true, preserveScroll: true },
    );
  };

  const formatarDataDecisao = (data) =>
    data
      ? new Intl.DateTimeFormat('pt-PT', {
          dateStyle: 'short',
          timeStyle: 'short',
        }).format(new Date(data))
      : 'Não registada';

  return (
    <div className="mx-auto w-full max-w-6xl space-y-4 p-4 md:p-6">
      <Head title="Histórico de sugestões de temas" />

      <Card className="gap-0">
        <CardHeader className="border-b">
          <CardTitle>Histórico de sugestões de temas PAP</CardTitle>
          <CardDescription>
            Consulte as decisões das sugestões de temas de{' '}
            <span className="font-medium">{cursoTutelado.nome}</span> na
            instituição {instituicao.nome}.
          </CardDescription>
          <CardAction>
            <Button variant="outline" asChild>
              <Link href={voltarParaSugestoes}>
                <ArrowUpLeft />
                Voltar
              </Link>
            </Button>
          </CardAction>
        </CardHeader>

        <CardContent className="p-0!">
          <div className="border-b bg-muted/30 px-4 py-3">
            <form
              className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
              onSubmit={(event) => {
                event.preventDefault();
                submit();
              }}
            >
              <Input
                type="search"
                value={search}
                onChange={(event) => onChange(event.target.value)}
                placeholder="Pesquisar por tema, estado ou responsável..."
                className="w-full sm:max-w-md"
              />
              <Button type="submit" variant="outline" className="sm:shrink-0">
                <Search />
                Pesquisar
              </Button>
            </form>
          </div>

          {registos.length === 0 ? (
            <EmptyState
              variant="table"
              icon={BookOpenText}
              title={applied ? 'Nenhuma sugestão encontrada' : 'Sem histórico'}
              description={
                applied
                  ? 'Tente ajustar os termos da pesquisa.'
                  : 'Ainda não existem sugestões decididas para este curso.'
              }
            />
          ) : (
            <Table>
              <TableHeader>
                <TableRow className="bg-muted/72">
                  <TableHead className="px-4">Tema</TableHead>
                  <TableHead>Estado</TableHead>
                  <TableHead>Data da decisão</TableHead>
                  <TableHead>Responsável</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {registos.map((sugestao) => {
                  const estado =
                    ESTADO_CONFIG[sugestao.estado_aprovacao] ??
                    ESTADO_CONFIG.pendente;

                  return (
                    <TableRow key={sugestao.id}>
                      <TableCell className="px-4 font-medium whitespace-normal">
                        {sugestao.titulo}
                      </TableCell>
                      <TableCell>
                        <Badge variant={estado.variant}>{estado.label}</Badge>
                      </TableCell>
                      <TableCell className="whitespace-nowrap">
                        {formatarDataDecisao(sugestao.aprovado_em)}
                      </TableCell>
                      <TableCell>
                        {sugestao.aprovado_por ?? 'Não registado'}
                      </TableCell>
                    </TableRow>
                  );
                })}
              </TableBody>
            </Table>
          )}
        </CardContent>

        {sugestoes.total > 0 && (
          <TablePagination
            pagination={sugestoes}
            onPageChange={mudarPagina}
          />
        )}
      </Card>
    </div>
  );
}
