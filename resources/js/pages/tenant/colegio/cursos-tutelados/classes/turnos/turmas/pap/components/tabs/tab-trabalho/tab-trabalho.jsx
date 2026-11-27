import { router, usePage } from '@inertiajs/react';
import {
  CheckCircle,
  AlertCircle,
  FileText,
  Upload,
  XCircle,
} from 'lucide-react';
import { useState } from 'react';
import { store as submeter } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Trabalho/SubmeterTrabalhoPapController';
import { store as aprovarComoTutor } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Trabalho/Tutor/AprovarTrabalhoPapController';
import { store as solicitarCorrecaoComoTutor } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Trabalho/Tutor/SolicitarCorrecaoTrabalhoPapController';
import { store as aprovarComoCoordenacao } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Trabalho/Coordenacao/AprovarTrabalhoPapController';
import { store as solicitarCorrecaoComoCoordenacao } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Trabalho/Coordenacao/SolicitarCorrecaoTrabalhoPapController';
import {
  download,
  visualizar,
  downloadCorrecao,
} from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Trabalho/TrabalhoPapController';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useDialog } from '@/hooks/use-dialog';
import { ModalDecisao } from '@/pages/tenant/cursos-tutelados/classes/turnos/turmas/pap/trabalho/components/modal-decisao';
import { getModalDecisaoConfig } from '@/pages/tenant/cursos-tutelados/classes/turnos/turmas/pap/trabalho/components/modal-decisao-config';
import { VersaoCard } from '@/pages/tenant/cursos-tutelados/classes/turnos/turmas/pap/trabalho/components/versao-card';
import { getStatusTrabalho } from '@/pages/tenant/pap/config/status-trabalho';

// ── TabTrabalho ──────────────────────────────────────────────────────────────

