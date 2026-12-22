import { Link, useForm, usePage } from '@inertiajs/react';
import { store as solicitarCorrecoesCoordenacaoColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Aprovacao/Coordenacao/SolicitarMelhoriaTemaPapController';
import { store as solicitarCorrecoesTutorColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Aprovacao/Tutor/SolicitarMelhoriaTemaPapController';
import { store as solicitarCorrecoesCoordenacaoInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/Aprovacao/Coordenacao/SolicitarMelhoriaTemaPapController';
import { store as solicitarCorrecoesTutorInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/Aprovacao/Tutor/SolicitarMelhoriaTemaPapController';
import { Button } from '@/components/ui/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import { FieldError } from '@/components/ui/field';
import { PapStatusBadge } from '@/pages/tenant/pap/components/pap-status-badge';
import { AprovacaoAcoes } from './aprovacao-acoes';
import { CAMPOS_CORRECAO } from './tema-correcoes';
import { TemaDocumento } from './tema-documento';
import { getTemaStatus } from './tema-status';

export function TemaEditorial({
  grupoPap,
  correcoesTema,
  statusAtual,
  params,
  can,
  podeEditarTema,
  urlEdicaoTema,
}) {
  /** Estados de aprovação partilhados pela página Inertia. */
  const { papStatuses } = usePage().props;

  /** Rota de submissão adequada ao contexto da instituição ou colégio. */
  const rotaCorrecoes = can?.solicitarMelhoria
    ? params?.colegio
      ? solicitarCorrecoesCoordenacaoColegio
      : solicitarCorrecoesCoordenacaoInstituicao
    : params?.colegio
      ? solicitarCorrecoesTutorColegio
      : solicitarCorrecoesTutorInstituicao;

  /**
   * `data` guarda os textos, `setData` atualiza-os, `post` submete o formulário,
   * `processing` indica o envio e `errors` contém os erros de validação.
   */
  const { data, setData, post, processing, errors } = useForm({
    correcoes: Object.fromEntries(
      CAMPOS_CORRECAO.map(({ campo }) => [campo, '']),
    ),
  });

  /** Indica se existe pelo menos um comentário com o mínimo de 10 caracteres. */
  const temComentarioValido = Object.values(data.correcoes).some(
    (textoCorrecao) => textoCorrecao.trim().length >= 10,
  );

  /** Indica se o tema aguarda a resposta dos alunos. */
  const aguardaRetornoAlunos =
    statusAtual === papStatuses.tema.melhoria_solicitada_tutor.value;
  const temAcoesCorrecao = Boolean(
    can?.solicitarMelhoriaComoTutor || can?.solicitarMelhoria,
  );
  const temAcoesAprovacao =
    statusAtual === papStatuses.tema.rascunho.value ||
    statusAtual === papStatuses.tema.submetido.value ||
    Boolean(can?.aprovar || can?.reprovar);
  const temSecaoAbaixoEstado =
    temAcoesCorrecao || temAcoesAprovacao || Boolean(podeEditarTema);

  /** Estado actual apresentado a todos os intervenientes. */
  const estadoTema = getTemaStatus(statusAtual, papStatuses.tema);

  /**
   * Submete as correções depois de confirmar os parâmetros da rota.
   */
  const submeterCorrecoes = (event) => {
    event.preventDefault();

    if (!params) {
      throw new Error(
        'Os parâmetros da rota de correção do tema não foram fornecidos.',
      );
    }

    post(rotaCorrecoes.url(params), {
      preserveState: 'errors',
      preserveScroll: false,
    });
  };

  return (
    <form
      onSubmit={submeterCorrecoes}
      className="mx-auto w-full max-w-6xl px-4 pt-4 pb-8 sm:px-6 sm:pt-6"
    >
      <div className="grid min-w-0 grid-cols-1 items-start gap-6 lg:grid-cols-3">
        <div className="min-w-0 space-y-2 lg:col-span-2">
          <header className="space-y-1">
            <h1 className="text-lg font-semibold tracking-tight">Proposta</h1>

            <p className="text-sm text-muted-foreground">
              {grupoPap?.nome_grupo
                ? `Acompanhe a proposta de tema de ${grupoPap.nome_grupo}.`
                : 'Consulte a proposta e o estado do tema do grupo.'}
            </p>
          </header>

          <TemaDocumento
            grupoPap={grupoPap}
            correcoesTema={correcoesTema}
            can={can}
            data={data}
            setData={setData}
            processing={processing}
            errors={errors}
          />
        </div>

        <aside className="min-w-0 lg:sticky lg:top-20 lg:col-span-1 lg:self-start">
          <Card className="gap-0 rounded-none py-0 ring-1 ring-border">
            <CardHeader className="border-b border-border px-3 pt-3">
              <CardTitle className="font-semibold">Ações</CardTitle>
              <CardDescription>
                {aguardaRetornoAlunos
                  ? 'Aguardando o retorno dos alunos com a nova versão.'
                  : 'Reveja a proposta e escolha a ação adequada ao estado atual.'}
              </CardDescription>
            </CardHeader>

            <CardContent
              className={
                temSecaoAbaixoEstado ? 'border-b border-border p-3' : 'p-3'
              }
            >
              <div className="flex flex-wrap items-center gap-2">
                <span className="text-sm text-muted-foreground">
                  Estado actual:
                </span>
                <PapStatusBadge config={estadoTema} />
              </div>
            </CardContent>

            {temSecaoAbaixoEstado && (
              <CardContent className="space-y-3 p-3">
                {temAcoesCorrecao && (
                  <div className="space-y-2">
                    {errors.correcoes && (
                      <FieldError>{errors.correcoes}</FieldError>
                    )}

                    <Button
                      type="submit"
                      variant="outline"
                      className="w-full hover:cursor-pointer"
                      disabled={processing || !temComentarioValido}
                    >
                      {processing
                        ? 'A enviar correções...'
                        : 'Solicitar correções'}
                    </Button>
                  </div>
                )}

                <AprovacaoAcoes
                  statusAtual={statusAtual}
                  params={params}
                  can={can}
                  isStacked
                />

                {podeEditarTema && (
                  <Button asChild className="w-full hover:cursor-pointer">
                    <Link href={urlEdicaoTema}>
                      {statusAtual === papStatuses.tema.rascunho.value
                        ? 'Definir tema'
                        : statusAtual === papStatuses.tema.reprovado.value
                          ? 'Definir novo tema'
                          : 'Fazer correções'}
                    </Link>
                  </Button>
                )}
              </CardContent>
            )}
          </Card>
        </aside>
      </div>
    </form>
  );
}
