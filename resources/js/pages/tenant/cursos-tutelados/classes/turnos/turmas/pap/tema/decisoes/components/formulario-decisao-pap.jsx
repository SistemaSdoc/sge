import { Link, router, useForm } from '@inertiajs/react';
import {
  ArrowUpLeft,
  CheckCircle,
  MessageSquareText,
  XCircle,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import {
  Field,
  FieldError,
  FieldGroup,
  FieldLabel,
  FieldSet,
} from '@/components/ui/field';
import { Textarea } from '@/components/ui/textarea';
import { store as aprovarTemaCoordenacaoInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/Aprovacao/Coordenacao/AprovarTemaPapController';
import { store as reprovarTemaCoordenacaoInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/Aprovacao/Coordenacao/ReprovarTemaPapController';
import { store as solicitarMelhoriaCoordenacaoInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/Aprovacao/Coordenacao/SolicitarMelhoriaTemaPapController';
import { store as aprovarTemaTutorInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/Aprovacao/Tutor/AprovarTemaPapController';
import { store as solicitarMelhoriaTutorInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/Aprovacao/Tutor/SolicitarMelhoriaTemaPapController';
import { index as temaInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/TemaPapController';
import { store as aprovarTemaCoordenacaoColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Aprovacao/Coordenacao/AprovarTemaPapController';
import { store as reprovarTemaCoordenacaoColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Aprovacao/Coordenacao/ReprovarTemaPapController';
import { store as solicitarMelhoriaCoordenacaoColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Aprovacao/Coordenacao/SolicitarMelhoriaTemaPapController';
import { store as aprovarTemaTutorColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Aprovacao/Tutor/AprovarTemaPapController';
import { store as solicitarMelhoriaTutorColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Aprovacao/Tutor/SolicitarMelhoriaTemaPapController';
import { show as showGrupoPapColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/GrupoPapController';
import { CAMPOS_CORRECAO } from '../../components/tema-correcoes';

const CONFIG = {
  coordenacao: {
    campo: 'comentario',
    campoLabel: 'Comentário',
    placeholder: 'Adicione um comentário opcional para a coordenação...',
    campoDescricao:
      'O comentário é opcional e ficará registado no histórico da aprovação.',
    confirmacao: 'Enviar para coordenação',
    minimumLength: 0,
    required: false,
    icon: CheckCircle,
  },
  melhoria: {
    campos: CAMPOS_CORRECAO,
    campoLabel: 'Correções por secção',
    campoDescricao:
      'Indique, em cada secção aplicável, o que os alunos devem corrigir. Pelo menos uma observação é obrigatória.',
    confirmacao: 'Solicitar correções',
    minimumLength: 10,
    required: true,
    icon: MessageSquareText,
  },
  melhoriaCoordenacao: {
    campos: CAMPOS_CORRECAO,
    campo: 'recomendacao',
    campoLabel: 'Recomendação geral',
    placeholder: 'Descreva as recomendações de melhoria...',
    campoDescricao:
      'Indique as correções por secção e acrescente uma recomendação geral para o grupo.',
    confirmacao: 'Solicitar correções',
    minimumLength: 10,
    required: true,
    icon: MessageSquareText,
  },
  aprovarCoordenacao: {
    campo: 'comentario',
    campoLabel: 'Comentário',
    placeholder: 'Comentário opcional...',
    campoDescricao:
      'O comentário é opcional e ficará registado no histórico da aprovação.',
    confirmacao: 'Aprovar tema',
    minimumLength: 0,
    required: false,
    icon: CheckCircle,
  },
  reprovarCoordenacao: {
    campo: 'motivo',
    campoLabel: 'Motivo da reprovação',
    placeholder: 'Informe o motivo da reprovação...',
    campoDescricao:
      'O motivo será partilhado com o grupo e ficará registado no histórico.',
    confirmacao: 'Reprovar tema',
    minimumLength: 10,
    required: true,
    icon: XCircle,
  },
};

export default function FormularioDecisaoPap({
  grupoPap,
  routeContext,
  routeParams,
  redirectAfterSuccess = false,
  tipo,
}) {
  const config = CONFIG[tipo];
  const Icon = config.icon;
  const routes = {
    instituicao: {
      back: temaInstituicao,
      actions: {
        aprovarCoordenacao: aprovarTemaCoordenacaoInstituicao,
        reprovarCoordenacao: reprovarTemaCoordenacaoInstituicao,
        melhoriaCoordenacao: solicitarMelhoriaCoordenacaoInstituicao,
        coordenacao: aprovarTemaTutorInstituicao,
        melhoria: solicitarMelhoriaTutorInstituicao,
      },
    },
    colegio: {
      back: showGrupoPapColegio,
      actions: {
        aprovarCoordenacao: aprovarTemaCoordenacaoColegio,
        reprovarCoordenacao: reprovarTemaCoordenacaoColegio,
        melhoriaCoordenacao: solicitarMelhoriaCoordenacaoColegio,
        coordenacao: aprovarTemaTutorColegio,
        melhoria: solicitarMelhoriaTutorColegio,
      },
    },
  }[routeContext];
  const submitRoute = routes?.actions[tipo];

  if (!routes || !submitRoute) {
    throw new Error(
      `Rota de decisão PAP inválida para o contexto "${routeContext}" e tipo "${tipo}".`,
    );
  }

  const submitUrl = submitRoute.url(routeParams);

  const backUrl = routes.back.url(
    routeContext === 'instituicao' ? grupoPap.id : routeParams,
  );

  const dadosIniciais = {
    ...(config.campos
      ? {
          correcoes: Object.fromEntries(
            config.campos.map(({ campo }) => [campo, '']),
          ),
        }
      : {}),
    ...(config.campo ? { [config.campo]: '' } : {}),
  };

  const { data, setData, post, processing, errors } = useForm(dadosIniciais);

  const comentario = config.campo ? data[config.campo] : '';
  const temCorrecoesValidas = config.campos
    ? Object.values(data.correcoes).some(
        (valor) => valor.trim().length >= config.minimumLength,
      )
    : true;
  const temComentarioValido =
    !config.required ||
    !config.campo ||
    comentario.trim().length >= config.minimumLength;
  const temConteudoValido = temCorrecoesValidas && temComentarioValido;

  const objectivosEspecificos = String(grupoPap.objectivos_especificos ?? '')
    .split(/\r?\n/)
    .map((objectivo) => objectivo.replace(/^\s*\d+[.)]\s*/, '').trim())
    .filter(Boolean);

  const submeter = (event) => {
    event.preventDefault();
    post(submitUrl, {
      onSuccess: () => {
        if (redirectAfterSuccess) {
          router.visit(backUrl);
        }
      },
    });
  };

  return (
    <div className="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
      <div className="grid min-w-0 grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1.35fr)_minmax(20rem,0.85fr)]">
        <article className="mx-auto w-full max-w-3xl min-w-0 space-y-5 px-1 py-4 sm:py-6 lg:max-h-[calc(100dvh-4rem)] lg:overflow-y-auto">
          <header className="space-y-4 border-b pb-5">
            <div className="space-y-1">
              <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                Proposta de tema PAP
              </p>

              <h1 className="text-xl leading-snug font-semibold sm:text-2xl">
                {grupoPap.tema_grupo || 'Tema por definir'}
              </h1>

              {grupoPap.estudo_caso && (
                <p className="text-sm text-muted-foreground">
                  Estudo de caso: {grupoPap.estudo_caso}
                </p>
              )}
            </div>
          </header>

          <div className="space-y-6">
            <section className="space-y-2">
              <h2 className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                Problema
              </h2>

              <p className="text-sm leading-7 whitespace-pre-line">
                {grupoPap.problema || '—'}
              </p>
            </section>

            <section className="space-y-2">
              <h2 className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                Objectivo geral
              </h2>

              <p className="text-sm leading-7 whitespace-pre-line">
                {grupoPap.objectivo_geral || '—'}
              </p>
            </section>

            <section className="space-y-3 pt-5">
              <h2 className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                Objectivos específicos
              </h2>

              {objectivosEspecificos.length > 0 ? (
                <ol className="space-y-2">
                  {objectivosEspecificos.map((objectivo, index) => (
                    <li
                      key={`${index}-${objectivo}`}
                      className="flex gap-3 text-sm leading-6"
                    >
                      <span className="shrink-0 font-medium text-muted-foreground tabular-nums">
                        {index + 1}.
                      </span>

                      <span>{objectivo}</span>
                    </li>
                  ))}
                </ol>
              ) : (
                <p className="text-sm leading-7">—</p>
              )}
            </section>
          </div>
        </article>

        <Card className="min-w-0 lg:sticky lg:top-20 lg:self-start">
          <CardHeader className="border-b">
            <CardTitle>{config.campoLabel}</CardTitle>

            <CardDescription>{config.campoDescricao}</CardDescription>
          </CardHeader>

          <CardContent>
            <form onSubmit={submeter} className="space-y-5">
              <FieldGroup>
                <FieldSet>
                  {config.campos && (
                    <>
                      {config.campos.map(({ campo, label }) => (
                        <Field key={campo}>
                          <FieldLabel htmlFor={`correcoes.${campo}`}>
                            {label}
                          </FieldLabel>

                          <Textarea
                            id={`correcoes.${campo}`}
                            rows={4}
                            maxLength={2000}
                            value={data.correcoes[campo]}
                            onChange={(event) =>
                              setData('correcoes', {
                                ...data.correcoes,
                                [campo]: event.target.value,
                              })
                            }
                            placeholder={`Indique as correções necessárias em ${label.toLowerCase()}...`}
                            disabled={processing}
                            aria-invalid={Boolean(errors[`correcoes.${campo}`])}
                          />

                          {errors[`correcoes.${campo}`] && (
                            <FieldError>
                              {errors[`correcoes.${campo}`]}
                            </FieldError>
                          )}
                        </Field>
                      ))}

                      {errors.correcoes && (
                        <FieldError>{errors.correcoes}</FieldError>
                      )}
                    </>
                  )}

                  {config.campo && (
                    <Field>
                      <FieldLabel htmlFor={config.campo}>
                        {config.campoLabel}
                        {config.required ? ' *' : ' (opcional)'}
                      </FieldLabel>

                      <Textarea
                        id={config.campo}
                        rows={config.campos ? 4 : 10}
                        maxLength={2000}
                        className={
                          config.campos
                            ? undefined
                            : 'min-h-56 resize-y text-base leading-7 sm:min-h-72'
                        }
                        value={comentario}
                        onChange={(event) =>
                          setData(config.campo, event.target.value)
                        }
                        placeholder={config.placeholder}
                        disabled={processing}
                        required={config.required}
                        aria-invalid={Boolean(errors[config.campo])}
                      />

                      {errors[config.campo] && (
                        <FieldError>{errors[config.campo]}</FieldError>
                      )}
                    </Field>
                  )}

                  <Field>
                    <Button
                      type="submit"
                      className="w-full hover:cursor-pointer"
                      disabled={processing || !temConteudoValido}
                    >
                      {processing ? 'A processar...' : config.confirmacao}
                    </Button>

                    <Button
                      asChild
                      variant="outline"
                      className="w-full hover:cursor-pointer"
                      disabled={processing}
                    >
                      <Link href={backUrl}>
                        <ArrowUpLeft className="size-4" />
                        Voltar ao tema
                      </Link>
                    </Button>
                  </Field>
                </FieldSet>
              </FieldGroup>
            </form>
          </CardContent>
        </Card>
      </div>
    </div>
  );
}