export function TabTrabalho({ params, trabalho, can, errors = {} }) {
  const { openForm, closeDialog } = useDialog();
  const { trabalho: estadosTrabalho } = usePage().props.papStatuses;
  const [ficheiro, setFicheiro] = useState(null);
  const [loadingSubmissao, setLoadingSubmissao] = useState(false);

  if (!trabalho) {
    return (
      <Card>
        <CardContent className="flex flex-col items-center gap-3 py-12 text-center">
          <FileText className="size-10 text-muted-foreground/40" />
          <p className="text-sm text-muted-foreground">
            O trabalho ainda não está disponível.
          </p>
        </CardContent>
      </Card>
    );
  }

  const statusConfig = getStatusTrabalho(trabalho.status, estadosTrabalho);
  const StatusIcon = statusConfig.icon;

  // Última correcção pendente — para mostrar no banner
  const ultimaCorrecao = trabalho.versoes
    ?.flatMap((v) => v.feedbacks ?? [])
    .filter((f) => ['correcao_tutor', 'correcao_coordenacao'].includes(f.tipo))
    .at(-1);

  // O aluno pode submeter nestes estados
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
        setLoadingSubmissao(false);
        setFicheiro(null);
        router.reload();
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
        />
      ),
    });
  };

  const confirmarDecisao = (tipo, comentario, ficheiroCorrecao, callbacks) => {
    const rotaMap = {
      aprovarTutor: aprovarComoTutor.url(params),
      correcaoTutor: solicitarCorrecaoComoTutor.url(params),
      aprovarCoordenacao: aprovarComoCoordenacao.url(params),
      correcaoCoordenacao: solicitarCorrecaoComoCoordenacao.url(params),
      // reprovar usa a mesma rota de solicitarCorrecaoComoCoordenacao
      // com um campo extra, ou podes criar uma rota dedicada
      reprovarCoordenacao: solicitarCorrecaoComoCoordenacao.url(params),
    };

    const payload = {
      aprovarTutor: { comentario: comentario || '' },
      correcaoTutor: { comentario },
      aprovarCoordenacao: { comentario: comentario || '' },
      correcaoCoordenacao: { comentario },
      reprovarCoordenacao: { comentario },
    }[tipo];

    const rota = rotaMap[tipo];

    if (!rota || !payload) {
      throw new Error(`Acção de trabalho inválida: ${tipo}`);
    }

    const formData = new FormData();

    Object.entries(payload).forEach(([k, v]) => {
      if (v != null) {
        formData.append(k, v);
      }
    });

    // Anexar ficheiro se existir
    if (ficheiroCorrecao) {
      formData.append('ficheiro', ficheiroCorrecao);
    }

    router.post(rota, formData, {
      forceFormData: true,
      preserveScroll: true,
      onSuccess: () => {
        callbacks.onSuccess();
        router.reload();
      },
      onError: callbacks.onError,
    });
  };

  return (
    <div className="w-full space-y-6">
      {/* ── Card de estado atual ─────────────────────────────────────────── */}
      <Card className="gap-0">
        <CardHeader className="border-b">
          <div className="flex items-center justify-between">
            <CardTitle>Trabalho PAP</CardTitle>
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
          {/* Banner — correcção pendente */}
          {[
            estadosTrabalho.correcao_tutor.value,
            estadosTrabalho.correcao_coordenacao.value,
          ].includes(trabalho.status) &&
            ultimaCorrecao && (
              <Alert variant="default">
                <AlertCircle className="h-4 w-4" />
                <AlertTitle>
                  {trabalho.status === estadosTrabalho.correcao_tutor.value
                    ? 'O professor tutor solicitou correções'
                    : 'A coordenação solicitou correções'}
                </AlertTitle>
                <AlertDescription className="mt-1 text-sm">
                  {ultimaCorrecao.comentario ?? 'Sem comentário adicional.'}
                </AlertDescription>
                {/* ← adiciona aqui */}
                {/*{ultimaCorrecao.tem_ficheiro_correcao && params && (

                  <a
                    href={downloadCorrecao.url({ ...params, feedbackId: ultimaCorrecao.id })}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex items-center gap-1.5 text-sm text-primary underline-offset-2 hover:underline mt-2"
                  >
                    <Download className="size-4" />
                    {ultimaCorrecao.nome_original_correcao ?? 'Descarregar PDF com correções'}
                  </a>
                )}*/}
              </Alert>
            )}

          {/* Banner — aprovado */}
          {trabalho.status === estadosTrabalho.aprovado.value && (
            <Alert>
              <CheckCircle className="h-4 w-4 text-green-600" />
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

          {/* Banner — reprovado */}
          {trabalho.status === estadosTrabalho.reprovado.value && (
            <Alert variant="destructive">
              <XCircle className="h-4 w-4" />
              <AlertTitle>Trabalho reprovado</AlertTitle>
              <AlertDescription className="text-sm">
                {ultimaCorrecao?.comentario ?? 'Sem comentário adicional.'}
              </AlertDescription>
            </Alert>
          )}

          {/* ── Área de submissão — aluno ──────────────────────────────── */}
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
                  onChange={(e) => setFicheiro(e.target.files?.[0] ?? null)}
                />
                {ficheiro && (
                  <p className="text-xs text-muted-foreground">
                    {ficheiro.name} ({(ficheiro.size / 1024 / 1024).toFixed(2)}{' '}
                    MB)
                  </p>
                )}
                {errors.ficheiro && (
                  <p className="text-sm text-destructive">
                    {errors.ficheiro === 'validation.uploaded'
                      ? 'O servidor não conseguiu receber este ficheiro. Tente novamente ou contacte o administrador.'
                      : errors.ficheiro}
                  </p>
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

          {/* ── Área de decisão — Tutor ────────────────────────────────── */}
          {trabalho.status === estadosTrabalho.em_analise_tutor.value &&
            (can?.aprovarTrabalhoComoTutor ||
              can?.solicitarCorrecaoComoTutor) && (
              <div className="space-y-3 rounded-lg border p-4">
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
                  {can?.aprovarTrabalhoComoTutor && (
                    <Button onClick={() => abrirModal('aprovarTutor')}>
                      <CheckCircle className="size-4" />
                      Enviar para coordenação
                    </Button>
                  )}
                </div>
              </div>
            )}

          {/* ── Área de decisão — Coordenação ─────────────────────────── */}
          {trabalho.status === estadosTrabalho.em_analise_coordenacao.value &&
            (can?.aprovarComoCoordenacao ||
              can?.solicitarCorrecaoComoCoordenacao) && (
              <div className="space-y-3 rounded-lg border p-4">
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
                  {can?.solicitarCorrecaoComoCoordenacao && (
                    <Button
                      variant="destructive"
                      onClick={() => abrirModal('reprovarCoordenacao')}
                    >
                      <XCircle className="size-4" />
                      Reprovar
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

          {/* ── Estado neutro — aguarda outra parte ───────────────────── */}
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

          {/* Aguarda sem acção (tutor/coordenação a ver mas sem permissão) */}
          {trabalho.status === estadosTrabalho.em_analise_tutor.value &&
            !can?.aprovarTrabalhoComoTutor &&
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

      {/* ── Histórico de versões ─────────────────────────────────────────── */}
      {trabalho.versoes?.length > 0 && (
        <Card>
          <CardHeader className="border-b">
            <CardTitle className="flex items-center gap-2 text-base">
              <FileText className="size-4" />
              Versões submetidas
            </CardTitle>
          </CardHeader>
          <CardContent className="space-y-3 pt-6">
            {[...trabalho.versoes].reverse().map((versao) => (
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
                feedbackCountLabel="comentário(s)"
              />
            ))}
          </CardContent>
        </Card>
      )}
    </div>
  );
}
