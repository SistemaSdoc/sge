import { useEffect, useState } from 'react';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table';
import {
  Card,
  CardAction,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import {
  Loader2,
  ClipboardListIcon,
  LockKeyhole,
  LockKeyholeOpen,
  Clock,
  Search,
  FileSpreadsheet,
  Download,
  Upload,
} from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
import { mediaTrimestral } from '@/utils/media-trimestral';
import { verificarSituacao } from '@/utils/verificar-situacao';
import { useNotasLocais } from '@/hooks/use-notas-locais';
import TablePagination from '@/components/table-pagination';
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogFooter,
  DialogDescription,
} from '@/components/ui/dialog';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/react';
import { ButtonGroup } from '@/components/ui/button-group';
import { exportarDisciplina } from '@/actions/App/Http/Controllers/Tenant/ExportarMiniPautaController';

export default function LancamentosTable({
  data,
  isPending,
  errors = {},
  params,
  periodosLancados = {},
  periodosDisponiveis = {},
  pagination = {},
  onPageChange,
  pautaStatus = {},
  dentroDoPrazo = {},
  can,
  onSubmit,
  autorizacaoAte = {},
  temSolicitacaoPendente = {},
}) {
  // ── 1. TODOS OS useState PRIMEIRO ──────────────────────────────
  const [periodo, setPeriodo] = useState('1');
  const [modalSolicitacao, setModalSolicitacao] = useState(false);
  const [expandidos, setExpandidos] = useState({});
  const [tempoRestante, setTempoRestante] = useState(null);

  // Arquivo documental das mini-pautas.
  const [arquivoMiniPauta, setArquivoMiniPauta] = useState(null);
  const [modalArquivo, setModalArquivo] = useState(false);
  const [arquivosMiniPauta, setArquivosMiniPauta] = useState([]);
  const [carregandoArquivos, setCarregandoArquivos] = useState(false);
  const [erroArquivo, setErroArquivo] = useState('');
  const [enviandoArquivo, setEnviandoArquivo] = useState(false);

  // ── 2. HOOKS QUE DEPENDEM DE STATE ─────────────────────────────
  const { getValor, setValor } = useNotasLocais(data?.tdp_id);

  // ── 3. VARIÁVEIS DERIVADAS ──────────────────────────────────────
  const statusPeriodo = pautaStatus?.[periodo]?.status ?? 'rascunho';
  const finalizadaAutomaticamente =
    pautaStatus?.[periodo]?.finalizada_automaticamente ?? false;
  const estaFinalizada = statusPeriodo === 'finalizada';
  const estaExpirada = statusPeriodo === 'expirada';
  const podeOverride = Boolean(can?.notas?.overrideLockedPeriods);
  const temAutorizacaoActiva = Boolean(autorizacaoAte?.[periodo]);
  const tipoSolicitacao =
    estaFinalizada || estaExpirada ? 'reabertura_edicao' : 'extensao_prazo';

  const periodoBloqueado =
    !podeOverride &&
    !temAutorizacaoActiva &&
    (estaFinalizada || estaExpirada || !dentroDoPrazo?.[periodo]);

  const podeGuardar =
    can?.notas?.create &&
    (podeOverride ||
      temAutorizacaoActiva ||
      (!estaFinalizada && !estaExpirada && dentroDoPrazo?.[periodo]));

  const podeFinalizar =
    can?.notas?.finalizar &&
    (podeOverride ||
      temAutorizacaoActiva ||
      (!estaFinalizada && !estaExpirada && dentroDoPrazo?.[periodo]));

  const podeSolicitarEdicao =
    can?.notas?.solicitarEdicao &&
    !temAutorizacaoActiva &&
    (estaFinalizada || estaExpirada || !dentroDoPrazo?.[periodo]);

  const urlArquivosMiniPauta = data?.tdp_id
    ? `/dashboard/mini-pautas/${data.tdp_id}/arquivos`
    : null;

  // ── 4. useForm DEPOIS ──────────────────────────────────────────
  const formSolicitacao = useForm({
    tdp_id: data?.tdp_id,
    periodo: parseInt(periodo),
    motivo: '',
    tipo: tipoSolicitacao,
  });

  // ── 5. DADOS ────────────────────────────────────────────────────
  const alunos = data?.alunos?.data ?? [];
  const isEmpty = alunos.length === 0;

  const todosAbertos =
    alunos.length > 0 && alunos.every((a) => expandidos[a.turma_aluno_id]);

  const temNotasAlteradas = alunos.some((aluno) =>
    ['mac', 'npp', 'npt', 'faltas'].some(
      (campo) => getValor(aluno.turma_aluno_id, periodo, campo) !== null,
    ),
  );

  // ── 6. TODOS OS useEffect NO FINAL ──────────────────────────────
  useEffect(() => {
    const tipo =
      estaFinalizada || estaExpirada ? 'reabertura_edicao' : 'extensao_prazo';

    formSolicitacao.setData({
      ...formSolicitacao.data,
      tipo,
      periodo: parseInt(periodo),
    });
  }, [periodo, statusPeriodo]);

  useEffect(() => {
    const prazo = autorizacaoAte?.[periodo];

    if (!prazo || podeOverride) {
      setTempoRestante(null);
      return;
    }

    const calcular = () => {
      const diff = new Date(prazo) - new Date();

      if (diff <= 0) {
        setTempoRestante('Expirado');
        return;
      }

      const h = Math.floor(diff / 3600000);
      const m = Math.floor((diff % 3600000) / 60000);
      const s = Math.floor((diff % 60000) / 1000);

      setTempoRestante(`${h}h ${m}m ${s}s`);
    };

    calcular();

    const interval = setInterval(calcular, 1000);

    return () => clearInterval(interval);
  }, [periodo, autorizacaoAte, podeOverride]);

  // ── 7. FUNÇÕES ──────────────────────────────────────────────────
  const toggleTodos = () => {
    if (todosAbertos) {
      setExpandidos({});
    } else {
      const todos = {};

      alunos.forEach((a) => {
        todos[a.turma_aluno_id] = true;
      });

      setExpandidos(todos);
    }
  };

  const toggleAluno = (id) => {
    setExpandidos((prev) => ({ ...prev, [id]: !prev[id] }));
  };

  const submeterSolicitacao = () => {
    formSolicitacao.post('/dashboard/pautas/solicitar-edicao', {
      onSuccess: () => setModalSolicitacao(false),
    });
  };

  // ── 8. ARQUIVO DOCUMENTAL DA MINI-PAUTA ─────────────────────────

  const carregarArquivosMiniPauta = async () => {
    if (!urlArquivosMiniPauta) return;

    setCarregandoArquivos(true);
    setErroArquivo('');

    try {
      const response = await fetch(urlArquivosMiniPauta, {
        method: 'GET',
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
      });

      const resultado = await response.json();

      if (!response.ok) {
        throw new Error(
          resultado.message || 'Não foi possível consultar os arquivos.',
        );
      }

      setArquivosMiniPauta(resultado.data ?? []);
    } catch (error) {
      setErroArquivo(
        error.message || 'Ocorreu um erro ao consultar os arquivos.',
      );
    } finally {
      setCarregandoArquivos(false);
    }
  };

  const abrirArquivoMiniPauta = () => {
    setArquivoMiniPauta(null);
    setErroArquivo('');
    setModalArquivo(true);
    carregarArquivosMiniPauta();
  };

  const fecharModalArquivo = (aberto) => {
    if (enviandoArquivo) return;

    setModalArquivo(aberto);

    if (!aberto) {
      setArquivoMiniPauta(null);
      setErroArquivo('');
    }
  };

  const submeterArquivoMiniPauta = async () => {
    if (!arquivoMiniPauta) {
      setErroArquivo('Selecciona primeiro o ficheiro Excel preenchido.');
      return;
    }

    if (!urlArquivosMiniPauta) {
      setErroArquivo('Não foi possível identificar a mini-pauta.');
      return;
    }

    setEnviandoArquivo(true);
    setErroArquivo('');

    const formData = new FormData();

    formData.append('arquivo', arquivoMiniPauta);
    formData.append('periodo', periodo);

    try {
      const csrfToken = document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');

      const response = await fetch(urlArquivosMiniPauta, {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
        },
        credentials: 'same-origin',
        body: formData,
      });

      const resultado = await response.json();

      if (!response.ok) {
        const mensagemValidacao =
          resultado.errors?.arquivo?.[0] || resultado.errors?.periodo?.[0];

        throw new Error(
          mensagemValidacao ||
            resultado.message ||
            'Não foi possível arquivar a mini-pauta.',
        );
      }

      setArquivoMiniPauta(null);

      await carregarArquivosMiniPauta();
    } catch (error) {
      setErroArquivo(
        error.message || 'Ocorreu um erro ao arquivar a mini-pauta.',
      );
    } finally {
      setEnviandoArquivo(false);
    }
  };

  const abrirDownloadArquivo = (url) => {
    if (!url) {
      setErroArquivo('O endereço de download não está disponível.');
      return;
    }

    window.open(url, '_blank', 'noopener,noreferrer');
  };

  const formatarTamanho = (bytes) => {
    if (!bytes) return '0 KB';

    if (bytes < 1024 * 1024) {
      return `${(bytes / 1024).toFixed(1)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
  };

  const formatarDataArquivo = (dataArquivo) => {
    if (!dataArquivo) return '-';

    const dataFormatada = new Date(dataArquivo);

    if (Number.isNaN(dataFormatada.getTime())) return '-';

    return dataFormatada.toLocaleString('pt-AO');
  };

  // Recolher os dados dos inputs para enviar.
  const recolherDados = () => {
    const notas = {};

    alunos.forEach((aluno) => {
      notas[aluno.turma_aluno_id] = {
        mac:
          getValor(aluno.turma_aluno_id, periodo, 'mac') ??
          aluno.notas?.[periodo]?.mac ??
          '',
        npp:
          getValor(aluno.turma_aluno_id, periodo, 'npp') ??
          aluno.notas?.[periodo]?.nota_prova_professor ??
          '',
        npt:
          getValor(aluno.turma_aluno_id, periodo, 'npt') ??
          aluno.notas?.[periodo]?.nota_prova_trimestral ??
          '',
        faltas:
          getValor(aluno.turma_aluno_id, periodo, 'faltas') ??
          aluno.notas?.[periodo]?.faltas ??
          '',
      };
    });

    return {
      tdp_id: data?.tdp_id,
      periodo: parseInt(periodo),
      notas,
    };
  };

  const inputNota = 'w-20 min-w-20 text-center';

  return (
    <>
      {/* Modal de solicitação de edição */}
      <Dialog open={modalSolicitacao} onOpenChange={setModalSolicitacao}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>
              {tipoSolicitacao === 'reabertura_edicao'
                ? 'Solicitar reabertura de edição'
                : 'Solicitar extensão de prazo'}
            </DialogTitle>
          </DialogHeader>

          <div className="space-y-2">
            <p className="text-sm text-muted-foreground">
              Explica o motivo pelo qual precisas editar esta pauta já
              finalizada.
            </p>

            <Textarea
              placeholder="Motivo da solicitação..."
              value={formSolicitacao.data.motivo}
              onChange={(e) =>
                formSolicitacao.setData('motivo', e.target.value)
              }
              rows={4}
            />

            {formSolicitacao.errors.motivo && (
              <p className="text-sm text-destructive">
                {formSolicitacao.errors.motivo}
              </p>
            )}
          </div>

          <DialogFooter>
            <Button
              variant="outline"
              onClick={() => setModalSolicitacao(false)}
            >
              Cancelar
            </Button>

            <Button
              onClick={submeterSolicitacao}
              disabled={
                formSolicitacao.processing || !formSolicitacao.data.motivo
              }
            >
              {formSolicitacao.processing ? (
                <Loader2 className="mr-2 size-4 animate-spin" />
              ) : null}
              Enviar pedido
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      {/* Modal de arquivo documental da mini-pauta */}
      <Dialog open={modalArquivo} onOpenChange={fecharModalArquivo}>
        <DialogContent className="sm:max-w-xl">
          <DialogHeader>
            <DialogTitle>Arquivar mini-pauta preenchida</DialogTitle>

            <DialogDescription>
              Envia o ficheiro Excel preenchido pelo professor. O documento será
              guardado para consulta e não altera as notas registadas no
              sistema.
            </DialogDescription>
          </DialogHeader>

          <div className="space-y-4">
            <div className=" border p-4">
              <div className="mb-3 flex items-center gap-2">
                <FileSpreadsheet className="size-5 text-muted-foreground" />

                <div>
                  <p className="text-sm font-medium">Ficheiro Excel original</p>

                  <p className="text-xs text-muted-foreground">
                    Formatos aceites: XLS e XLSX. Tamanho máximo: 20 MB.
                  </p>
                </div>
              </div>

              <Input
                type="file"
                accept=".xls,.xlsx,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                disabled={enviandoArquivo}
                onChange={(e) => {
                  setArquivoMiniPauta(e.target.files?.[0] ?? null);
                  setErroArquivo('');
                }}
              />

              {arquivoMiniPauta && (
                <div className="mt-3 flex items-center justify-between gap-3 text-sm">
                  <span className="min-w-0 truncate font-medium">
                    {arquivoMiniPauta.name}
                  </span>

                  <span className="shrink-0 text-muted-foreground">
                    {formatarTamanho(arquivoMiniPauta.size)}
                  </span>
                </div>
              )}
            </div>

            <div className="flex items-center justify-between gap-3">
              <div>
                <p className="text-sm font-medium">Período seleccionado</p>

                <p className="text-sm text-muted-foreground">
                  {periodo}º Trimestre
                </p>
              </div>

              <Badge variant="outline">{periodo}º Trimestre</Badge>
            </div>

            {erroArquivo && (
              <div
                role="alert"
                className=" border border-destructive/30 bg-destructive/5 p-3 text-sm text-destructive"
              >
                {erroArquivo}
              </div>
            )}

            <div className="space-y-3">
              <div className="flex items-center justify-between gap-2">
                <h3 className="text-sm font-semibold">
                  Mini-pautas arquivadas
                </h3>

                <Button
                  type="button"
                  size="sm"
                  variant="ghost"
                  disabled={carregandoArquivos}
                  onClick={carregarArquivosMiniPauta}
                >
                  {carregandoArquivos ? (
                    <Loader2 className="mr-2 size-4 animate-spin" />
                  ) : null}
                  Actualizar
                </Button>
              </div>

              {carregandoArquivos ? (
                <div className="flex items-center justify-center gap-2 py-6 text-sm text-muted-foreground">
                  <Loader2 className="size-4 animate-spin" />A carregar
                  arquivos...
                </div>
              ) : arquivosMiniPauta.length === 0 ? (
                <div className="border border-dashed p-5 text-center">
                  <FileSpreadsheet className="mx-auto mb-2 size-7 text-muted-foreground" />

                  <p className="text-sm font-medium">
                    Nenhuma mini-pauta arquivada
                  </p>

                  <p className="mt-1 text-xs text-muted-foreground">
                    Os documentos enviados aparecerão aqui.
                  </p>
                </div>
              ) : (
                <div className="max-h-64 space-y-2 overflow-y-auto">
                  {arquivosMiniPauta.map((arquivo) => (
                    <div
                      key={arquivo.id}
                      className="flex items-center justify-between gap-3 border p-3"
                    >
                      <div className="min-w-0 flex-1">
                        <p
                          className="truncate text-sm font-medium"
                          title={arquivo.nome_original}
                        >
                          {arquivo.nome_original}
                        </p>

                        <p className="mt-1 text-xs text-muted-foreground">
                          {arquivo.periodo}º Trimestre
                          {' · '}
                          {arquivo.utilizador || 'Utilizador'}
                        </p>

                        <p className="text-xs text-muted-foreground">
                          {formatarDataArquivo(arquivo.created_at)}
                          {' · '}
                          {formatarTamanho(arquivo.tamanho_bytes)}
                        </p>
                      </div>

                      <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        title="Descarregar mini-pauta"
                        onClick={() =>
                          abrirDownloadArquivo(arquivo.download_url)
                        }
                      >
                        <Download className="size-4" />
                      </Button>
                    </div>
                  ))}
                </div>
              )}
            </div>
          </div>

          <DialogFooter>
            <Button
              type="button"
              variant="outline"
              disabled={enviandoArquivo}
              onClick={() => fecharModalArquivo(false)}
            >
              Fechar
            </Button>

            <Button
              type="button"
              disabled={!arquivoMiniPauta || enviandoArquivo}
              onClick={submeterArquivoMiniPauta}
            >
              {enviandoArquivo ? (
                <Loader2 className="mr-2 size-4 animate-spin" />
              ) : (
                <Upload className="mr-2 size-4" />
              )}

              {enviandoArquivo ? 'A arquivar...' : 'Arquivar mini-pauta'}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      <Card className="gap-0">
        <CardHeader className="border-b">
          <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            {/* Título + descrição */}
            <div className="min-w-0 space-y-1">
              <CardTitle>{data?.disciplina?.nome}</CardTitle>

              <CardDescription>
                {finalizadaAutomaticamente
                  ? 'Esta pauta foi encerrada automaticamente devido ao término do prazo estabelecido para o lançamento das notas.'
                  : estaFinalizada
                    ? can?.notas?.overrideLockedPeriods
                      ? 'Esta pauta encontra-se encerrada. No entanto, possui permissão para efetuar alterações.'
                      : 'Esta pauta encontra-se encerrada. Para realizar alterações, é necessária a autorização da Direção.'
                    : !dentroDoPrazo?.[periodo] &&
                        !can?.notas?.overrideLockedPeriods
                      ? 'O período de lançamento das notas para este trimestre encontra-se encerrado.'
                      : 'Preencha as classificações dos alunos correspondentes ao trimestre selecionado.'}

                {tempoRestante && (
                  <p className="mt-1 flex items-center gap-2 text-sm font-medium text-sky-600">
                    <Clock className="size-4" />
                    <strong>Tempo restante para edição:</strong> {tempoRestante}
                  </p>
                )}
              </CardDescription>

              {errors?.periodo && (
                <p className="mt-2 text-sm text-destructive">
                  {errors.periodo}
                </p>
              )}
            </div>

            {/* Acções */}
            <div className="flex shrink-0 flex-wrap gap-2 sm:flex-row sm:items-center">
              {!isEmpty && (
                <Button
                  type="button"
                  variant="ghost"
                  size="sm"
                  onClick={toggleTodos}
                >
                  {todosAbertos ? (
                    <>
                      <LockKeyhole className="mr-1 size-4" />
                      Fechar todos
                    </>
                  ) : (
                    <>
                      <LockKeyholeOpen className="mr-1 size-4" />
                      Abrir todos
                    </>
                  )}
                </Button>
              )}

              {podeGuardar && temNotasAlteradas && (
                <Button
                  type="button"
                  variant="outline"
                  size="sm"
                  disabled={isPending}
                  onClick={() => onSubmit('guardar', recolherDados())}
                >
                  Guardar rascunho
                </Button>
              )}

              {podeFinalizar && temNotasAlteradas && (
                <Button
                  type="button"
                  size="sm"
                  disabled={isPending}
                  onClick={() => onSubmit('finalizar', recolherDados())}
                >
                  Finalizar lançamento
                </Button>
              )}

              {podeSolicitarEdicao && !temSolicitacaoPendente?.[periodo] && (
                <Button
                  type="button"
                  size="sm"
                  variant="destructive"
                  onClick={() => setModalSolicitacao(true)}
                >
                  Solicitar edição ao director
                </Button>
              )}

              {podeSolicitarEdicao && temSolicitacaoPendente?.[periodo] && (
                <Badge className="bg-yellow-50 px-3 py-1 text-yellow-700">
                  Solicitação pendente
                </Badge>
              )}
            </div>
          </div>
        </CardHeader>

        {/* Filtros */}
        <div className="border-b bg-muted/30 px-4 py-3">
          <div className="flex flex-wrap justify-end gap-3">
            <Select value={periodo} onValueChange={setPeriodo}>
              <SelectTrigger className="w-40">
                <SelectValue placeholder="Trimestre" />
              </SelectTrigger>

              <SelectContent>
                <SelectItem value="1">1º Trimestre</SelectItem>

                <SelectItem value="2" disabled={!periodosDisponiveis?.[2]}>
                  2º Trimestre
                </SelectItem>

                <SelectItem value="3" disabled={!periodosDisponiveis?.[3]}>
                  3º Trimestre
                </SelectItem>
              </SelectContent>
            </Select>

            {can?.notas?.exportar && (
              <>
                <Button type="button" variant="outline" asChild>
                  <a
                    href={
                      exportarDisciplina(params).url + `?periodo=${periodo}`
                    }
                    target="_blank"
                    rel="noopener noreferrer"
                  >
                    Exportar Mini-Pauta
                  </a>
                </Button>

                <Button
                  type="button"
                  variant="outline"
                  onClick={abrirArquivoMiniPauta}
                >
                  <Upload className="mr-2 size-4" />
                  Arquivar Mini-Pauta
                </Button>
              </>
            )}
          </div>
        </div>

        <CardContent className="p-0!">
          {isEmpty ? (
            <EmptyState
              variant="table"
              icon={ClipboardListIcon}
              title="Nenhum lançamento"
              description="Nenhuma nota para registar"
              action={
                can?.notas?.create
                  ? {
                      label: 'Lançar Notas',
                      href: '#',
                      variant: 'outline',
                    }
                  : undefined
              }
            />
          ) : (
            <Table className="min-w-[760px]">
              <TableHeader>
                <TableRow className="bg-muted/72">
                  <TableHead className="w-1! px-4">#</TableHead>
                  <TableHead className="w-48 px-4">Aluno</TableHead>
                  <TableHead className={inputNota}>MAC</TableHead>
                  <TableHead className={inputNota}>NPP</TableHead>
                  <TableHead className={inputNota}>NPT</TableHead>
                  <TableHead className="w-1 text-center">MT</TableHead>
                  <TableHead className={inputNota}>F.I</TableHead>
                  <TableHead className="w-8 px-2" />
                  <TableHead className="w-20 px-4 text-end">
                    Resultado
                  </TableHead>
                </TableRow>
              </TableHeader>

              <TableBody>
                {alunos.map((aluno, index) => {
                  const nota = aluno.notas?.[periodo] ?? {};
                  const aberto = Boolean(expandidos[aluno.turma_aluno_id]);

                  const mac =
                    getValor(aluno.turma_aluno_id, periodo, 'mac') ??
                    nota.mac ??
                    '';

                  const npp =
                    getValor(aluno.turma_aluno_id, periodo, 'npp') ??
                    nota.nota_prova_professor ??
                    '';

                  const npt =
                    getValor(aluno.turma_aluno_id, periodo, 'npt') ??
                    nota.nota_prova_trimestral ??
                    '';

                  const faltas =
                    getValor(aluno.turma_aluno_id, periodo, 'faltas') ??
                    nota.faltas ??
                    '';

                  const mt = mediaTrimestral(mac, npp, npt);
                  const situacao = verificarSituacao(mt, Number(faltas));

                  return (
                    <TableRow key={aluno.turma_aluno_id}>
                      <TableCell className="px-4">
                        {(data?.alunos?.from ?? 1) + index}
                      </TableCell>

                      <TableCell className="px-4">{aluno.nome}</TableCell>

                      <TableCell>
                        {aberto ? (
                          <Input
                            type="number"
                            min={0}
                            max={20}
                            name={`notas[${aluno.turma_aluno_id}][mac]`}
                            value={mac}
                            disabled={isPending || periodoBloqueado}
                            onChange={(e) =>
                              setValor(
                                aluno.turma_aluno_id,
                                periodo,
                                'mac',
                                e.target.value,
                              )
                            }
                            className="text-center"
                          />
                        ) : (
                          <span className="block text-center text-sm text-muted-foreground">
                            {mac !== '' ? mac : '-'}
                          </span>
                        )}
                      </TableCell>

                      <TableCell>
                        {aberto ? (
                          <Input
                            type="number"
                            min={0}
                            max={20}
                            name={`notas[${aluno.turma_aluno_id}][npp]`}
                            value={npp}
                            disabled={isPending || periodoBloqueado}
                            onChange={(e) =>
                              setValor(
                                aluno.turma_aluno_id,
                                periodo,
                                'npp',
                                e.target.value,
                              )
                            }
                            className="text-center"
                          />
                        ) : (
                          <span className="block text-center text-sm text-muted-foreground">
                            {npp !== '' ? npp : '-'}
                          </span>
                        )}
                      </TableCell>

                      <TableCell>
                        {aberto ? (
                          <Input
                            type="number"
                            min={0}
                            max={20}
                            name={`notas[${aluno.turma_aluno_id}][npt]`}
                            value={npt}
                            disabled={isPending || periodoBloqueado}
                            onChange={(e) =>
                              setValor(
                                aluno.turma_aluno_id,
                                periodo,
                                'npt',
                                e.target.value,
                              )
                            }
                            className="text-center"
                          />
                        ) : (
                          <span className="block text-center text-sm text-muted-foreground">
                            {npt !== '' ? npt : '-'}
                          </span>
                        )}
                      </TableCell>

                      <TableCell className="text-center font-medium">
                        {mt ?? '-'}
                      </TableCell>

                      <TableCell>
                        {aberto ? (
                          <Input
                            type="number"
                            min={0}
                            name={`notas[${aluno.turma_aluno_id}][faltas]`}
                            value={faltas}
                            disabled={isPending || periodoBloqueado}
                            onChange={(e) =>
                              setValor(
                                aluno.turma_aluno_id,
                                periodo,
                                'faltas',
                                e.target.value,
                              )
                            }
                            className="text-center"
                          />
                        ) : (
                          <span className="block text-center text-sm text-muted-foreground">
                            {faltas !== '' ? faltas : '-'}
                          </span>
                        )}
                      </TableCell>

                      <TableCell className="px-2">
                        {can?.notas?.create && (
                          <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            className="h-6 w-6"
                            onClick={() => toggleAluno(aluno.turma_aluno_id)}
                          >
                            {aberto ? (
                              <LockKeyholeOpen className="size-4" />
                            ) : (
                              <LockKeyhole className="size-4" />
                            )}
                          </Button>
                        )}
                      </TableCell>

                      <TableCell className="px-4 text-end">
                        {nota?.is_rascunho && can?.overrideLockedPeriods && (
                          <Badge className="mr-1 bg-yellow-50 text-yellow-600">
                            Rascunho
                          </Badge>
                        )}

                        {situacao === 'APTO' && (
                          <Badge className="bg-green-50 text-green-500">
                            APTO
                          </Badge>
                        )}

                        {situacao === 'N/APTO' && (
                          <Badge className="bg-red-50 text-red-500">
                            NÃO APTO
                          </Badge>
                        )}

                        {situacao === null && (
                          <span className="text-sm text-muted-foreground">
                            -
                          </span>
                        )}
                      </TableCell>
                    </TableRow>
                  );
                })}
              </TableBody>
            </Table>
          )}
        </CardContent>

        <TablePagination pagination={pagination} onPageChange={onPageChange} />
      </Card>
    </>
  );
}
