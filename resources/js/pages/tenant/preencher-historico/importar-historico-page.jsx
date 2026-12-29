import { Head, router, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import {
  Breadcrumb,
  BreadcrumbItem,
  BreadcrumbLink,
  BreadcrumbList,
  BreadcrumbPage,
  BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
import { Button } from '@/components/ui/button';
import { Card, CardHeader } from '@/components/ui/card';
import { Field, FieldLabel } from '@/components/ui/field';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';

// ═══════════════════════════════════════════════════════════════════════════
// CONFIGURAÇÃO
// ═══════════════════════════════════════════════════════════════════════════

const BASE_URL = '/dashboard/historico/importar';

function csrf() {
  return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

async function apiFetch(
  url,
  { method = 'GET', body = null, json = true } = {},
) {
  const headers = {
    Accept: 'application/json',
    'X-CSRF-TOKEN': csrf(),
    'X-Requested-With': 'XMLHttpRequest',
  };

  let payload = body;

  if (json && body !== null) {
    headers['Content-Type'] = 'application/json';
    payload = JSON.stringify(body);
  }

  const response = await fetch(url, {
    method,
    headers,
    body: payload,
    credentials: 'same-origin',
  });

  const responseText = await response.text();

  let data = null;

  try {
    data = responseText ? JSON.parse(responseText) : null;
  } catch {
    if (response.redirected) {
      throw new Error(
        'A sessão pode ter expirado. Actualize a página e volte a tentar.',
      );
    }

    throw new Error(
      `O servidor devolveu uma resposta inválida (HTTP ${response.status}).`,
    );
  }

  if (!response.ok) {
    const errors = data?.errors
      ? Object.values(data.errors).flat().join('\n')
      : null;

    throw new Error(
      errors ||
        data?.message ||
        data?.error ||
        `Não foi possível concluir a operação (HTTP ${response.status}).`,
    );
  }

  return data;
}

// ═══════════════════════════════════════════════════════════════════════════
// HELPERS
// ═══════════════════════════════════════════════════════════════════════════

function obterLinhas(data) {
  if (Array.isArray(data?.linhas)) {
    return data.linhas;
  }

  if (Array.isArray(data?.linhas?.data)) {
    return data.linhas.data;
  }

  return [];
}

function obterMotivos(valor) {
  if (Array.isArray(valor)) {
    return valor;
  }

  if (typeof valor === 'string') {
    try {
      const parsed = JSON.parse(valor);

      return Array.isArray(parsed) ? parsed : [];
    } catch {
      return [];
    }
  }

  return [];
}

function obterDadosOrigem(row) {
  const dados = row?.dados_origem_json;

  if (!dados) {
    return {};
  }

  if (typeof dados === 'object') {
    return dados;
  }

  try {
    return JSON.parse(dados);
  } catch {
    return {};
  }
}

function obterFormulasOrigem(row) {
  const formulas = row?.formulas_json;

  if (!formulas) {
    return {};
  }

  let dados = formulas;

  if (typeof formulas === 'string') {
    try {
      dados = JSON.parse(formulas);
    } catch {
      return {};
    }
  }

  return dados?.disciplinas ?? {};
}

function obterCampo(row, campo) {
  const valorDirecto = row?.[campo];

  if (
    valorDirecto !== null &&
    valorDirecto !== undefined &&
    valorDirecto !== ''
  ) {
    return valorDirecto;
  }

  const dados = obterDadosOrigem(row);
  const valores = dados?.valores ?? {};

  if (
    valores[campo] !== null &&
    valores[campo] !== undefined &&
    valores[campo] !== ''
  ) {
    return valores[campo];
  }

  return dados?.[campo] ?? null;
}

function obterAvaliacoes(row) {
  const dados = obterDadosOrigem(row);
  const valores = dados?.valores ?? {};
  const documentais = Array.isArray(dados?.avaliacoes_documentais)
    ? dados.avaliacoes_documentais
    : [];

  const avaliacoes = new Map();

  const rotulos = {
    mac1: 'MAC 1',
    mac2: 'MAC 2',
    mac3: 'MAC 3',
    npp1: 'PP 1',
    npp2: 'PP 2',
    npp3: 'PP 3',
    npt1: 'PT 1',
    npt2: 'PT 2',
    npt3: 'PT 3',
    mt1: 'MT 1',
    mt2: 'MT 2',
    mt3: 'MT 3',
    mfd: 'MFD',
    fi1: 'FI 1',
    fi2: 'FI 2',
    fi_anual: 'FI Anual',
    ex1: 'EX 1',
    ex2: 'EX 2',
    ex3: 'EX 3',
    mf1: 'MF 1',
    mf2: 'MF 2',
    mf3: 'MF 3',
  };

  Object.entries(valores).forEach(([campo, valor]) => {
    if (campo === 'faltas_injustificadas') {
      return;
    }

    const chave = normalizarTexto(campo);

    avaliacoes.set(chave, {
      id: chave,
      rotulo: rotulos[campo.toLowerCase()] ?? campo.toUpperCase(),
      valor,
    });
  });

  documentais.forEach((item, index) => {
    if (!item || typeof item !== 'object') {
      return;
    }

    const rotulo =
      item.rotulo ??
      item.rotulo_normalizado ??
      item.campo ??
      `Avaliação ${index + 1}`;

    const chave = normalizarTexto(rotulo);
    const existente = avaliacoes.get(chave);

    avaliacoes.set(chave, {
      id: chave || `documental-${index}`,
      rotulo,
      valor: item.valor ?? existente?.valor ?? null,
    });
  });

  return Array.from(avaliacoes.values()).filter(
    (item) =>
      item.valor !== null && item.valor !== undefined && item.valor !== '',
  );
}

function obterValorFaltas(row) {
  return obterCampo(row, 'faltas_injustificadas') ?? obterCampo(row, 'faltas');
}

function formatarValor(valor) {
  if (valor === null || valor === undefined || valor === '') {
    return '—';
  }

  if (typeof valor === 'boolean') {
    return valor ? 'Sim' : 'Não';
  }

  if (typeof valor === 'object') {
    const valorInterno =
      valor.valor ??
      valor.value ??
      valor.formatted ??
      valor.calculado ??
      valor.resultado;

    if (valorInterno !== null && valorInterno !== undefined) {
      return formatarValor(valorInterno);
    }

    return JSON.stringify(valor);
  }

  return String(valor);
}

function normalizarTexto(valor) {
  return String(valor ?? '')
    .trim()
    .toLocaleLowerCase('pt-PT')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '');
}

function obterChaveDisciplina(row) {
  return (
    row?.disciplina_id ||
    normalizarTexto(row?.disciplina_lida) ||
    `linha-${row?.id}`
  );
}

function obterNomeDisciplina(row) {
  return row?.disciplina_lida || 'Disciplina não identificada';
}

function associarAlunos(linhas, alunos) {
  const alunosPorId = new Map(
    (alunos ?? []).map((aluno) => [String(aluno.id), aluno]),
  );

  return linhas.map((row) => ({
    ...row,
    batch_aluno:
      row.batch_aluno ??
      alunosPorId.get(String(row.import_batch_aluno_id)) ??
      null,
  }));
}

function agruparPorAluno(linhas) {
  const grupos = new Map();

  linhas.forEach((row) => {
    const aluno = row.batch_aluno;

    const chave =
      row.import_batch_aluno_id || aluno?.id || `sem-aluno-${row.id}`;

    if (!grupos.has(String(chave))) {
      grupos.set(String(chave), {
        id: String(chave),
        aluno,
        linhas: [],
        disciplinas: new Map(),
      });
    }

    const grupo = grupos.get(String(chave));

    grupo.linhas.push(row);

    const disciplinaKey = obterChaveDisciplina(row);
    const existente = grupo.disciplinas.get(disciplinaKey);

    if (!existente) {
      grupo.disciplinas.set(disciplinaKey, row);
    } else {
      const valorExistente = obterCampo(existente, 'mfd');
      const valorNovo = obterCampo(row, 'mfd');

      if (
        (valorExistente === null || valorExistente === '') &&
        valorNovo !== null &&
        valorNovo !== ''
      ) {
        grupo.disciplinas.set(disciplinaKey, row);
      }
    }
  });

  return Array.from(grupos.values()).sort((a, b) => {
    const numeroA = Number(a.aluno?.numero_pauta ?? 0);
    const numeroB = Number(b.aluno?.numero_pauta ?? 0);

    if (numeroA !== numeroB) {
      return numeroA - numeroB;
    }

    return normalizarTexto(a.aluno?.nome_original).localeCompare(
      normalizarTexto(b.aluno?.nome_original),
      'pt',
    );
  });
}

function obterEstadoLinha(row) {
  return row?.estado ?? 'PENDENTE';
}

function obterEstadoAluno(aluno) {
  return aluno?.estado_resolucao ?? 'PENDENTE';
}

function obterEstadoGrupo(grupo) {
  const estados = grupo.linhas.map(obterEstadoLinha);

  if (estados.includes('ERRO')) {
    return 'ERRO';
  }

  if (estados.includes('AVISO')) {
    return 'AVISO';
  }

  if (obterEstadoAluno(grupo.aluno) !== 'RESOLVIDO') {
    return 'PENDENTE';
  }

  if (!grupo.linhas.every((row) => row?.disciplina_estado === 'RESOLVIDA')) {
    return 'PENDENTE';
  }

  return 'OK';
}

function obterContador(contadores, ...chaves) {
  for (const chave of chaves) {
    const valor = contadores?.[chave];

    if (valor !== null && valor !== undefined) {
      const numero = Number(valor);

      if (Number.isFinite(numero)) {
        return numero;
      }
    }
  }

  return null;
}

function contarEstado(linhas, estado) {
  return linhas.filter((row) => obterEstadoLinha(row) === estado).length;
}

function obterUrlRetorno() {
  const params = new URLSearchParams(window.location.search);
  const returnUrl = params.get('return_url');

  if (!returnUrl) {
    return '/dashboard';
  }

  try {
    const destino = new URL(returnUrl, window.location.origin);

    if (destino.origin !== window.location.origin) {
      return '/dashboard';
    }

    return `${destino.pathname}${destino.search}${destino.hash}`;
  } catch {
    return '/dashboard';
  }
}

// ═══════════════════════════════════════════════════════════════════════════
// PÁGINA PRINCIPAL
// ═══════════════════════════════════════════════════════════════════════════

export default function ImportarHistoricoPage() {
  const { turma, anoLectivo } = usePage().props;

  const turmaId = turma?.id;
  const anoLectivoId = anoLectivo?.id;

  const [step, setStep] = useState('upload');
  const [batch, setBatch] = useState(null);

  const [previa, setPrevia] = useState({
    rows: [],
    alunos: [],
    contadores: null,
  });

  const [erro, setErro] = useState(null);
  const [confirming, setConfirming] = useState(false);
  const [refreshing, setRefreshing] = useState(false);

  const goBack = () => {
    router.visit(obterUrlRetorno());
  };

  // ───────────────────────────────────────────────────────────────────────
  // PREPARAR IMPORTAÇÃO
  // ───────────────────────────────────────────────────────────────────────

  const prepararImportacao = async (formData) => {
    setErro(null);

    if (!turmaId || !anoLectivoId) {
      setErro('Não foi possível identificar a turma ou o ano lectivo.');

      return;
    }

    try {
      const data = await apiFetch(`${BASE_URL}/preparar`, {
        method: 'POST',
        body: formData,
        json: false,
      });

      if (!data?.success || !data?.batch?.id) {
        throw new Error(
          data?.message || 'O servidor não devolveu um lote válido.',
        );
      }

      setBatch(data.batch);

      setPrevia({
        rows: associarAlunos(obterLinhas(data), data.alunos ?? []),
        alunos: data.alunos ?? [],
        contadores: data.batch.contadores ?? null,
      });

      setStep('previa');

      // Consultar a prévia completa, incluindo a relação batchAluno.
      try {
        await carregarPrevia(data.batch.id);
      } catch (previewError) {
        setErro(
          `O lote foi criado, mas não foi possível actualizar a prévia: ${previewError.message}`,
        );
      }
    } catch (error) {
      setErro(error.message);
    }
  };

  // ───────────────────────────────────────────────────────────────────────
  // CARREGAR PRÉVIA
  // ───────────────────────────────────────────────────────────────────────

  const carregarPrevia = async (batchId) => {
    const data = await apiFetch(`${BASE_URL}/${batchId}/previa`);

    if (!data?.success) {
      throw new Error(data?.message || 'Não foi possível carregar a prévia.');
    }

    const alunos = data.alunos ?? [];
    const linhas = obterLinhas(data);

    setPrevia({
      rows: associarAlunos(linhas, alunos),
      alunos,
      contadores: data.batch?.contadores ?? null,
    });

    if (data.batch) {
      setBatch(data.batch);
    }
  };

  const actualizarPrevia = async () => {
    if (!batch || refreshing || confirming) {
      return;
    }

    setRefreshing(true);
    setErro(null);

    try {
      await carregarPrevia(batch.id);
    } catch (error) {
      setErro(error.message);
    } finally {
      setRefreshing(false);
    }
  };

  // ───────────────────────────────────────────────────────────────────────
  // CANCELAR
  // ───────────────────────────────────────────────────────────────────────

  const cancelarImportacao = async () => {
    if (!batch || refreshing || confirming) {
      return;
    }

    const aceitar = window.confirm(
      'Pretende realmente cancelar esta importação? Os históricos oficiais não serão gravados.',
    );

    if (!aceitar) {
      return;
    }

    setRefreshing(true);
    setErro(null);

    try {
      const data = await apiFetch(`${BASE_URL}/${batch.id}/cancelar`, {
        method: 'POST',
      });

      if (!data?.success) {
        throw new Error(
          data?.message || 'O servidor não confirmou o cancelamento.',
        );
      }

      goBack();
    } catch (error) {
      setErro(`Não foi possível cancelar a importação: ${error.message}`);
    } finally {
      setRefreshing(false);
    }
  };

  // ───────────────────────────────────────────────────────────────────────
  // CONFIRMAR
  // ───────────────────────────────────────────────────────────────────────

  const grupos = useMemo(() => agruparPorAluno(previa.rows), [previa.rows]);

  const disciplinas = useMemo(() => {
    const mapa = new Map();

    previa.rows.forEach((row) => {
      const chave = obterChaveDisciplina(row);

      if (!mapa.has(chave)) {
        mapa.set(chave, {
          id: chave,
          nome: obterNomeDisciplina(row),
        });
      }
    });

    return Array.from(mapa.values()).sort((a, b) =>
      normalizarTexto(a.nome).localeCompare(normalizarTexto(b.nome), 'pt'),
    );
  }, [previa.rows]);

  const totalOk = grupos.filter(
    (grupo) => obterEstadoGrupo(grupo) === 'OK',
  ).length;

  const totalAvisos = grupos.filter(
    (grupo) => obterEstadoGrupo(grupo) === 'AVISO',
  ).length;

  const totalErros = grupos.filter(
    (grupo) => obterEstadoGrupo(grupo) === 'ERRO',
  ).length;

  const temPendencias = grupos.some(
    (grupo) => obterEstadoGrupo(grupo) === 'PENDENTE',
  );

  const podeConfirmar =
    grupos.length > 0 &&
    totalErros === 0 &&
    !temPendencias &&
    totalOk + totalAvisos === grupos.length;

  const confirmarImportacao = async () => {
    if (!batch || confirming || refreshing || !podeConfirmar) {
      return;
    }

    const aceitar = window.confirm(
      'Confirma a importação desta pauta histórica? Esta operação irá gravar os históricos oficiais.',
    );

    if (!aceitar) {
      return;
    }

    setConfirming(true);
    setErro(null);

    try {
      const data = await apiFetch(`${BASE_URL}/${batch.id}/confirmar`, {
        method: 'POST',
      });

      if (!data?.success) {
        throw new Error(
          data?.message || 'O servidor não confirmou a importação.',
        );
      }

      goBack();
    } catch (error) {
      setErro(`Não foi possível confirmar a importação: ${error.message}`);
    } finally {
      setConfirming(false);
    }
  };

  const totalLinhas = previa.rows.length;

  // ───────────────────────────────────────────────────────────────────────
  // RENDER
  // ───────────────────────────────────────────────────────────────────────

  return (
    <>
      <Head title="Importar Pauta Histórica" />
      <div className="space-y-6 p-4 md:p-6">
        <div className="mx-auto max-w-7xl space-y-4">
          <Card className="gap-0">
            <CardHeader>
              <Breadcrumb>
                <BreadcrumbList className="flex-wrap">
                  <BreadcrumbItem className="min-w-0">
                    <BreadcrumbLink asChild>
                      <span className="line-clamp-2 text-sm font-semibold text-primary">
                        Preencher histórico
                      </span>
                    </BreadcrumbLink>
                  </BreadcrumbItem>

                  <BreadcrumbSeparator />

                  <BreadcrumbItem className="min-w-0">
                    <BreadcrumbPage className="line-clamp-2 text-sm font-semibold text-secondary">
                      Importar pauta histórica
                    </BreadcrumbPage>
                  </BreadcrumbItem>
                </BreadcrumbList>
              </Breadcrumb>

              <div className="flex items-center justify-between gap-3">
                <div>
                  <p className="text-xs text-muted-foreground">
                    {turma?.nome ?? 'Turma não identificada'}
                    {' · '}
                    {anoLectivo?.nome ?? 'Ano lectivo não identificado'}
                  </p>
                </div>

                <Button
                  type="button"
                  variant="outline"
                  onClick={goBack}
                  disabled={confirming || refreshing}
                >
                  Voltar
                </Button>
              </div>
            </CardHeader>
          </Card>

          {erro && (
            <div
              role="alert"
              className="border border-destructive/30 bg-destructive/10 px-4 py-3 text-sm whitespace-pre-line text-destructive"
            >
              {erro}
            </div>
          )}

          <Card className="gap-0 overflow-hidden p-0">
            <PautaHeader turma={turma} anoLectivo={anoLectivo} />

            {step === 'upload' && (
              <UploadSection
                turmaId={turmaId}
                anoLectivoId={anoLectivoId}
                onSubmit={prepararImportacao}
              />
            )}

            {step === 'previa' && batch && (
              <>
                <PautaStats
                  contadores={previa.contadores}
                  totalAlunos={grupos.length}
                  totalDisciplinas={disciplinas.length}
                  totalLinhas={totalLinhas}
                  totalOk={totalOk}
                  totalAvisos={totalAvisos}
                  totalErros={totalErros}
                />

                <div className="flex flex-wrap items-center justify-between gap-2 border-b border-border bg-muted/30 px-4 py-2 text-xs">
                  <div className="space-y-1">
                    <div>
                      <strong>Ficheiro:</strong> {batch.ficheiro ?? '—'}
                    </div>
                    <div>
                      <strong>Estado do lote:</strong> {batch.estado ?? '—'}
                    </div>
                  </div>

                  <div>
                    <strong>Linhas analisadas:</strong> {totalLinhas}
                  </div>
                </div>

                <PautaTable grupos={grupos} disciplinas={disciplinas} />

                <PautaSignatures />
              </>
            )}
          </Card>

          {step === 'previa' && batch && (
            <Card className="gap-4 p-4">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="flex flex-wrap gap-2">
                  <Button
                    type="button"
                    variant="outline"
                    onClick={cancelarImportacao}
                    disabled={confirming || refreshing}
                  >
                    Cancelar importação
                  </Button>

                  <Button
                    type="button"
                    variant="outline"
                    onClick={actualizarPrevia}
                    disabled={refreshing || confirming}
                  >
                    {refreshing ? 'A actualizar...' : 'Actualizar prévia'}
                  </Button>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                  <a
                    href={`${BASE_URL}/${batch.id}/relatorio`}
                    target="_blank"
                    rel="noreferrer"
                    className="inline-flex items-center border border-primary px-3 py-2 text-sm text-primary hover:bg-primary/10"
                  >
                    Descarregar relatório
                  </a>

                  <Button
                    type="button"
                    onClick={confirmarImportacao}
                    disabled={confirming || refreshing || !podeConfirmar}
                  >
                    {confirming
                      ? 'A confirmar...'
                      : `Confirmar (${totalOk + totalAvisos})`}
                  </Button>
                </div>
              </div>

              {!podeConfirmar && (
                <p className="text-right text-xs text-amber-700">
                  A confirmação está indisponível. Verifique os erros, os alunos
                  e as disciplinas pendentes.
                </p>
              )}
            </Card>
          )}
        </div>
      </div>
    </>
  );
}

// ═══════════════════════════════════════════════════════════════════════════
// HEADER DA PAUTA
// ═══════════════════════════════════════════════════════════════════════════

function PautaHeader({ turma, anoLectivo }) {
  const instituicao =
    turma?.instituicao?.nome ??
    turma?.instituicao_nome ??
    'Instituição de Ensino';

  const classe = turma?.curso_classe_turno?.curso_classe?.nome ?? '—';

  const turno =
    turma?.curso_classe_turno?.turno?.nome ??
    turma?.curso_classe_turno?.nome ??
    '—';

  const curso =
    turma?.curso_classe_turno?.curso_classe?.curso_tutelado?.nome ?? '—';

  const sala = turma?.sala ?? '—';

  return (
    <>
      <div className="grid grid-cols-2 gap-x-6 gap-y-1 border-b border-border bg-muted/30 px-6 py-2 text-[11px] sm:grid-cols-4">
        <div>
          <span className="font-bold">CLASSE:</span> {classe}
        </div>

        <div>
          <span className="font-bold">TURMA:</span> {turma?.nome ?? '—'}
        </div>

        <div>
          <span className="font-bold">CURSO:</span> {curso}
        </div>

        <div>
          <span className="font-bold">ANO:</span> {anoLectivo?.nome ?? '—'}
        </div>

        <div>
          <span className="font-bold">TURNO:</span> {turno}
        </div>

        <div>
          <span className="font-bold">SALA:</span> {sala}
        </div>
      </div>
    </>
  );
}

// ═══════════════════════════════════════════════════════════════════════════
// UPLOAD
// ═══════════════════════════════════════════════════════════════════════════

function UploadSection({ onSubmit, turmaId, anoLectivoId }) {
  const [modo, setModo] = useState('COMPONENTES');
  const [file, setFile] = useState(null);
  const [processing, setProcessing] = useState(false);
  const [erro, setErro] = useState(null);

  const submit = async (event) => {
    event.preventDefault();

    if (!file) {
      setErro('Seleccione um ficheiro Excel.');

      return;
    }

    if (!turmaId || !anoLectivoId) {
      setErro('A turma ou o ano lectivo não foram identificados.');

      return;
    }

    setProcessing(true);
    setErro(null);

    const formData = new FormData();

    formData.append('ficheiro', file);
    formData.append('modo', modo);
    formData.append('turma_id', turmaId);
    formData.append('ano_lectivo_id', anoLectivoId);

    try {
      await onSubmit(formData);
    } catch (error) {
      setErro(error.message);
    } finally {
      setProcessing(false);
    }
  };

  return (
    <div className="px-6 py-8">
      <div className="mx-auto max-w-lg space-y-4">
        <div className="text-center">
          <p className="text-sm text-muted-foreground">
            Carregue o ficheiro Excel da pauta final para pré-visualizar os
            resultados antes de gravar os históricos oficiais.
          </p>
        </div>

        {erro && (
          <div
            role="alert"
            className="border border-destructive/30 bg-destructive/10 px-3 py-2 text-sm whitespace-pre-line text-destructive"
          >
            {erro}
          </div>
        )}

        <form onSubmit={submit} className="space-y-4">
          <Field>
            <FieldLabel>Modo de importação</FieldLabel>

            <Select value={modo} onValueChange={setModo} disabled={processing}>
              <SelectTrigger>
                <SelectValue placeholder="Seleccione o modo" />
              </SelectTrigger>

              <SelectContent>
                <SelectItem value="COMPONENTES">
                  Componentes (MAC/NPP/NPT)
                </SelectItem>

                <SelectItem value="TRIMESTRES">
                  Trimestres (MT1/MT2/MT3)
                </SelectItem>

                <SelectItem value="CONSOLIDADA">Consolidada (só MT)</SelectItem>
              </SelectContent>
            </Select>
          </Field>

          <Field>
            <FieldLabel>Ficheiro Excel (.xls / .xlsx) *</FieldLabel>

            <input
              type="file"
              accept=".xls,.xlsx"
              required
              disabled={processing}
              onChange={(event) => {
                setFile(event.target.files?.[0] ?? null);
                setErro(null);
              }}
              className="block w-full text-sm file:mr-3 file:border-0 file:bg-primary/10 file:px-3 file:py-2 file:text-primary"
            />
          </Field>

          {file && (
            <div className="border border-border bg-muted/30 px-3 py-2 text-xs text-muted-foreground">
              <strong>Ficheiro seleccionado:</strong> {file.name}
              <br />
              <strong>Tamanho:</strong> {(file.size / 1024 / 1024).toFixed(2)}{' '}
              MB
            </div>
          )}

          <div className="flex justify-end">
            <Button type="submit" disabled={processing || !file}>
              {processing ? 'A processar...' : 'Ler pauta e pré-visualizar'}
            </Button>
          </div>
        </form>
      </div>
    </div>
  );
}

// ═══════════════════════════════════════════════════════════════════════════
// ESTATÍSTICAS
// ═══════════════════════════════════════════════════════════════════════════

function PautaStats({
  totalAlunos,
  totalDisciplinas,
  totalLinhas,
  totalOk,
  totalAvisos,
  totalErros,
}) {
  const percPositivas =
    totalLinhas > 0 ? ((totalOk / totalLinhas) * 100).toFixed(1) : '0.0';

  const percNegativas =
    totalLinhas > 0 ? ((totalErros / totalLinhas) * 100).toFixed(1) : '0.0';

  return (
    <div className="grid grid-cols-2 gap-0 border-b border-border bg-muted/30 text-[11px] sm:grid-cols-5">
      <div className="border-r border-border px-4 py-2">
        <div className="font-bold">ALUNOS</div>
        <div className="mt-0.5 text-base font-semibold tabular-nums">
          {totalAlunos}
        </div>
      </div>

      <div className="border-r border-border px-4 py-2">
        <div className="font-bold">DISCIPLINAS</div>
        <div className="mt-0.5 text-base font-semibold tabular-nums">
          {totalDisciplinas}
        </div>
      </div>

      <div className="border-r border-border px-4 py-2">
        <div className="font-bold">POSITIVAS</div>
        <div className="mt-0.5 text-base font-semibold text-emerald-700 tabular-nums">
          {totalOk}
          <span className="text-xs"> ({percPositivas}%)</span>
        </div>
      </div>

      <div className="border-r border-border px-4 py-2">
        <div className="font-bold">ERROS</div>
        <div className="mt-0.5 text-base font-semibold text-destructive tabular-nums">
          {totalErros}
          <span className="text-xs"> ({percNegativas}%)</span>
        </div>
      </div>

      <div className="px-4 py-2">
        <div className="font-bold">AVISOS</div>
        <div className="mt-0.5 text-base font-semibold text-amber-700 tabular-nums">
          {totalAvisos}
        </div>
      </div>
    </div>
  );
}

// ═══════════════════════════════════════════════════════════════════════════
// TABELA PRINCIPAL
// ═══════════════════════════════════════════════════════════════════════════

function PautaTable({ grupos, disciplinas }) {
  const [expandidos, setExpandidos] = useState({});

  const alternar = (id) => {
    setExpandidos((estado) => ({
      ...estado,
      [id]: !estado[id],
    }));
  };

  return (
    <div className="overflow-x-auto">
      <table className="w-full min-w-max border-collapse text-xs">
        <thead className="sticky top-0 z-10 bg-muted">
          <tr className="border-b border-border">
            <th className="border-r border-border px-2 py-2 text-center font-bold">
              Nº
            </th>

            <th className="border-r border-border px-3 py-2 text-left font-bold">
              NOME DO ALUNO
            </th>

            {disciplinas.map((disciplina) => (
              <th
                key={disciplina.id}
                className="border-r border-border px-2 py-2 text-center font-bold"
              >
                {disciplina.nome}
              </th>
            ))}

            <th className="border-r border-border px-2 py-2 text-center font-bold">
              ESTADO
            </th>

            <th className="px-2 py-2 text-center font-bold">DETALHES</th>
          </tr>
        </thead>

        <tbody>
          {grupos.length === 0 && (
            <tr>
              <td
                colSpan={disciplinas.length + 4}
                className="px-4 py-8 text-center text-muted-foreground"
              >
                Sem alunos para mostrar.
              </td>
            </tr>
          )}

          {grupos.map((grupo, index) => (
            <GrupoRow
              key={grupo.id}
              grupo={grupo}
              idx={index}
              disciplinas={disciplinas}
              expanded={Boolean(expandidos[grupo.id])}
              onToggle={() => alternar(grupo.id)}
            />
          ))}
        </tbody>
      </table>
    </div>
  );
}

function GrupoRow({ grupo, idx, disciplinas, expanded, onToggle }) {
  const estado = obterEstadoGrupo(grupo);

  return (
    <>
      <tr className="border-b border-border hover:bg-muted/30">
        <td className="border-r border-border px-2 py-1.5 text-center font-semibold tabular-nums">
          {grupo.aluno?.numero_pauta ?? idx + 1}
        </td>

        <td className="border-r border-border px-3 py-1.5 font-medium text-foreground">
          {grupo.aluno?.nome_original ?? 'Aluno não identificado'}
        </td>

        {disciplinas.map((disciplina) => {
          const row = grupo.disciplinas.get(disciplina.id);
          const estadoLinha = row ? obterEstadoLinha(row) : null;

          const cor =
            estadoLinha === 'ERRO'
              ? 'font-semibold text-destructive'
              : estadoLinha === 'AVISO'
                ? 'font-semibold text-amber-700'
                : 'text-foreground';

          return (
            <td
              key={disciplina.id}
              className={`border-r border-border px-2 py-1.5 text-center tabular-nums ${cor}`}
            >
              {row ? (
                formatarValor(obterCampo(row, 'mfd'))
              ) : (
                <span className="text-muted-foreground/50">—</span>
              )}
            </td>
          );
        })}

        <td className="border-r border-border px-2 py-1.5 text-center">
          <Badge estado={estado} />
        </td>

        <td className="px-2 py-1.5 text-center">
          <button
            type="button"
            onClick={onToggle}
            className="text-[11px] text-primary hover:underline"
            aria-expanded={expanded}
          >
            {expanded ? 'Ocultar' : 'Ver'}
          </button>
        </td>
      </tr>

      {expanded && (
        <tr className="border-b border-border bg-muted/30">
          <td colSpan={disciplinas.length + 4} className="p-4">
            <DetalhesGrupo grupo={grupo} disciplinas={disciplinas} />
          </td>
        </tr>
      )}
    </>
  );
}

// ═══════════════════════════════════════════════════════════════════════════
// DETALHES DO ALUNO
// ═══════════════════════════════════════════════════════════════════════════

function DetalhesGrupo({ grupo, disciplinas }) {
  const motivosAluno = obterMotivos(grupo.aluno?.motivos_json);

  return (
    <div className="space-y-3">
      <div className="grid grid-cols-2 gap-3 text-[11px] sm:grid-cols-4">
        <div>
          <span className="text-muted-foreground">Nome original:</span>{' '}
          <b>{grupo.aluno?.nome_original ?? '—'}</b>
        </div>

        <div>
          <span className="text-muted-foreground">Nº pauta:</span>{' '}
          <b>{grupo.aluno?.numero_pauta ?? '—'}</b>
        </div>

        <div>
          <span className="text-muted-foreground">Estado:</span>{' '}
          <b>{obterEstadoAluno(grupo.aluno)}</b>
        </div>

        <div>
          <span className="text-muted-foreground">Disciplinas:</span>{' '}
          <b>{grupo.linhas.length}</b>
        </div>
      </div>

      {motivosAluno.length > 0 && (
        <div className="border border-amber-500/30 bg-amber-500/10 p-3 text-xs text-amber-700">
          <strong>Observações do aluno</strong>

          <ul className="mt-1 list-inside list-disc">
            {motivosAluno.map((motivo, index) => (
              <li key={index}>{String(motivo)}</li>
            ))}
          </ul>
        </div>
      )}

      <div className="grid grid-cols-1 gap-3 lg:grid-cols-2">
        {disciplinas.map((disciplina) => {
          const row = grupo.disciplinas.get(disciplina.id);

          if (!row) {
            return null;
          }

          const motivos = obterMotivos(row.motivos_json);
          const avaliacoes = obterAvaliacoes(row);

          return (
            <div
              key={disciplina.id}
              className="overflow-hidden border border-border bg-card"
            >
              <div className="flex items-center justify-between gap-2 border-b border-border bg-muted/30 px-3 py-2">
                <strong className="text-xs">{disciplina.nome}</strong>

                <Badge estado={obterEstadoLinha(row)} />
              </div>

              <div className="p-3">
                {avaliacoes.length === 0 ? (
                  <p className="py-2 text-center text-[11px] text-muted-foreground">
                    Não existem avaliações disponíveis.
                  </p>
                ) : (
                  <div className="grid grid-cols-2 gap-x-4 gap-y-1">
                    {avaliacoes.map((avaliacao) => (
                      <div
                        key={avaliacao.id}
                        className="flex min-w-0 items-center justify-between gap-2 border-b border-border/60 py-1.5 text-[11px]"
                      >
                        <span className="truncate text-muted-foreground">
                          {avaliacao.rotulo}
                        </span>

                        <strong className="shrink-0 text-foreground tabular-nums">
                          {formatarValor(avaliacao.valor)}
                        </strong>
                      </div>
                    ))}
                  </div>
                )}
              </div>

              <div className="grid grid-cols-2 gap-x-4 gap-y-2 border-t border-border bg-muted/20 px-3 py-2 text-[11px] sm:grid-cols-3">
                <div>
                  <span className="text-muted-foreground">MT1:</span>{' '}
                  <strong>{formatarValor(obterCampo(row, 'mt1'))}</strong>
                </div>

                <div>
                  <span className="text-muted-foreground">MT2:</span>{' '}
                  <strong>{formatarValor(obterCampo(row, 'mt2'))}</strong>
                </div>

                <div>
                  <span className="text-muted-foreground">MT3:</span>{' '}
                  <strong>{formatarValor(obterCampo(row, 'mt3'))}</strong>
                </div>

                <div>
                  <span className="text-muted-foreground">MFD:</span>{' '}
                  <strong>{formatarValor(obterCampo(row, 'mfd'))}</strong>
                </div>

                <div className="col-span-2 sm:col-span-1">
                  <span className="text-muted-foreground">Faltas:</span>{' '}
                  <strong>{formatarValor(obterValorFaltas(row))}</strong>
                </div>
              </div>

              {motivos.length > 0 && (
                <div className="border-t border-border px-3 py-2 text-[11px]">
                  <strong>Observações:</strong>

                  <ul className="mt-1 list-inside list-disc text-muted-foreground">
                    {motivos.map((motivo, index) => (
                      <li key={index}>{String(motivo)}</li>
                    ))}
                  </ul>
                </div>
              )}
            </div>
          );
        })}
      </div>
    </div>
  );
}

// ═══════════════════════════════════════════════════════════════════════════
// ASSINATURAS
// ═══════════════════════════════════════════════════════════════════════════

function PautaSignatures() {
  return (
    <div className="grid grid-cols-1 gap-8 border-t-2 border-border px-6 py-8 text-xs sm:grid-cols-3">
      <div className="text-center">
        <div className="mb-10">O Professor</div>
        <div className="mx-auto w-40 border-t border-border pt-1" />
      </div>

      <div className="text-center">
        <div className="mb-10">O Sub-Director</div>
        <div className="mx-auto w-40 border-t border-border pt-1" />
      </div>

      <div className="text-center">
        <div className="mb-10">O Director</div>
        <div className="mx-auto w-40 border-t border-border pt-1" />
      </div>
    </div>
  );
}

// ═══════════════════════════════════════════════════════════════════════════
// BADGE
// ═══════════════════════════════════════════════════════════════════════════

function Badge({ estado }) {
  const classes = {
    OK: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700',
    AVISO: 'border-amber-500/30 bg-amber-500/10 text-amber-700',
    ERRO: 'border-destructive/30 bg-destructive/15 text-destructive',
    PENDENTE: 'border-orange-500/30 bg-orange-500/10 text-orange-700',
    RESOLVIDO: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700',
    RESOLVIDA: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700',
  };

  return (
    <span
      className={`inline-flex border px-1.5 py-0.5 text-[10px] font-semibold whitespace-nowrap ${
        classes[estado] ?? 'border-border bg-background text-muted-foreground'
      }`}
    >
      {estado ?? '—'}
    </span>
  );
}
