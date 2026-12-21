import { router } from '@inertiajs/react';
import { Check, Download, FileCheck2, LoaderCircle } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { toast } from 'sonner';

import {
  exportarCertificados,
  index as documentosIndex,
} from '@/actions/App/Http/Controllers/Tenant/DocumentosController';
import { EmptyState } from '@/components/empty-state';
import DocumentosHeader from '@/components/solicitacoes-documentos/header';
import TablePagination from '@/components/table-pagination';
import { TableSearch } from '@/components/table-search';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
  Card,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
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

const csrfToken = () =>
  document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

export function CertificadosTable({
  certificados,
  cursos = [],
  instituicoes = [],
  instituicao,
  filtros = {},
  canEmitir = false,
  filtroTipo = null, // select "Tipo" vindo da página, primeiro dos filtros
  cabecalho = {}, // title, description e links do cabeçalho
}) {
  const [pesquisa, setPesquisa] = useState(filtros.pesquisa ?? '');
  const [selecionados, setSelecionados] = useState([]);
  const [acaoEmCurso, setAcaoEmCurso] = useState(null);
  const processando = acaoEmCurso !== null;

  const linhas = certificados?.data ?? [];
  const idsPagina = useMemo(() => linhas.map((linha) => linha.id), [linhas]);
  const todosSelecionados =
    idsPagina.length > 0 && idsPagina.every((id) => selecionados.includes(id));

  useEffect(() => {
    setPesquisa(filtros.pesquisa ?? '');
  }, [filtros.pesquisa]);

  useEffect(() => {
    setSelecionados([]);
  }, [
    filtros.tab,
    filtros.tenant_tutelado_id,
    filtros.curso_tutelado_id,
    filtros.pesquisa,
    certificados?.current_page,
  ]);

  function navegar(novosFiltros) {
    const obterFiltro = (chave) =>
      Object.prototype.hasOwnProperty.call(novosFiltros, chave)
        ? novosFiltros[chave]
        : filtros[chave];
    const query = {
      tenant_tutelado_id: obterFiltro('tenant_tutelado_id'),
      curso_tutelado_id: obterFiltro('curso_tutelado_id'),
      pesquisa: obterFiltro('pesquisa'),
      tab: obterFiltro('tab') ?? 'por_emitir',
      page: novosFiltros.page,
    };

    Object.keys(query).forEach((chave) => {
      if (!query[chave]) {
        delete query[chave];
      }
    });

    router.get(
      documentosIndex.url({ query }),
      {},
      { preserveScroll: true, preserveState: true, replace: true },
    );
  }

  function alternarSelecaoPagina(checked) {
    setSelecionados(checked ? idsPagina : []);
  }

  function alternarSelecao(id, checked) {
    setSelecionados((atuais) =>
      checked
        ? [...new Set([...atuais, id])]
        : atuais.filter((item) => item !== id),
    );
  }

  async function descarregar(
    ids,
    tab = filtros.tab ?? 'por_emitir',
    todos = false,
    acao = 'seleccionados',
  ) {
    if ((!todos && ids.length === 0) || processando) {
      return;
    }

    const csrf = csrfToken();

    if (!csrf) {
      toast.error(
        'Não foi possível validar a sessão. Actualize a página e tente novamente.',
      );
      return;
    }

    setAcaoEmCurso(acao);

    try {
      const resposta = await fetch(exportarCertificados.url(), {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          Accept: 'application/json, application/pdf, application/zip',
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrf,
          'X-Requested-With': 'XMLHttpRequest',
        },
        // Usa sempre os filtros aplicados (os que a lista mostra), nunca o
        // texto digitado e ainda não pesquisado.
        body: JSON.stringify(
          todos
            ? {
                tab,
                todos: true,
                tenant_tutelado_id: filtros.tenant_tutelado_id,
                curso_tutelado_id: filtros.curso_tutelado_id,
                pesquisa: filtros.pesquisa,
              }
            : {
                tab,
                ids,
                tenant_tutelado_id: filtros.tenant_tutelado_id,
                curso_tutelado_id: filtros.curso_tutelado_id,
                pesquisa: filtros.pesquisa,
              },
        ),
      });

      if (!resposta.ok) {
        const dados = await resposta.json().catch(() => ({}));
        const primeiroErro = Object.values(dados.errors ?? {})
          .flat()
          .find(Boolean);

        throw new Error(
          primeiroErro ??
            dados.message ??
            'Não foi possível emitir os certificados seleccionados.',
        );
      }

      const tipoConteudo = resposta.headers.get('content-type') ?? '';

      if (
        !tipoConteudo.includes('application/pdf') &&
        !tipoConteudo.includes('application/zip')
      ) {
        throw new Error(
          'O servidor não devolveu um ficheiro PDF ou ZIP válido.',
        );
      }

      const ficheiro = await resposta.blob();
      const disposicao = resposta.headers.get('content-disposition') ?? '';
      const nomeIndicado = disposicao.match(/filename="([^"]+)"/i)?.[1];
      const nomeFicheiro =
        nomeIndicado ??
        (tipoConteudo.includes('application/zip')
          ? 'certificados.zip'
          : 'certificado.pdf');
      const url = URL.createObjectURL(ficheiro);
      const ligacao = document.createElement('a');

      ligacao.href = url;
      ligacao.download = nomeFicheiro;
      document.body.appendChild(ligacao);
      ligacao.click();
      ligacao.remove();
      window.setTimeout(() => URL.revokeObjectURL(url), 1000);

      setSelecionados([]);
      toast.success(
        tipoConteudo.includes('application/zip')
          ? 'O ZIP foi preparado. Consulte o relatório incluído se algum certificado não puder ser gerado.'
          : 'Certificado preparado para descarregar.',
      );

      if (tab === 'por_emitir') {
        router.reload({ only: ['certificados'] });
      }
    } catch (erro) {
      toast.error(
        erro instanceof Error
          ? erro.message
          : 'Ocorreu um erro ao preparar os ficheiros.',
      );
    } finally {
      setAcaoEmCurso(null);
    }
  }

  const emitidos = filtros.tab === 'emitidos';

  return (
    <>
      <DocumentosHeader {...cabecalho}>
        {filtroTipo}

        <Select
          value={filtros.tenant_tutelado_id ?? ''}
          onValueChange={(valor) =>
            navegar({
              tenant_tutelado_id: valor,
              curso_tutelado_id: null,
              page: 1,
            })
          }
          disabled={instituicoes.length <= 1}
        >
          <SelectTrigger className="w-full sm:w-56" aria-label="Instituição">
            <SelectValue
              placeholder={instituicao ?? 'Seleccionar instituição'}
            />
          </SelectTrigger>
          <SelectContent>
            {instituicoes.map((opcao) => (
              <SelectItem key={opcao.tenant_id} value={opcao.tenant_id}>
                {opcao.nome}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>

        <Select
          value={filtros.curso_tutelado_id ?? 'todos'}
          onValueChange={(valor) =>
            navegar({
              curso_tutelado_id: valor === 'todos' ? null : valor,
              page: 1,
            })
          }
          disabled={cursos.length === 0}
        >
          <SelectTrigger className="w-full sm:w-56" aria-label="Curso">
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="todos">Todos os cursos</SelectItem>
            {cursos.map((curso) => (
              <SelectItem key={curso.id} value={curso.id}>
                {curso.nome} · {curso.classe_nome}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>

        <Select
          value={filtros.tab ?? 'por_emitir'}
          onValueChange={(tab) => navegar({ tab, page: 1 })}
        >
          <SelectTrigger className="w-full sm:w-40" aria-label="Estado">
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="por_emitir">Por emitir</SelectItem>
            <SelectItem value="emitidos">Emitidos</SelectItem>
          </SelectContent>
        </Select>
      </DocumentosHeader>

      <Card className="gap-0 pb-0">
        <CardHeader className="flex flex-col gap-3 border-b sm:flex-row sm:items-center sm:justify-between">
          <div className="flex flex-col gap-1">
            <CardTitle>Certificados ({certificados?.total ?? 0})</CardTitle>
            <CardDescription>
              {emitidos
                ? 'Certificados já emitidos. Pode descarregá-los de novo.'
                : 'Alunos da classe final com notas ou situação académica concluída.'}
            </CardDescription>
          </div>

          {canEmitir && !emitidos && (
            <div className="flex flex-wrap items-center gap-2">
              {certificados?.total > 0 && (
                <Button
                  type="button"
                  size="sm"
                  variant="outline"
                  disabled={processando}
                  onClick={() => descarregar([], 'por_emitir', true, 'todos')}
                >
                  {acaoEmCurso === 'todos' ? (
                    <LoaderCircle className="animate-spin" aria-hidden="true" />
                  ) : (
                    <Download aria-hidden="true" />
                  )}
                  {acaoEmCurso === 'todos'
                    ? 'A preparar…'
                    : `Emitir todos (${certificados.total})`}
                </Button>
              )}
              <Button
                type="button"
                size="sm"
                disabled={selecionados.length === 0 || processando}
                onClick={() =>
                  descarregar(
                    selecionados,
                    filtros.tab ?? 'por_emitir',
                    false,
                    'seleccionados',
                  )
                }
              >
                {acaoEmCurso === 'seleccionados' ? (
                  <LoaderCircle className="animate-spin" aria-hidden="true" />
                ) : (
                  <Download aria-hidden="true" />
                )}
                {acaoEmCurso === 'seleccionados'
                  ? 'A preparar…'
                  : `Emitir seleccionados (${selecionados.length})`}
              </Button>
            </div>
          )}
        </CardHeader>

        <TableSearch
          value={pesquisa}
          onChange={(valor) => {
            setPesquisa(valor);

            if (valor.trim() === '' && filtros.pesquisa) {
              navegar({ pesquisa: '', page: 1 });
            }
          }}
          onSubmit={() => navegar({ pesquisa: pesquisa.trim(), page: 1 })}
        />

        {linhas.length === 0 ? (
          <EmptyState
            variant="table"
            icon={FileCheck2}
            title={
              emitidos
                ? 'Ainda não há certificados emitidos'
                : 'Nenhum aluno elegível encontrado'
            }
            description={
              emitidos
                ? 'Os certificados emitidos aparecem aqui.'
                : 'Altere o curso ou a pesquisa.'
            }
          />
        ) : (
          <Table>
            <TableHeader>
              <TableRow className="bg-muted/72">
                {canEmitir && !emitidos && (
                  <TableHead className="w-10 px-4">
                    <Checkbox
                      checked={
                        todosSelecionados
                          ? true
                          : selecionados.length > 0
                            ? 'indeterminate'
                            : false
                      }
                      onCheckedChange={alternarSelecaoPagina}
                      aria-label="Seleccionar certificados desta página"
                      disabled={processando}
                    />
                  </TableHead>
                )}
                <TableHead className="px-4">Aluno</TableHead>
                <TableHead>Curso / classe</TableHead>
                <TableHead>Processo</TableHead>
                <TableHead>Estado</TableHead>
                <TableHead className="px-4 text-right">Acções</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {linhas.map((linha) => {
                const acaoLinha = `linha:${linha.id}`;
                const linhaEmCurso = acaoEmCurso === acaoLinha;

                return (
                  <TableRow key={linha.id}>
                    {canEmitir && !emitidos && (
                      <TableCell className="px-4">
                        <Checkbox
                          checked={selecionados.includes(linha.id)}
                          onCheckedChange={(checked) =>
                            alternarSelecao(linha.id, checked)
                          }
                          aria-label={`Seleccionar certificado de ${linha.nome}`}
                          disabled={processando}
                        />
                      </TableCell>
                    )}
                    <TableCell className="px-4">
                      <p className="font-medium">{linha.nome}</p>
                      <p className="text-xs text-muted-foreground">
                        {linha.matricula
                          ? `Matrícula ${linha.matricula}`
                          : 'Sem matrícula'}
                      </p>
                    </TableCell>
                    <TableCell>
                      <p>{linha.curso}</p>
                      <p className="text-xs text-muted-foreground">
                        {linha.classe} · Turma {linha.turma}
                      </p>
                    </TableCell>
                    <TableCell>{linha.numero_processo ?? '—'}</TableCell>
                    <TableCell>
                      {emitidos ? (
                        <>
                          <Badge className="rounded-sm border-transparent bg-green-50 px-2 font-normal text-green-700">
                            Emitido
                          </Badge>
                          <p className="mt-1 text-xs text-muted-foreground">
                            {linha.data_emissao ?? '—'}
                            {linha.emitido_por ? ` · ${linha.emitido_por}` : ''}
                          </p>
                        </>
                      ) : (
                        <Badge className="rounded-sm border-transparent bg-amber-50 px-2 font-normal text-amber-700">
                          Por emitir
                        </Badge>
                      )}
                    </TableCell>
                    <TableCell className="px-4 text-right">
                      <Button
                        type="button"
                        size="xs"
                        variant="outline"
                        className="text-[10px]"
                        onClick={() =>
                          descarregar(
                            [linha.id],
                            filtros.tab ?? 'por_emitir',
                            false,
                            acaoLinha,
                          )
                        }
                        disabled={!canEmitir || processando}
                      >
                        {linhaEmCurso ? (
                          <LoaderCircle
                            className="animate-spin"
                            aria-hidden="true"
                          />
                        ) : emitidos ? (
                          <Download aria-hidden="true" />
                        ) : (
                          <Check aria-hidden="true" />
                        )}
                        {linhaEmCurso
                          ? 'A preparar…'
                          : emitidos
                            ? 'Descarregar'
                            : 'Emitir'}
                      </Button>
                    </TableCell>
                  </TableRow>
                );
              })}
            </TableBody>
          </Table>
        )}

        {linhas.length > 0 && (
          <TablePagination
            pagination={certificados}
            onPageChange={(page) => navegar({ page })}
          />
        )}
      </Card>
    </>
  );
}
