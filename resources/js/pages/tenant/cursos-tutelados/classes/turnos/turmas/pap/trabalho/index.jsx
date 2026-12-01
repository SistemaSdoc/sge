import { router, usePage } from '@inertiajs/react';
import {
  AlertCircle,
  CheckCircle,
  ChevronDown,
  ChevronUp,
  FileText,
  Upload,
  XCircle,
} from 'lucide-react';
import { useState } from 'react';
import { store as submeter } from '@/actions/App/Http/Controllers/Tenant/Pap/Trabalho/SubmeterTrabalhoPapController';
import { store as aprovarComoTutor } from '@/actions/App/Http/Controllers/Tenant/Pap/Trabalho/Tutor/AprovarTrabalhoPapController';
import { store as solicitarCorrecaoComoTutor } from '@/actions/App/Http/Controllers/Tenant/Pap/Trabalho/Tutor/SolicitarCorrecaoTrabalhoPapController';
import { store as aprovarComoCoordenacao } from '@/actions/App/Http/Controllers/Tenant/Pap/Trabalho/Coordenacao/AprovarTrabalhoPapController';
import { store as solicitarCorrecaoComoCoordenacao } from '@/actions/App/Http/Controllers/Tenant/Pap/Trabalho/Coordenacao/SolicitarCorrecaoTrabalhoPapController';
import {
  download,
  visualizar,
  downloadCorrecao,
} from '@/actions/App/Http/Controllers/Tenant/Pap/Trabalho/TrabalhoPapController';
import { useDialog } from '@/hooks/use-dialog';
import { ModalDecisao } from './components/modal-decisao';
import { getModalDecisaoConfig } from './components/modal-decisao-config';
import { VersaoCard } from './components/versao-card';
import { getStatusTrabalho } from '@/pages/tenant/pap/config/status-trabalho';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import PapGroupLayout from '@/layouts/pap-group/index';
import { show as mobileHeaderPapShow } from '@/routes/tenant/dashboard/instituicoes/cursos-tutelados/classes/turnos/turmas/pap';
import { setMobileHeader } from '@/utils/mobile-header';

const VERSOES_VISIVEIS = 3;

