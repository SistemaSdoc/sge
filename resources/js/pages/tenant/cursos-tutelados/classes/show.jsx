import { useDialog } from '@/hooks/use-dialog';
import {
  Card,
  CardAction,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Tabs, TabsContent } from '@/components/ui/tabs';
import { EmptyState } from '@/components/empty-state';
import TablePagination from '@/components/table-pagination';
import { useRef, useState } from 'react';
import {
  Select,
  SelectContent,
  SelectGroup,
  SelectLabel,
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
import { toast } from 'sonner';
import { BookOpenIcon, Haze, Trash2, UsersIcon } from 'lucide-react';
import { Link, router, usePage } from '@inertiajs/react';
import { create as createDisciplina } from '@/actions/App/Http/Controllers/Tenant/ClasseTurnoDisciplinaController';
import { destroy as destroyDisciplina } from '@/actions/App/Http/Controllers/Tenant/ClasseTurnoDisciplinaController';
import {
  show as showTurma,
  create as createTurma,
  destroy as destroyTurma,
  edit as editTurma,
  index as mobileHeaderParent,
} from '@/actions/App/Http/Controllers/Tenant/ClasseTurnoTurmaController';
import {
  create,
  edit as editTurno,
} from '@/actions/App/Http/Controllers/Tenant/CursoClasseTurnoController';
import { cn } from '@/lib/utils';
import { Header } from './components/classe-header';
import { setMobileHeader } from '@/utils/mobile-header';
import { show as mobileHeaderDestination } from '@/routes/tenant/dashboard/instituicoes/cursos-tutelados';

export default function Show({
  instituicao,
  cursoTutelado,
  cursoClasse,
  anosLectivos,
  anoLectivoActual,
  can,
}) {
  const turnos = cursoClasse.turnos || [];
  const turmas = cursoClasse.turmas;
  const disciplinas = cursoClasse.disciplinas;
  const [anoLectivoSelecionado, setAnoLectivoSelecionado] =
    useState(anoLectivoActual);

  const selectedTurnoId = cursoClasse.turnoId;

  const { deleteConfirm } = useDialog();

  const lastTurnoRef = useRef(null);

  // Parâmetros base reutilizáveis
  const params = {
    instituicao,
    cursoTutelado,
    cursoClasse,
    cursoClasseTurno: selectedTurnoId,
  };

  const handleTurnoChange = (turnoId) => {
    if (lastTurnoRef.current === turnoId) {
      return;
    }

    lastTurnoRef.current = turnoId;

    router.get(
      window.location.pathname,
      {
        turno: turnoId,
        ano_lectivo_id: anoLectivoSelecionado,
        page_turmas: 1,
        page_disciplinas: 1,
      },
      {
        preserveState: true,
        preserveScroll: true,
        onFinish: () => {
          lastTurnoRef.current = null;
        },
      },
    );
  };

  const handlePageChange = (param) => (page) => {
    router.get(
      '',
      {
        turno: selectedTurnoId,
        ano_lectivo_id: anoLectivoSelecionado,
        [param]: page,
      },
      { preserveState: true, preserveScroll: true },
    );
  };

  const handleDeleteDisciplina = (disciplinaId) => {
    deleteConfirm({
      title: 'Tens a certeza?',
      description: 'Esta disciplina será removida deste turno.',
      confirmLabel: 'Remover',
      confirmFn: () =>
        router.delete(
          destroyDisciplina[
            '/dashboard/instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/disciplinas/{classeTurnoDisciplina}'
          ]({
            ...params,
            classeTurnoDisciplina: disciplinaId,
          }).url,
          {
            preserveScroll: true,
            data: {
              ano_lectivo_id: anoLectivoSelecionado,
            },

            onSuccess: () => {
              toast.success('Disciplina removida com sucesso');
            },
            onError: (errors) => {
              toast.error(errors.message);
            },
          },
        ),
    });
  };

  const handleRemoverTurma = (turma) => {
    deleteConfirm({
      title: 'Tens a certeza?',
      description:
        'A turma só pode ser removida se não tiver alunos associados.',
      confirmLabel: 'Remover',
      confirmFn: () =>
        router.delete(destroyTurma({ ...params, turma: turma.id }).url, {
          onError: (errors) =>
            toast.error(errors.turma ?? 'Não foi possível remover a turma.'),
        }),
    });
  };

  const handleAnoLectivoChange = (value) => {
    setAnoLectivoSelecionado(value);

    router.get(
      window.location.pathname,
      {
        turno: selectedTurnoId,
        ano_lectivo_id: value,
        page_turmas: 1,
        page_disciplinas: 1,
      },
      {
        preserveState: true,
        preserveScroll: true,
      },
    );
  };

  const anoLectivoAtualNome = anosLectivos.find(
    (ano) => ano.id === anoLectivoActual,
  )?.nome;

  const mobileHeaderPage = usePage().props;
  const turnoSelecionadoNome = turnos.find(
    (turno) => turno.id === selectedTurnoId,
  )?.nome;

  const tituloClasse = turnoSelecionadoNome
    ? `${cursoClasse?.nome ?? 'Classe'} - ${turnoSelecionadoNome}`
    : (cursoClasse?.nome ?? 'Classe');

  setMobileHeader({
    title: tituloClasse,
    backUrl: mobileHeaderDestination.url(
      mobileHeaderPage.params ?? mobileHeaderPage,
    ),
  });

  return (
    <div className="mx-auto w-full max-w-6xl space-y-4 p-4 md:p-6">
      {/* Header com Breadcrumb */}
      <Header
        can={can}
        turnos={turnos}
        params={params}
        anoLectivoAtualNome={anoLectivoAtualNome}
        instituicao={instituicao}
        cursoTutelado={cursoTutelado}
        cursoClasse={cursoClasse}
      />

      {turnos.length > 0 ? (
        <>
          {/* Grid de Turnos — mesma estilização do Card */}
          <div className="overflow-hidden bg-card ring-1 ring-foreground/10">
            <div
              className="grid"
              style={{
                gridTemplateColumns: `repeat(${turnos.length}, 1fr)`,
              }}
            >
              {turnos.map((turno, index) => {
                const isActive = selectedTurnoId === turno.id;
                const isLastInRow = index === turnos.length - 1;

                return (
                  <button
                    key={turno.id}
                    type="button"
                    onClick={() => handleTurnoChange(turno.id)}
                    className={cn(
                      'cursor-pointer bg-card px-4 py-4 text-left text-card-foreground transition-colors hover:bg-muted/50',
                      isActive ? 'text-secondary' : '',
                      !isLastInRow && 'border-r border-foreground/10',
                    )}
                  >
                    <div className="flex items-start justify-between gap-2">
                      <div>
                        <h3 className="mb-1 text-sm font-medium">
                          {turno.nome}
                        </h3>
                        <p className="text-xs text-muted-foreground">
                          {isActive ? 'A visualizar' : 'Clique aqui para ver'}
                        </p>
                      </div>
                    </div>
                  </button>
                );
              })}
            </div>
          </div>

          {/* Select de Ano Lectivo */}
          <div className="flex justify-end">
            <Select
              value={anoLectivoSelecionado}
              onValueChange={handleAnoLectivoChange}
            >
              <SelectTrigger className="w-full md:w-40">
                <SelectValue placeholder="Selecione o ano lectivo" />
              </SelectTrigger>
              <SelectContent>
                <SelectGroup>
                  <SelectLabel>Anos Lectivos</SelectLabel>
                  {anosLectivos.map((ano) => (
                    <SelectItem key={ano?.id} value={ano?.id}>
                      {ano?.nome}
                    </SelectItem>
                  ))}
                </SelectGroup>
              </SelectContent>
            </Select>
          </div>

          {/* Conteúdo das Tabs */}
          <Tabs value={selectedTurnoId}>
            <TabsContent value={selectedTurnoId} className="mt-2 space-y-6">
              <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                {/* DISCIPLINAS */}
                <Card className="grid grid-rows-[auto_1fr_auto] gap-0 overflow-hidden">
                  <CardHeader className="flex flex-col gap-3 border-b sm:flex-row sm:items-start sm:justify-between">
                    <div className="min-w-0">
                      <CardTitle className="flex! gap-2">
                        Disciplinas ({disciplinas?.total ?? 0})
                      </CardTitle>

                      <CardDescription>
                        Disciplinas do turno da{' '}
                        <span>
                          {
                            turnos.find((turno) => turno.id === selectedTurnoId)
                              ?.nome
                          }
                        </span>
                      </CardDescription>
                    </div>

                    {can.disciplina.create && (
                      <CardAction className="w-full sm:w-auto">
                        <Button asChild size="sm" className="w-full sm:w-auto">
                          <Link
                            data={{ redirect_to: window.location.href }}
                            href={
                              createDisciplina(
                                { ...params },
                                {
                                  query: {
                                    ano_lectivo_id: anoLectivoSelecionado,
                                  },
                                },
                              ).url
                            }
                          >
                            Adicionar Disciplina
                          </Link>
                        </Button>
                      </CardAction>
                    )}
                  </CardHeader>

                  {!disciplinas?.data?.length ? (
                    <CardContent className="flex items-center justify-center">
                      <EmptyState
                        variant="table"
                        icon={BookOpenIcon}
                        title="Nenhuma disciplina"
                        description="Este turno ainda não tem disciplinas associadas"
                        action={
                          can.disciplina.create
                            ? {
                                label: 'Adicionar Disciplina',
                                href: createDisciplina(
                                  { ...params },
                                  {
                                    query: {
                                      ano_lectivo_id: anoLectivoSelecionado,
                                    },
                                  },
                                ).url,
                                variant: 'outline',
                              }
                            : undefined
                        }
                      />
                    </CardContent>
                  ) : (
                    <>
                      <CardContent className="overflow-y-auto p-0!">
                        <Table>
                          <TableHeader>
                            <TableRow className="bg-muted/72">
                              <TableHead className="px-4">Sigla</TableHead>
                              <TableHead className="text-center">
                                Nome
                              </TableHead>
                              {can.disciplina.delete && (
                                <TableHead className="px-4 text-right">
                                  Acções
                                </TableHead>
                              )}
                            </TableRow>
                          </TableHeader>

                          <TableBody>
                            {disciplinas.data.map((disc) => (
                              <TableRow key={disc.id}>
                                <TableCell className="px-4 font-medium">
                                  {disc.disciplina?.sigla ?? '—'}
                                </TableCell>

                                <TableCell className="flex items-center justify-center gap-2 text-center">
                                  {disc.disciplina?.nome ??
                                    'Disciplina arquivada'}
                                  {disc.disciplina?.deleted_at && (
                                    <span className="rounded-full bg-muted px-2 py-0.5 text-[10px] text-muted-foreground">
                                      Arquivada
                                    </span>
                                  )}
                                </TableCell>

                                {can.disciplina.delete && (
                                  <TableCell className="px-4 text-right">
                                    <Button
                                      size="xs"
                                      variant="destructive"
                                      className="text-[10px] hover:cursor-pointer"
                                      onClick={(e) => {
                                        e.stopPropagation();
                                        handleDeleteDisciplina(disc.id);
                                      }}
                                    >
                                      Remover
                                    </Button>
                                  </TableCell>
                                )}
                              </TableRow>
                            ))}
                          </TableBody>
                        </Table>
                      </CardContent>

                      <TablePagination
                        pagination={{
                          current_page: disciplinas.current_page,
                          last_page: disciplinas.last_page,
                        }}
                        onPageChange={handlePageChange('page_disciplinas')}
                      />
                    </>
                  )}
                </Card>

                {/* TURMAS */}
                <Card className="grid grid-rows-[auto_1fr_auto] gap-0 overflow-hidden">
                  <CardHeader className="flex flex-col gap-3 border-b sm:flex-row sm:items-start sm:justify-between">
                    <div className="min-w-0">
                      <CardTitle className="flex! gap-2">
                        Turmas ({turmas?.total ?? 0})
                      </CardTitle>

                      <CardDescription>
                        Turmas do turno da{' '}
                        <span>
                          {
                            turnos.find((turno) => turno.id === selectedTurnoId)
                              ?.nome
                          }
                        </span>
                      </CardDescription>
                    </div>

                    {can.turma.create && (
                      <CardAction className="w-full sm:w-auto">
                        <Button asChild size="sm" className="w-full sm:w-auto">
                          <Link
                            href={
                              createTurma(
                                {
                                  ...params,
                                },
                                {
                                  query: {
                                    ano_lectivo_id: anoLectivoSelecionado,
                                  },
                                },
                              ).url
                            }
                          >
                            Adicionar Turma
                          </Link>
                        </Button>
                      </CardAction>
                    )}
                  </CardHeader>

                  {!turmas?.data?.length ? (
                    <CardContent className="flex items-center justify-center">
                      <EmptyState
                        variant="table"
                        icon={UsersIcon}
                        title="Nenhuma turma"
                        description="Este turno ainda não tem turmas adicionadas"
                        action={
                          can.turma.create
                            ? {
                                label: 'Adicionar Turma',
                                href: createTurma(
                                  { ...params },
                                  {
                                    query: {
                                      ano_lectivo_id: anoLectivoSelecionado,
                                    },
                                  },
                                ).url,
                                variant: 'outline',
                              }
                            : undefined
                        }
                      />
                    </CardContent>
                  ) : (
                    <>
                      <CardContent className="overflow-y-auto p-0!">
                        <Table>
                          <TableHeader>
                            <TableRow className="bg-muted/72">
                              <TableHead className="px-4">Nome</TableHead>
                              <TableHead className="px-4">Sala</TableHead>
                              <TableHead className="text-center">
                                Alunos
                              </TableHead>
                              <TableHead className="px-4 text-right">
                                Acções
                              </TableHead>
                            </TableRow>
                          </TableHeader>

                          <TableBody>
                            {turmas.data.map((turma) => (
                              <TableRow
                                key={turma.id}
                                aria-disabled={!turma.can?.view}
                                className="hover:cursor-pointer aria-disabled:cursor-not-allowed aria-disabled:opacity-70 aria-disabled:hover:bg-transparent"
                                onClick={() => {
                                  if (turma.can?.view) {
                                    router.visit(
                                      showTurma(
                                        {
                                          ...params,
                                          turma: turma.id,
                                        },
                                        {
                                          query: {
                                            ano_lectivo_id:
                                              anoLectivoSelecionado,
                                          },
                                        },
                                      ).url,
                                    );
                                  }
                                }}
                              >
                                <TableCell className="px-4 font-medium">
                                  {turma.nome}
                                </TableCell>

                                <TableCell className="px-4 font-medium">
                                  {turma.sala || 'Por definir'}
                                </TableCell>

                                <TableCell className="text-center">
                                  {turma.alunos_activos_count}
                                </TableCell>

                                <TableCell className="px-4 text-right">
                                  {turma?.can?.edit && (
                                    <Button
                                      variant="outline"
                                      size="xs"
                                      className="text-[10px] hover:cursor-pointer"
                                      onClick={(e) => {
                                        e.stopPropagation();
                                        router.visit(
                                          editTurma(
                                            {
                                              ...params,
                                              turma: turma.id,
                                            },
                                            {
                                              query: {
                                                origem: 'classe',
                                                ano_lectivo_id:
                                                  anoLectivoSelecionado,
                                              },
                                            },
                                          ).url,
                                        );
                                      }}
                                    >
                                      Editar
                                    </Button>
                                  )}
                                  {turma?.can?.delete && (
                                    <Button
                                      variant="destructive"
                                      size="xs"
                                      className="ml-2 text-[10px] hover:cursor-pointer"
                                      onClick={(e) => {
                                        e.stopPropagation();
                                        handleRemoverTurma(turma);
                                      }}
                                    >
                                      Remover
                                    </Button>
                                  )}
                                </TableCell>
                              </TableRow>
                            ))}
                          </TableBody>
                        </Table>
                      </CardContent>

                      <TablePagination
                        pagination={{
                          current_page: turmas.current_page,
                          last_page: turmas.last_page,
                        }}
                        onPageChange={handlePageChange('page_turmas')}
                      />
                    </>
                  )}
                </Card>
              </div>
            </TabsContent>
          </Tabs>
        </>
      ) : (
        <Card>
          <CardContent className="flex items-center justify-center py-20">
            <EmptyState
              icon={Haze}
              variant="table"
              title="Nenhum turno"
              description="Esta classe ainda não tem turnos definidos"
              action={
                can.turno.create
                  ? {
                      label: 'Adicionar Turno',
                      onClick: () =>
                        router.visit(
                          create({
                            instituicao: params.instituicao,
                            cursoTutelado: params.cursoTutelado,
                            cursoClasse: params.cursoClasse,
                          }).url,
                        ),
                      variant: 'outline',
                    }
                  : undefined
              }
            />
          </CardContent>
        </Card>
      )}
    </div>
  );
}
