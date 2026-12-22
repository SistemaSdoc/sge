import { RotateCcw } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardFooter,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import {
  Accordion,
  AccordionContent,
  AccordionItem,
  AccordionTrigger,
} from '@/components/ui/accordion';
import { ScrollArea } from '@/components/ui/scroll-area';
import { FiltrosContexto } from './filtros-contexto';
import { FiltrosEstado } from './filtros-estado';
import { FiltrosTurmaTutor } from './filtros-turma-tutor';

export function FiltrosPap({
  can = {},
  instituicoes = [],
  cursosFiltro = [],
  anosLectivos = [],
  turmasFiltro = [],
  tutoresFiltro = [],
  statusOptions = [],
  filters = {},
  isTemas,
  onFilterChange,
  onClearFilters,
}) {
  const temFiltrosContexto =
    can.selecionarInstituicao ||
    cursosFiltro.length > 0 ||
    can.selecionarAnoLectivo;

  return (
    <Card className="h-full min-h-0 gap-0 self-stretch rounded-none border-0 border-b border-border bg-transparent ring-0 min-[861px]:border-r min-[861px]:border-b-0">
      <CardHeader className="border-b">
        <div>
          <CardTitle>Filtros</CardTitle>
          <CardDescription>
            Filtre os temas e trabalhos listados.
          </CardDescription>
        </div>
      </CardHeader>

      <CardContent className="min-h-0 flex-1">
        <ScrollArea className="-mx-4 h-full min-h-0 w-[calc(100%+2rem)] [&>[data-slot=scroll-area-scrollbar][data-orientation=vertical]]:w-2">
          <Accordion
            type="multiple"
            defaultValue={['contexto']}
            className="w-full"
          >
            {temFiltrosContexto && (
              <AccordionItem
                value="contexto"
                className="border-b border-border"
              >
                <AccordionTrigger className="px-4 py-3 hover:bg-transparent hover:no-underline">
                  <span className="flex flex-col items-start gap-0.5">
                    <span>Contexto</span>
                    <span className="text-xs font-normal text-muted-foreground">
                      Instituição, curso e ano letivo.
                    </span>
                  </span>
                </AccordionTrigger>

                <AccordionContent className="px-4 pb-4">
                  <FiltrosContexto
                    can={can}
                    instituicoes={instituicoes}
                    cursosFiltro={cursosFiltro}
                    anosLectivos={anosLectivos}
                    filters={filters}
                    onInstituicaoChange={(value) =>
                      onFilterChange('instituicao_id', value, {
                        curso_id: 'todos',
                        turma_id: 'todas',
                        tutor_id: 'todos',
                      })
                    }
                    onCursoChange={(value) =>
                      onFilterChange('curso_id', value, {
                        turma_id: 'todas',
                        tutor_id: 'todos',
                      })
                    }
                    onAnoLectivoChange={(value) =>
                      onFilterChange('ano_lectivo_id', value, {
                        turma_id: 'todas',
                        tutor_id: 'todos',
                      })
                    }
                  />
                </AccordionContent>
              </AccordionItem>
            )}

            <AccordionItem
              value="turma-tutor"
              className="border-b border-border"
            >
              <AccordionTrigger className="px-4 py-3 hover:bg-transparent hover:no-underline">
                <span className="flex flex-col items-start gap-0.5">
                  <span>Turma e tutor</span>
                  <span className="text-xs font-normal text-muted-foreground">
                    Escolha a turma ou o tutor responsável.
                  </span>
                </span>
              </AccordionTrigger>

              <AccordionContent className="px-4 pb-4">
                <FiltrosTurmaTutor
                  turmas={turmasFiltro}
                  tutores={tutoresFiltro}
                  filters={filters}
                  onTurmaChange={(value) => onFilterChange('turma_id', value)}
                  onTutorChange={(value) => onFilterChange('tutor_id', value)}
                />
              </AccordionContent>
            </AccordionItem>

            <AccordionItem value="estado" className="border-b border-border">
              <AccordionTrigger className="px-4 py-3 hover:bg-transparent hover:no-underline">
                <span className="flex flex-col items-start gap-0.5">
                  <span>
                    {isTemas ? 'Estado do tema' : 'Estado do trabalho'}
                  </span>
                  <span className="text-xs font-normal text-muted-foreground">
                    Filtre pelo estado actual.
                  </span>
                </span>
              </AccordionTrigger>

              <AccordionContent className="px-4 pb-4">
                <FiltrosEstado
                  options={statusOptions}
                  value={filters.status}
                  isTemas={isTemas}
                  onChange={(value) => onFilterChange('status', value)}
                />
              </AccordionContent>
            </AccordionItem>
          </Accordion>
        </ScrollArea>
      </CardContent>

      <CardFooter className="justify-end">
        <Button
          type="button"
          variant="outline"
          className="w-full hover:cursor-pointer"
          onClick={onClearFilters}
        >
          <RotateCcw data-icon="inline-start" />
          Limpar filtros
        </Button>
      </CardFooter>
    </Card>
  );
}
