
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

import {
  Card,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';

import { Button } from '@/components/ui/button';

import {
  ArrowUpLeft,
  ArrowUpRight,
  MoreHorizontalIcon,
  FileSpreadsheet,
} from 'lucide-react';

import { Link, router } from '@inertiajs/react';

import { show as showClasse } from '@/actions/App/Http/Controllers/Tenant/CursoClasseController';
import { show as showCurso } from '@/actions/App/Http/Controllers/Tenant/CursoTuteladoController';
import { edit as editTurma } from '@/actions/App/Http/Controllers/Tenant/ClasseTurnoTurmaController';
import { index } from '@/actions/App/Http/Controllers/Tenant/ConfirmacaoMatriculaController';

import {
  Breadcrumb,
  BreadcrumbItem,
  BreadcrumbLink,
  BreadcrumbList,
  BreadcrumbPage,
  BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';

export function Header({
  can,
  turma,
  disciplinas,
  alunos,
  totalAlunos,
  totalDisciplinas,
  anosLectivos,
  anoLectivoId,
  params,
  deleteFn,
  onImportarHistorico,
}) {
  return (
    <Card className="gap-0! overflow-visible pb-0">
      <CardHeader className="border-b">
        <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
          {/* Breadcrumb e descrição */}
          <div className="min-w-0 space-y-1">
            <CardTitle className="flex items-center gap-1">
              <Breadcrumb>
                <BreadcrumbList>
                  <BreadcrumbItem>
                    <BreadcrumbLink asChild>
                      {can.curso.view ? (
                        <Link
                          className="line-clamp-1 text-sm font-semibold text-primary hover:text-primary/80"
                          href={
                            showCurso({
                              instituicao: params.instituicao.id,
                              cursoTutelado: params.cursoTutelado.id,
                            }).url
                          }
                        >
                          {params.cursoTutelado?.nome}
                        </Link>
                      ) : (
                        <span className="line-clamp-1 text-sm font-semibold text-primary">
                          {params.cursoTutelado?.nome}
                        </span>
                      )}
                    </BreadcrumbLink>
                  </BreadcrumbItem>

                  <BreadcrumbSeparator />

                  <BreadcrumbItem>
                    <BreadcrumbLink asChild>
                      {can.classe.view ? (
                        <Link
                          className="line-clamp-1 text-sm font-semibold text-primary hover:text-primary/80"
                          href={
                            showClasse({
                              instituicao: params.instituicao.id,
                              cursoTutelado: params.cursoTutelado.id,
                              cursoClasse: params.cursoClasse.id,
                            }).url
                          }
                        >
                          {params.cursoClasse?.nome}
                        </Link>
                      ) : (
                        <span className="line-clamp-1 text-sm font-semibold text-primary">
                          {params.cursoClasse?.nome}
                        </span>
                      )}
                    </BreadcrumbLink>
                  </BreadcrumbItem>

                  <BreadcrumbSeparator />

                  <BreadcrumbItem>
                    <BreadcrumbLink asChild>
                      {can.turno.view ? (
                        <Link
                          className="line-clamp-1 text-sm font-semibold text-primary hover:text-primary/80"
                          href={
                            showClasse({
                              instituicao: params.instituicao.id,
                              cursoTutelado: params.cursoTutelado.id,
                              cursoClasse: params.cursoClasse.id,
                            }).url
                          }
                          data={{ turno: params.cursoClasseTurno.id }}
                        >
                          {params.cursoClasseTurno?.nome}
                        </Link>
                      ) : (
                        <span className="line-clamp-1 text-sm font-semibold text-primary">
                          {params.cursoClasseTurno?.nome}
                        </span>
                      )}
                    </BreadcrumbLink>
                  </BreadcrumbItem>

                  <BreadcrumbSeparator />

                  <BreadcrumbItem>
                    <BreadcrumbPage className="line-clamp-1 text-sm font-semibold text-secondary">
                      {turma.nome}
                    </BreadcrumbPage>
                  </BreadcrumbItem>
                </BreadcrumbList>
              </Breadcrumb>
            </CardTitle>

            <CardDescription>
              Gerir alunos e disciplinas desta turma no ano lectivo{' '}
              <span className="font-bold">
                {anosLectivos.find((ano) => ano.id === anoLectivoId)?.nome}
              </span>
            </CardDescription>
          </div>

          {/* Botões de acção */}
          <div className="flex shrink-0 flex-col gap-2 sm:flex-row sm:flex-wrap sm:justify-end">
            {/* Importação de pauta histórica */}
            {typeof onImportarHistorico === 'function' && (
              <Link
                href={`/dashboard/historico/importar/novo?turma_id=${encodeURIComponent(turma.id)}&ano_lectivo_id=${encodeURIComponent(anoLectivoId)}`}
              >
                <Button
                  size="sm"
                  variant="outline"
                  className="w-full justify-center hover:cursor-pointer sm:w-auto"
                >
                  <FileSpreadsheet className="mr-2 size-4" />
                  Importar pauta histórica
                </Button>
              </Link>
            )}

            {/* Voltar à classe */}
            {can.classe?.view && (
              <Button
                variant="outline"
                size="sm"
                className="w-full justify-center hover:cursor-pointer sm:w-auto"
                onClick={() =>
                  router.visit(
                    showClasse({
                      instituicao: params.instituicao.id,
                      cursoTutelado: params.cursoTutelado.id,
                      cursoClasse: params.cursoClasse.id,
                    }).url,
                  )
                }
              >
                <ArrowUpLeft className="shrink-0" />
                Voltar à classe
              </Button>
            )}

            {/* Editar turma */}
            {turma.can?.edit && (
              <Button
                size="sm"
                className="w-full justify-center hover:cursor-pointer sm:w-auto"
                onClick={(e) => {
                  e.stopPropagation();

                  router.visit(
                    editTurma({
                      instituicao: params.instituicao.id,
                      cursoTutelado: params.cursoTutelado.id,
                      cursoClasse: params.cursoClasse.id,
                      cursoClasseTurno: params.cursoClasseTurno.id,
                      turma: params.turma,
                    }).url + '?origem=classe',
                  );
                }}
              >
                Editar Turma
              </Button>
            )}

            {/* Confirmar matrículas - mobile */}
            {can.confirmarMatricula.viewAny && (
              <Button
                size="sm"
                variant="outline"
                className="w-full justify-center hover:cursor-pointer sm:hidden"
                onClick={() =>
                  router.visit(
                    index({
                      instituicao: params.instituicao.id,
                      cursoTutelado: params.cursoTutelado.id,
                      cursoClasse: params.cursoClasse.id,
                      cursoClasseTurno: params.cursoClasseTurno.id,
                      turma: params.turma,
                    }).url,
                  )
                }
              >
                Confirmar Matrículas
                <ArrowUpRight className="shrink-0" />
              </Button>
            )}

            {/* Menu de acções - desktop */}
            {can.confirmarMatricula.viewAny && (
              <div className="hidden sm:block">
                <DropdownMenu>
                  <DropdownMenuTrigger asChild>
                    <Button
                      variant="outline"
                      size="icon-sm"
                      className="hover:cursor-pointer"
                    >
                      <MoreHorizontalIcon />
                    </Button>
                  </DropdownMenuTrigger>

                  <DropdownMenuContent align="end" className="w-auto">
                    <DropdownMenuItem
                      className="hover:cursor-pointer"
                      onClick={() =>
                        router.visit(
                          index({
                            instituicao: params.instituicao.id,
                            cursoTutelado: params.cursoTutelado.id,
                            cursoClasse: params.cursoClasse.id,
                            cursoClasseTurno: params.cursoClasseTurno.id,
                            turma: params.turma,
                          }).url,
                        )
                      }
                    >
                      Confirmar Matrículas
                      <ArrowUpRight />
                    </DropdownMenuItem>
                  </DropdownMenuContent>
                </DropdownMenu>
              </div>
            )}
          </div>
        </div>
      </CardHeader>

      {/* Cards de métricas */}
      <div className="grid grid-cols-2 divide-x bg-muted/50 text-center">
        <div className="px-4 py-4">
          <p className="text-sm font-bold">
            {totalAlunos ??
              alunos?.meta?.total ??
              alunos?.total ??
              turma.alunos?.length ??
              0}
          </p>

          <p className="text-xs text-muted-foreground">
            Alunos nesta turma
          </p>
        </div>

        <div className="px-4 py-4">
          <p className="text-sm font-bold">
            {totalDisciplinas ??
              disciplinas?.meta?.total ??
              disciplinas?.total ??
              turma.curso_classe_turno?.classe_turno_disciplinas?.length ??
              0}
          </p>

          <p className="text-xs text-muted-foreground">
            Disciplinas lecionadas nesta turma
          </p>
        </div>
      </div>
    </Card>
  );
}