function Trabalho({ grupoPap, params, trabalho, can, errors = {} }) {
  const { openForm, closeDialog } = useDialog();
  const { trabalho: estadosTrabalho } = usePage().props.papStatuses;
  const [ficheiro, setFicheiro] = useState(null);
  const [loadingSubmissao, setLoadingSubmissao] = useState(false);
  const [verTodasVersoes, setVerTodasVersoes] = useState(false);

  if (!trabalho) {
    const mobileHeaderPage = usePage().props;
    setMobileHeader({
      title: 'Trabalho',
      backUrl: mobileHeaderPapShow.url(
        mobileHeaderPage.grupoPap?.id ??
          mobileHeaderPage.form?.grupoPap?.id ??
          mobileHeaderPage.params?.grupoPap ??
          mobileHeaderPage.grupo?.id,
      ),
    });
    return (
      <div className="mx-auto w-full max-w-6xl p-4 sm:p-6">
        <Card>
          <CardContent className="flex flex-col items-center gap-3 py-12 text-center">
            <FileText className="size-10 text-muted-foreground/40" />
            <p className="text-sm text-muted-foreground">
              O trabalho ainda não está disponível.
            </p>
          </CardContent>
        </Card>
      </div>
    );
  }

  const statusConfig = getStatusTrabalho(trabalho.status, estadosTrabalho);
  const StatusIcon = statusConfig.icon;
  const versoesOrdenadas = [...trabalho.versoes].reverse();
  const versoesMostradas = verTodasVersoes
    ? versoesOrdenadas
    : versoesOrdenadas.slice(0, VERSOES_VISIVEIS);
  const ultimaCorrecao = trabalho.versoes
    .flatMap((versao) => versao.feedbacks ?? [])
    .filter((feedback) =>
      ['correcao_tutor', 'correcao_coordenacao'].includes(feedback.tipo),
    )
    .at(-1);
  const podeSubmeter =
    can?.submeter &&
    [
      estadosTrabalho.pendente_entrega.value,
      estadosTrabalho.correcao_tutor.value,
      estadosTrabalho.correcao_coordenacao.value,
    ].includes(trabalho.status);

  const handleSubmeter = () => {
    if (!ficheiro) {
      return;
    }

    setLoadingSubmissao(true);

    const formData = new FormData();
    formData.append('ficheiro', ficheiro);

    router.post(submeter.url(params), formData, {
      forceFormData: true,
      onSuccess: () => {
        setFicheiro(null);
        setLoadingSubmissao(false);
      },
      onError: () => setLoadingSubmissao(false),
    });
  };

  const abrirModal = (tipo) => {
    const config = getModalDecisaoConfig(tipo);

    openForm({
      title: config.titulo,
      description: config.descricao,
      size: 'md',
      content: (
        <ModalDecisao
          action={tipo}
          onCancel={closeDialog}
          onConfirmar={(comentario, ficheiroCorrecao, callbacks) =>
            confirmarDecisao(tipo, comentario, ficheiroCorrecao, callbacks)
          }
          minimumCommentLength={10}
          validateOnSubmit
        />
      ),
    });
  };

  const confirmarDecisao = (tipo, comentario, ficheiroCorrecao, callbacks) => {
    const rotas = {
      aprovarTutor: aprovarComoTutor.url(params),
      correcaoTutor: solicitarCorrecaoComoTutor.url(params),
      aprovarCoordenacao: aprovarComoCoordenacao.url(params),
      correcaoCoordenacao: solicitarCorrecaoComoCoordenacao.url(params),
    };
    const payloads = {
      aprovarTutor: { comentario: comentario || '' },
      correcaoTutor: { comentario },
      aprovarCoordenacao: { comentario: comentario || '' },
      correcaoCoordenacao: { comentario },
    };
    const rota = rotas[tipo];
    const payload = payloads[tipo];

    if (!rota || !payload) {
      throw new Error(`Acção de trabalho inválida: ${tipo}`);
    }

    const formData = new FormData();
    Object.entries(payload).forEach(([chave, valor]) => {
      formData.append(chave, valor);
    });

    if (ficheiroCorrecao) {
      formData.append('ficheiro', ficheiroCorrecao);
    }

    router.post(rota, formData, {
      forceFormData: true,
      preserveScroll: true,
      onSuccess: callbacks.onSuccess,
      onError: callbacks.onError,
    });
  };

  return (
    <div className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
      <Card className="gap-0">
        <CardHeader className="border-b">
          <div className="flex items-center justify-between gap-3">
            <div className="space-y-1">
              <CardTitle>Trabalho PAP</CardTitle>
              <CardDescription>{grupoPap?.nome_grupo}</CardDescription>
            </div>
            <Badge
              variant="outline"
              className={`gap-1.5 text-xs font-normal ${statusConfig.badge}`}
            >
              <StatusIcon className="size-3.5" />
              {statusConfig.label}
            </Badge>
          </div>
        </CardHeader>

        <CardContent className="space-y-4 pt-6">
          {[
            estadosTrabalho.correcao_tutor.value,
            estadosTrabalho.correcao_coordenacao.value,
          ].includes(trabalho.status) &&
            ultimaCorrecao && (
              <Alert>
                <AlertCircle className="size-4" />
                <AlertTitle>
                  {trabalho.status === estadosTrabalho.correcao_tutor.value
                    ? 'O professor tutor solicitou correções'
                    : 'A coordenação solicitou correções'}
                </AlertTitle>
                <AlertDescription className="mt-1 text-sm">
                  {ultimaCorrecao.comentario ?? 'Sem comentário adicional.'}
                </AlertDescription>
              </Alert>
            )}

          {trabalho.status === estadosTrabalho.aprovado.value && (
            <Alert>
              <CheckCircle className="size-4 text-green-600" />
              <AlertTitle className="text-green-700">
                Trabalho aprovado
              </AlertTitle>
              <AlertDescription className="text-sm text-green-600">
                Aprovado por {trabalho.aprovado_por} em{' '}
                {new Date(trabalho.data_aprovacao).toLocaleString('pt-PT', {
                  day: '2-digit',
                  month: 'long',
                  year: 'numeric',
                })}
              </AlertDescription>
            </Alert>
          )}

          {trabalho.status === estadosTrabalho.reprovado.value && (
            <Alert variant="destructive">
              <XCircle className="size-4" />
              <AlertTitle>Trabalho reprovado</AlertTitle>
              <AlertDescription className="text-sm">
                {ultimaCorrecao?.comentario ?? 'Sem comentário adicional.'}
              </AlertDescription>
            </Alert>
          )}

          {podeSubmeter && (
            <div className="space-y-3 border p-4">
              <p className="text-sm font-medium">
                {trabalho.status === estadosTrabalho.pendente_entrega.value
                  ? 'Submete o trabalho em formato PDF'
                  : 'Submete a versão corrigida em formato PDF'}
              </p>
              <div className="space-y-1.5">
                <Label htmlFor="ficheiro-trabalho">Ficheiro PDF</Label>
                <Input
                  id="ficheiro-trabalho"
                  type="file"
                  accept=".pdf"
                  onChange={(event) =>
                    setFicheiro(event.target.files?.[0] ?? null)
                  }
                />
                {ficheiro && (
                  <p className="text-xs text-muted-foreground">
                    {ficheiro.name} ({(ficheiro.size / 1024 / 1024).toFixed(2)}{' '}
                    MB)
                  </p>
                )}
                {errors.ficheiro && (
                  <p className="text-sm text-destructive">{errors.ficheiro}</p>
                )}
              </div>
              <div className="flex justify-end">
                <Button
                  onClick={handleSubmeter}
                  disabled={!ficheiro || loadingSubmissao}
                >
                  <Upload className="size-4" />
                  {loadingSubmissao ? 'A submeter...' : 'Submeter'}
                </Button>
              </div>
            </div>
          )}

          {trabalho.status === estadosTrabalho.em_analise_tutor.value &&
            (can?.aprovarComoTutor || can?.solicitarCorrecaoComoTutor) && (
              <div className="space-y-3 border p-4">
                <p className="text-sm text-muted-foreground">
                  Analisa o trabalho submetido e toma uma decisão.
                </p>
                <div className="flex flex-wrap justify-end gap-2">
                  {can?.solicitarCorrecaoComoTutor && (
                    <Button
                      variant="outline"
                      onClick={() => abrirModal('correcaoTutor')}
                    >
                      <AlertCircle className="size-4" />
                      Solicitar correção
                    </Button>
                  )}
                  {can?.aprovarComoTutor && (
                    <Button onClick={() => abrirModal('aprovarTutor')}>
                      <CheckCircle className="size-4" />
                      Enviar para coordenação
                    </Button>
                  )}
                </div>
              </div>
            )}

          {trabalho.status === estadosTrabalho.em_analise_coordenacao.value &&
            (can?.aprovarComoCoordenacao ||
              can?.solicitarCorrecaoComoCoordenacao) && (
              <div className="space-y-3 border p-4">
                <p className="text-sm text-muted-foreground">
                  Analisa o trabalho e toma uma decisão.
                </p>
                <div className="flex flex-wrap justify-end gap-2">
                  {can?.solicitarCorrecaoComoCoordenacao && (
                    <Button
                      variant="outline"
                      onClick={() => abrirModal('correcaoCoordenacao')}
                    >
                      <AlertCircle className="size-4" />
                      Solicitar correção
                    </Button>
                  )}
                  {can?.aprovarComoCoordenacao && (
                    <Button onClick={() => abrirModal('aprovarCoordenacao')}>
                      <CheckCircle className="size-4" />
                      Aprovar trabalho
                    </Button>
                  )}
                </div>
              </div>
            )}

          {!podeSubmeter &&
            ![
              estadosTrabalho.aprovado.value,
              estadosTrabalho.reprovado.value,
              estadosTrabalho.em_analise_tutor.value,
              estadosTrabalho.em_analise_coordenacao.value,
            ].includes(trabalho.status) && (
              <p className="text-sm text-muted-foreground">
                Aguarda a submissão do trabalho pelos alunos.
              </p>
            )}

          {trabalho.status === estadosTrabalho.em_analise_tutor.value &&
            !can?.aprovarComoTutor &&
            !can?.solicitarCorrecaoComoTutor && (
              <p className="text-sm text-muted-foreground">
                O trabalho está em análise pelo professor tutor.
              </p>
            )}

          {trabalho.status === estadosTrabalho.em_analise_coordenacao.value &&
            !can?.aprovarComoCoordenacao &&
            !can?.solicitarCorrecaoComoCoordenacao && (
              <p className="text-sm text-muted-foreground">
                O trabalho está em análise pela coordenação.
              </p>
            )}
        </CardContent>
      </Card>

      {versoesOrdenadas.length > 0 && (
        <Card>
          <CardHeader className="border-b">
            <CardTitle className="flex items-center gap-2 text-base">
              <FileText className="size-4" />
              Versões submetidas
            </CardTitle>
          </CardHeader>
          <CardContent className="space-y-3 pt-6">
            {versoesMostradas.map((versao) => (
              <VersaoCard
                key={versao.id}
                versao={versao}
                canDownload={can?.downloadVersao}
                visualizarUrl={visualizar.url({
                  ...params,
                  numeroVersao: versao.numero_versao,
                })}
                downloadUrl={download.url({
                  ...params,
                  numeroVersao: versao.numero_versao,
                })}
                getDownloadCorrecaoUrl={(feedbackId) =>
                  downloadCorrecao.url({ ...params, feedbackId })
                }
              />
            ))}

            {versoesOrdenadas.length > VERSOES_VISIVEIS && (
              <Button
                variant="ghost"
                className="w-full text-muted-foreground"
                onClick={() => setVerTodasVersoes(!verTodasVersoes)}
              >
                {verTodasVersoes
                  ? 'Ver menos'
                  : `Ver mais ${versoesOrdenadas.length - VERSOES_VISIVEIS} versão(ões) anteriores`}
                {verTodasVersoes ? (
                  <ChevronUp className="size-4" />
                ) : (
                  <ChevronDown className="size-4" />
                )}
              </Button>
            )}
          </CardContent>
        </Card>
      )}
    </div>
  );
}

Trabalho.layout = (props) => [PapGroupLayout, { grupo: props?.grupo ?? {} }];

export default Trabalho;
