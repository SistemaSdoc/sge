import { Link } from '@inertiajs/react';
import { Download, Dot } from 'lucide-react';
import {
  Accordion,
  AccordionContent,
  AccordionItem,
  AccordionTrigger,
} from '@/components/ui/accordion';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
  Card,
  CardAction,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import { FEEDBACK_CONFIG } from './feedback-config';

export function VersaoCard({
  versao,
  isActual = false,
  canDownload,
  downloadUrl,
  visualizarUrl,
  getDownloadCorrecaoUrl,
}) {
  const dataSubmissao = new Date(versao.created_at);

  return (
    <Card className="gap-0 rounded-none py-0 ring-1 ring-border">
      <CardHeader className="flex flex-col gap-3 px-3 py-3 sm:flex-row sm:items-center sm:justify-between">
        <div className="min-w-0 flex-1 space-y-1">
          <div className="flex min-w-0 flex-nowrap items-center gap-x-1">
            <CardTitle className="min-w-0 flex-1 truncate text-sm font-medium">
              {versao.nome_original}
            </CardTitle>

            {isActual && (
              <>
                <Dot className="size-4 shrink-0 text-muted-foreground" />

                <Badge variant="outline" className="shrink-0 text-xs">
                  Versão actual
                </Badge>
              </>
            )}
          </div>

          <CardDescription className="flex flex-wrap items-center gap-x-1 gap-y-1">
            <span>{versao.submetido_por ?? 'Utilizador'}</span>

            <Dot className="size-4 shrink-0" />

            <time dateTime={dataSubmissao.toISOString()}>
              {dataSubmissao.toLocaleString('pt-PT', {
                day: '2-digit',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
              })}
            </time>
          </CardDescription>
        </div>

        {canDownload && (
          <CardAction className="grid w-full grid-cols-2 gap-2 sm:flex sm:w-auto">
            <Button
              variant="outline"
              size="xs"
              className="w-full sm:w-auto"
              asChild
            >
              <Link
                href={visualizarUrl}
                target="_blank"
                rel="noopener noreferrer"
              >
                Abir PDF
              </Link>
            </Button>

            <Button
              variant="outline"
              size="xs"
              className="w-full sm:w-auto"
              asChild
            >
              <Link
                href={downloadUrl}
                target="_blank"
                rel="noopener noreferrer"
              >
                Baixar
              </Link>
            </Button>
          </CardAction>
        )}
      </CardHeader>

      {versao.feedbacks?.length > 0 && (
        <>
          <Separator />

          <CardContent className="bg-muted/50 px-3 py-3">
            <Accordion
              type="multiple"
              defaultValue={
                isActual
                  ? versao.feedbacks
                      .filter(
                        (feedback) =>
                          Boolean(feedback.comentario?.trim()) ||
                          feedback.tem_ficheiro_correcao,
                      )
                      .map((feedback) => String(feedback.id))
                  : []
              }
            >
              {versao.feedbacks.map((feedback) => {
                const config = FEEDBACK_CONFIG[feedback.tipo] ?? {};

                const dataFeedback = new Date(feedback.created_at);

                const temConteudo =
                  Boolean(feedback.comentario?.trim()) ||
                  feedback.tem_ficheiro_correcao;

                const cabecalho = (
                  <span className="flex min-w-0 flex-1 flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <span className="text-xs font-semibold">
                      {config.label ?? 'Comentário'}
                    </span>

                    <span className="text-xs text-muted-foreground">
                      <time dateTime={feedback.created_at}>
                        {dataFeedback.toLocaleString('pt-PT', {
                          day: '2-digit',
                          month: 'short',
                          year: 'numeric',
                          hour: '2-digit',
                          minute: '2-digit',
                        })}
                      </time>
                    </span>
                  </span>
                );

                if (!temConteudo) {
                  return (
                    <div
                      key={feedback.id}
                      className="-mx-3 px-3 not-last:border-b"
                    >
                      <div className="flex items-start justify-between gap-3 py-2">
                        {cabecalho}
                      </div>
                    </div>
                  );
                }

                return (
                  <AccordionItem
                    key={feedback.id}
                    value={String(feedback.id)}
                    className="-mx-3 px-3"
                  >
                    <AccordionTrigger className="gap-3 py-2 hover:no-underline">
                      {cabecalho}
                    </AccordionTrigger>

                    <AccordionContent className="pb-3 pl-0 [&_p:not(:last-child)]:mb-1">
                      <blockquote className="relative pl-4">
                        <span
                          aria-hidden="true"
                          className="absolute inset-y-1 left-2 w-0.5 bg-muted-foreground/50"
                        />

                        {feedback.comentario && (
                          <p className="text-xs leading-6 whitespace-pre-line text-muted-foreground">
                            {feedback.comentario}
                          </p>
                        )}

                        {feedback.tem_ficheiro_correcao && (
                          <a
                            href={getDownloadCorrecaoUrl(feedback.id)}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="inline-flex items-center gap-1 text-xs text-primary underline-offset-2 hover:underline"
                          >
                            <Download className="size-3" />

                            {feedback.nome_original_correcao ??
                              'Descarregar PDF com correcções'}
                          </a>
                        )}
                      </blockquote>
                    </AccordionContent>
                  </AccordionItem>
                );
              })}
            </Accordion>
          </CardContent>
        </>
      )}
    </Card>
  );
}
