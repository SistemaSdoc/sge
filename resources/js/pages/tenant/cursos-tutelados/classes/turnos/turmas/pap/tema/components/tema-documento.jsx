import {
  Accordion,
  AccordionContent,
  AccordionItem,
  AccordionTrigger,
} from '@/components/ui/accordion';
import { SecaoCorrecaoTema } from './secao-correcao-tema';
import {
  obterCorrecoesDoCampo,
  obterSecoesComCorrecoes,
} from './tema-correcoes';

export function TemaDocumento({
  grupoPap,
  correcoesTema = [],
  can,
  data,
  setData,
  processing,
  errors,
}) {
  /** Objectivos específicos limpos para apresentação numerada. */
  const objectivosEspecificos = String(grupoPap.objectivos_especificos ?? '')
    .split(/\r?\n/)
    .map((objectivo) => objectivo.replace(/^\s*\d+[\.\)]\s*/, '').trim())
    .filter(Boolean);

  /** Indica se o utilizador pode pedir correções como tutor ou coordenação. */
  const podeSolicitarCorrecoes = Boolean(
    can?.solicitarMelhoriaComoTutor || can?.solicitarMelhoria,
  );

  /** Secções onde foram pedidas correções. */
  const secoesComCorrecoesSolicitadas = obterSecoesComCorrecoes(correcoesTema);

  /** Secções abertas inicialmente; usa o tema e o estudo de caso como alternativa. */
  const secoesIniciais =
    secoesComCorrecoesSolicitadas.length > 0
      ? secoesComCorrecoesSolicitadas
      : ['tema', ...(grupoPap.estudo_caso ? ['estudo-caso'] : [])];

  /** Mostra o estudo de caso se houver conteúdo ou correções associadas. */
  const mostrarEstudoCaso =
    Boolean(grupoPap.estudo_caso) ||
    podeSolicitarCorrecoes ||
    obterCorrecoesDoCampo(correcoesTema, 'estudo_caso').length > 0;

  return (
    <article className="w-full min-w-0 px-1 py-4 sm:py-6">
      <Accordion
        type="multiple"
        defaultValue={secoesIniciais}
        className="w-full gap-2"
      >
        <AccordionItem
          value="tema"
          className="rounded-none border border-border"
        >
          <AccordionTrigger className="gap-3 border-0 px-3 py-3 hover:no-underline">
            Tema
          </AccordionTrigger>

          <AccordionContent className="pr-3 pb-3 pl-7">
            <h1 className="text-sm leading-snug font-semibold sm:text-sm">
              {grupoPap.tema_grupo || 'Tema por definir'}
            </h1>

            <SecaoCorrecaoTema
              correcoesTema={correcoesTema}
              campo="tema_grupo"
              label="Tema"
              podeSolicitarCorrecoes={podeSolicitarCorrecoes}
              correcoes={data.correcoes}
              setData={setData}
              disabled={processing}
              error={errors['correcoes.tema_grupo']}
            />
          </AccordionContent>
        </AccordionItem>

        {mostrarEstudoCaso && (
          <AccordionItem
            value="estudo-caso"
            className="rounded-none border border-border"
          >
            <AccordionTrigger className="gap-3 border-0 px-3 py-3 hover:no-underline">
              Estudo de caso
            </AccordionTrigger>

            <AccordionContent className="pr-3 pb-3 pl-7">
              <p className="text-sm leading-7 whitespace-pre-line">
                {grupoPap.estudo_caso || '—'}
              </p>

              <SecaoCorrecaoTema
                correcoesTema={correcoesTema}
                campo="estudo_caso"
                label="Estudo de caso"
                podeSolicitarCorrecoes={podeSolicitarCorrecoes}
                correcoes={data.correcoes}
                setData={setData}
                disabled={processing}
                error={errors['correcoes.estudo_caso']}
              />
            </AccordionContent>
          </AccordionItem>
        )}

        <AccordionItem
          value="problema"
          className="rounded-none border border-border"
        >
          <AccordionTrigger className="gap-3 border-0 px-3 py-3 hover:no-underline">
            Problema
          </AccordionTrigger>

          <AccordionContent className="pr-3 pb-3 pl-7">
            <p className="text-sm leading-7 whitespace-pre-line">
              {grupoPap.problema || '—'}
            </p>

            <SecaoCorrecaoTema
              correcoesTema={correcoesTema}
              campo="problema"
              label="Problema"
              podeSolicitarCorrecoes={podeSolicitarCorrecoes}
              correcoes={data.correcoes}
              setData={setData}
              disabled={processing}
              error={errors['correcoes.problema']}
            />
          </AccordionContent>
        </AccordionItem>

        <AccordionItem
          value="objectivo-geral"
          className="rounded-none border border-border"
        >
          <AccordionTrigger className="gap-3 border-0 px-3 py-3 hover:no-underline">
            Objectivo geral
          </AccordionTrigger>

          <AccordionContent className="pr-3 pb-3 pl-7">
            <p className="text-sm leading-7 whitespace-pre-line">
              {grupoPap.objectivo_geral || '—'}
            </p>

            <SecaoCorrecaoTema
              correcoesTema={correcoesTema}
              campo="objectivo_geral"
              label="Objectivo geral"
              podeSolicitarCorrecoes={podeSolicitarCorrecoes}
              correcoes={data.correcoes}
              setData={setData}
              disabled={processing}
              error={errors['correcoes.objectivo_geral']}
            />
          </AccordionContent>
        </AccordionItem>

        <AccordionItem
          value="objectivos-especificos"
          className="rounded-none border border-border"
        >
          <AccordionTrigger className="gap-3 border-0 px-3 py-3 hover:no-underline">
            Objectivos específicos
          </AccordionTrigger>

          <AccordionContent className="pr-3 pb-3 pl-7">
            {objectivosEspecificos.length > 0 ? (
              <ol className="space-y-2">
                {objectivosEspecificos.map((objectivo, indiceObjectivo) => (
                  <li
                    key={`${indiceObjectivo}-${objectivo}`}
                    className="flex gap-3 text-sm leading-6"
                  >
                    <span className="shrink-0 font-medium text-muted-foreground tabular-nums">
                      {indiceObjectivo + 1}.
                    </span>

                    <span>{objectivo}</span>
                  </li>
                ))}
              </ol>
            ) : (
              <p className="text-sm leading-7">—</p>
            )}

            <SecaoCorrecaoTema
              correcoesTema={correcoesTema}
              campo="objectivos_especificos"
              label="Objectivos específicos"
              podeSolicitarCorrecoes={podeSolicitarCorrecoes}
              correcoes={data.correcoes}
              setData={setData}
              disabled={processing}
              error={errors['correcoes.objectivos_especificos']}
            />
          </AccordionContent>
        </AccordionItem>
      </Accordion>
    </article>
  );
}
