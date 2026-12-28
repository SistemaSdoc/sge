import {
  Card,
  CardContent,
  CardDescription,
  CardFooter,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { RotateCcw } from 'lucide-react';
import {
  Accordion,
  AccordionContent,
  AccordionItem,
  AccordionTrigger,
} from '@/components/ui/accordion';
import { ScrollArea } from '@/components/ui/scroll-area';
import { FiltrosContexto } from './filtros-contexto';
import { FiltrosTurmaTutor } from './filtros-turma-tutor';
import { FiltrosEstado } from './filtros-estado';

/** Apresenta os filtros da listagem PAP organizados em grupos expansíveis. */
export function FiltrosGrupos({
  can = {},
  instituicoes = [],
  cursosFiltro = [],
  anosLectivos = [],
  turmasFiltro = [],
  tutoresFiltro = [],
  filters = {},
  resumo,
  onInstituicaoChange,
  onCursoChange,
  onAnoLectivoChange,
  onTurmaChange,
  onTutorChange,
  onEstadoChange,
  onLimparFiltros,
}) {
  const temFiltrosContexto =
    can?.selecionarInstituicao ||
    cursosFiltro.length > 0 ||
    can?.selecionarAnoLectivo;

  return (
    <Card className="h-full min-h-0 gap-0 self-stretch rounded-none border-0 border-b border-border bg-transparent ring-0 min-[861px]:border-r min-[861px]:border-b-0">
      <CardHeader className="border-b">
        <div>
          <CardTitle>Filtros</CardTitle>
          <CardDescription>Filtre os grupos listados.</CardDescription>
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
                      Filtre por instituição, curso ou ano letivo.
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
                    onInstituicaoChange={onInstituicaoChange}
                    onCursoChange={onCursoChange}
                    onAnoLectivoChange={onAnoLectivoChange}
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
                  onTurmaChange={onTurmaChange}
                  onTutorChange={onTutorChange}
                />
              </AccordionContent>
            </AccordionItem>

            <AccordionItem value="estado" className="border-b border-border">
              <AccordionTrigger className="px-4 py-3 hover:bg-transparent hover:no-underline">
                <span className="flex flex-col items-start gap-0.5">
                  <span>Estado do grupo</span>
                  <span className="text-xs font-normal text-muted-foreground">
                    Grupos sem tutor, sem projeto ou com tema aprovado.
                  </span>
                </span>
              </AccordionTrigger>

              <AccordionContent className="px-4 pb-4">
                <FiltrosEstado
                  resumo={resumo}
                  filters={filters}
                  onEstadoChange={onEstadoChange}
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
          onClick={onLimparFiltros}
        >
          <RotateCcw data-icon="inline-start" />
          Limpar filtros
        </Button>
      </CardFooter>
    </Card>
  );
}
