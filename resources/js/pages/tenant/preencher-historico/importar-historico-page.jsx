
import { router, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Field, FieldLabel } from '@/components/ui/field';

// ═══════════════════════════════════════════════════════════════════════════
// CONFIGURAÇÃO
// ═══════════════════════════════════════════════════════════════════════════

const BASE_URL = '/dashboard/historico/importar';

function csrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

async function apiFetch(url, { method = 'GET', body = null, json = true } = {}) {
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
                'A sessão pode ter expirado. Actualize a página e volte a tentar.'
            );
        }

        throw new Error(
            `O servidor devolveu uma resposta inválida (HTTP ${response.status}).`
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
            `Não foi possível concluir a operação (HTTP ${response.status}).`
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

function obterCampo(row, campo) {
    const valor = row?.[campo];

    if (valor !== null && valor !== undefined && valor !== '') {
        return valor;
    }

    return obterDadosOrigem(row)?.[campo] ?? null;
}

function formatarValor(valor) {
    if (valor === null || valor === undefined || valor === '') {
        return '—';
    }

    if (typeof valor === 'boolean') {
        return valor ? 'Sim' : 'Não';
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
        (alunos ?? []).map((aluno) => [String(aluno.id), aluno])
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
            row.import_batch_aluno_id ||
            aluno?.id ||
            `sem-aluno-${row.id}`;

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
            'pt'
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

    if (
        !grupo.linhas.every(
            (row) => row?.disciplina_estado === 'RESOLVIDA'
        )
    ) {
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
            setErro(
                'Não foi possível identificar a turma ou o ano lectivo.'
            );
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
                    data?.message || 'O servidor não devolveu um lote válido.'
                );
            }

            setBatch(data.batch);

            setPrevia({
                rows: associarAlunos(
                    obterLinhas(data),
                    data.alunos ?? []
                ),
                alunos: data.alunos ?? [],
                contadores: data.batch.contadores ?? null,
            });

            setStep('previa');

            // Consultar a prévia completa, incluindo a relação batchAluno.
            try {
                await carregarPrevia(data.batch.id);
            } catch (previewError) {
                setErro(
                    `O lote foi criado, mas não foi possível actualizar a prévia: ${previewError.message}`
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
        const data = await apiFetch(
            `${BASE_URL}/${batchId}/previa`
        );

        if (!data?.success) {
            throw new Error(
                data?.message || 'Não foi possível carregar a prévia.'
            );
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
            'Pretende realmente cancelar esta importação? Os históricos oficiais não serão gravados.'
        );

        if (!aceitar) {
            return;
        }

        setRefreshing(true);
        setErro(null);

        try {
            const data = await apiFetch(
                `${BASE_URL}/${batch.id}/cancelar`,
                { method: 'POST' }
            );

            if (!data?.success) {
                throw new Error(
                    data?.message || 'O servidor não confirmou o cancelamento.'
                );
            }

            goBack();
        } catch (error) {
            setErro(
                `Não foi possível cancelar a importação: ${error.message}`
            );
        } finally {
            setRefreshing(false);
        }
    };

    // ───────────────────────────────────────────────────────────────────────
    // CONFIRMAR
    // ───────────────────────────────────────────────────────────────────────

    const grupos = useMemo(
        () => agruparPorAluno(previa.rows),
        [previa.rows]
    );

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
            normalizarTexto(a.nome).localeCompare(
                normalizarTexto(b.nome),
                'pt'
            )
        );
    }, [previa.rows]);

    const totalOk = grupos.filter(
        (grupo) => obterEstadoGrupo(grupo) === 'OK'
    ).length;

    const totalAvisos = grupos.filter(
        (grupo) => obterEstadoGrupo(grupo) === 'AVISO'
    ).length;

    const totalErros = grupos.filter(
        (grupo) => obterEstadoGrupo(grupo) === 'ERRO'
    ).length;

    const temPendencias = grupos.some(
        (grupo) => obterEstadoGrupo(grupo) === 'PENDENTE'
    );

    const podeConfirmar =
        grupos.length > 0 &&
        totalErros === 0 &&
        !temPendencias &&
        totalOk + totalAvisos === grupos.length;
        
    const confirmarImportacao = async () => {
        if (
            !batch ||
            confirming ||
            refreshing ||
            !podeConfirmar
        ) {
            return;
        }

        const aceitar = window.confirm(
            'Confirma a importação desta pauta histórica? Esta operação irá gravar os históricos oficiais.'
        );

        if (!aceitar) {
            return;
        }

        setConfirming(true);
        setErro(null);

        try {
            const data = await apiFetch(
                `${BASE_URL}/${batch.id}/confirmar`,
                { method: 'POST' }
            );

            if (!data?.success) {
                throw new Error(
                    data?.message || 'O servidor não confirmou a importação.'
                );
            }

            goBack();
        } catch (error) {
            setErro(
                `Não foi possível confirmar a importação: ${error.message}`
            );
        } finally {
            setConfirming(false);
        }
    };

    const totalLinhas = previa.rows.length;

    // ───────────────────────────────────────────────────────────────────────
    // RENDER
    // ───────────────────────────────────────────────────────────────────────

    return (
        <div className="min-h-screen bg-slate-100 p-4 md:p-6">
            <div className="mx-auto max-w-7xl space-y-4">

                <div className="flex items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-bold text-slate-900">
                            Importar Pauta Histórica
                        </h1>

                        <p className="text-xs text-slate-500">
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

                {erro && (
                    <div
                        role="alert"
                        className="whitespace-pre-line rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700"
                    >
                        {erro}
                    </div>
                )}

                <div className="overflow-hidden rounded-lg border-2 border-slate-800 bg-white shadow">

                    <PautaHeader
                        turma={turma}
                        anoLectivo={anoLectivo}
                    />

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

                            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-300 bg-slate-50 px-4 py-2 text-xs">
                                <div className="space-y-1">
                                    <div>
                                        <strong>Ficheiro:</strong>{' '}
                                        {batch.ficheiro ?? '—'}
                                    </div>
                                    <div>
                                        <strong>Estado do lote:</strong>{' '}
                                        {batch.estado ?? '—'}
                                    </div>
                                </div>

                                <div>
                                    <strong>Linhas analisadas:</strong>{' '}
                                    {totalLinhas}
                                </div>
                            </div>

                            <PautaTable
                                grupos={grupos}
                                disciplinas={disciplinas}
                            />

                            <PautaSignatures />
                        </>
                    )}
                </div>

                {step === 'previa' && batch && (
                    <>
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
                                    {refreshing
                                        ? 'A actualizar...'
                                        : 'Actualizar prévia'}
                                </Button>
                            </div>

                            <div className="flex flex-wrap items-center gap-2">
                                <a
                                    href={`${BASE_URL}/${batch.id}/relatorio`}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="inline-flex items-center rounded-md border border-blue-600 px-3 py-2 text-sm text-blue-600 hover:bg-blue-50"
                                >
                                    Descarregar relatório
                                </a>

                                <Button
                                    type="button"
                                    onClick={confirmarImportacao}
                                    disabled={
                                        confirming ||
                                        refreshing ||
                                        !podeConfirmar
                                    }
                                >
                                    {confirming
                                        ? 'A confirmar...'
                                        : `Confirmar (${totalOk + totalAvisos})`}
                                </Button>
                            </div>
                        </div>

                        {!podeConfirmar && (
                            <p className="text-right text-xs text-amber-700">
                                A confirmação está indisponível. Verifique os erros,
                                os alunos e as disciplinas pendentes.
                            </p>
                        )}
                    </>
                )}
            </div>
        </div>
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

    const classe =
        turma?.curso_classe_turno?.curso_classe?.nome ?? '—';

    const turno =
        turma?.curso_classe_turno?.turno?.nome ??
        turma?.curso_classe_turno?.nome ??
        '—';

    const curso =
        turma?.curso_classe_turno?.curso_classe?.curso_tutelado?.nome ??
        '—';

    const sala = turma?.sala ?? '—';

    return (
        <>
            <div className="border-b-2 border-slate-800 px-6 py-3 text-center">
                <div className="text-[10px] font-medium uppercase tracking-wider text-slate-600">
                    República de Angola
                </div>

                <div className="text-[10px] font-medium uppercase tracking-wider text-slate-600">
                    Ministério da Educação
                </div>

                <div className="mt-1 text-sm font-bold uppercase tracking-wide text-slate-900">
                    {instituicao}
                </div>

                <div className="mt-2 text-base font-bold uppercase tracking-wider text-slate-900">
                    Pauta de Classificações Históricas
                </div>
            </div>

            <div className="grid grid-cols-2 gap-x-6 gap-y-1 border-b border-slate-400 bg-slate-50 px-6 py-2 text-[11px] sm:grid-cols-4">
                <div>
                    <span className="font-bold">CLASSE:</span> {classe}
                </div>

                <div>
                    <span className="font-bold">TURMA:</span>{' '}
                    {turma?.nome ?? '—'}
                </div>

                <div>
                    <span className="font-bold">CURSO:</span> {curso}
                </div>

                <div>
                    <span className="font-bold">ANO:</span>{' '}
                    {anoLectivo?.nome ?? '—'}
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
                    <p className="text-sm text-slate-600">
                        Carregue o ficheiro Excel da pauta final para
                        pré-visualizar os resultados antes de gravar os
                        históricos oficiais.
                    </p>
                </div>

                {erro && (
                    <div
                        role="alert"
                        className="whitespace-pre-line rounded-md border border-red-300 bg-red-50 px-3 py-2 text-sm text-red-700"
                    >
                        {erro}
                    </div>
                )}

                <form onSubmit={submit} className="space-y-4">

                    <Field>
                        <FieldLabel>Modo de importação</FieldLabel>

                        <Select
                            value={modo}
                            onValueChange={setModo}
                            disabled={processing}
                        >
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

                                <SelectItem value="CONSOLIDADA">
                                    Consolidada (só MT)
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </Field>

                    <Field>
                        <FieldLabel>
                            Ficheiro Excel (.xls / .xlsx) *
                        </FieldLabel>

                        <input
                            type="file"
                            accept=".xls,.xlsx"
                            required
                            disabled={processing}
                            onChange={(event) => {
                                setFile(event.target.files?.[0] ?? null);
                                setErro(null);
                            }}
                            className="block w-full text-sm file:mr-3 file:rounded file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-blue-700"
                        />
                    </Field>

                    {file && (
                        <div className="rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600">
                            <strong>Ficheiro seleccionado:</strong>{' '}
                            {file.name}
                            <br />
                            <strong>Tamanho:</strong>{' '}
                            {(file.size / 1024 / 1024).toFixed(2)} MB
                        </div>
                    )}

                    <div className="flex justify-end">
                        <Button
                            type="submit"
                            disabled={processing || !file}
                        >
                            {processing
                                ? 'A processar...'
                                : 'Ler pauta e pré-visualizar'}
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
        totalLinhas > 0
            ? ((totalOk / totalLinhas) * 100).toFixed(1)
            : '0.0';

    const percNegativas =
        totalLinhas > 0
            ? ((totalErros / totalLinhas) * 100).toFixed(1)
            : '0.0';

    return (
        <div className="grid grid-cols-2 gap-0 border-b border-slate-400 bg-slate-50 text-[11px] sm:grid-cols-5">

            <div className="border-r border-slate-300 px-4 py-2">
                <div className="font-bold">ALUNOS</div>
                <div className="mt-0.5 text-base font-semibold tabular-nums">
                    {totalAlunos}
                </div>
            </div>

            <div className="border-r border-slate-300 px-4 py-2">
                <div className="font-bold">DISCIPLINAS</div>
                <div className="mt-0.5 text-base font-semibold tabular-nums">
                    {totalDisciplinas}
                </div>
            </div>

            <div className="border-r border-slate-300 px-4 py-2">
                <div className="font-bold">POSITIVAS</div>
                <div className="mt-0.5 text-base font-semibold tabular-nums text-emerald-700">
                    {totalOk}
                    <span className="text-xs"> ({percPositivas}%)</span>
                </div>
            </div>

            <div className="border-r border-slate-300 px-4 py-2">
                <div className="font-bold">ERROS</div>
                <div className="mt-0.5 text-base font-semibold tabular-nums text-red-700">
                    {totalErros}
                    <span className="text-xs"> ({percNegativas}%)</span>
                </div>
            </div>

            <div className="px-4 py-2">
                <div className="font-bold">AVISOS</div>
                <div className="mt-0.5 text-base font-semibold tabular-nums text-amber-700">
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

                <thead className="sticky top-0 z-10 bg-slate-200">
                    <tr className="border-b-2 border-slate-800">
                        <th className="border-r border-slate-400 px-2 py-2 text-center font-bold">
                            Nº
                        </th>

                        <th className="border-r border-slate-400 px-3 py-2 text-left font-bold">
                            NOME DO ALUNO
                        </th>

                        {disciplinas.map((disciplina) => (
                            <th
                                key={disciplina.id}
                                className="border-r border-slate-400 px-2 py-2 text-center font-bold"
                            >
                                {disciplina.nome}
                            </th>
                        ))}

                        <th className="border-r border-slate-400 px-2 py-2 text-center font-bold">
                            ESTADO
                        </th>

                        <th className="px-2 py-2 text-center font-bold">
                            DETALHES
                        </th>
                    </tr>
                </thead>

                <tbody>
                    {grupos.length === 0 && (
                        <tr>
                            <td
                                colSpan={disciplinas.length + 4}
                                className="px-4 py-8 text-center text-slate-500"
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

function GrupoRow({
    grupo,
    idx,
    disciplinas,
    expanded,
    onToggle,
}) {
    const estado = obterEstadoGrupo(grupo);

    return (
        <>
            <tr className="border-b border-slate-300 hover:bg-slate-50">

                <td className="border-r border-slate-300 px-2 py-1.5 text-center font-semibold tabular-nums">
                    {grupo.aluno?.numero_pauta ?? idx + 1}
                </td>

                <td className="border-r border-slate-300 px-3 py-1.5 font-medium text-slate-800">
                    {grupo.aluno?.nome_original ?? 'Aluno não identificado'}
                </td>

                {disciplinas.map((disciplina) => {
                    const row = grupo.disciplinas.get(disciplina.id);
                    const estadoLinha = row
                        ? obterEstadoLinha(row)
                        : null;

                    const cor =
                        estadoLinha === 'ERRO'
                            ? 'font-semibold text-red-700'
                            : estadoLinha === 'AVISO'
                                ? 'font-semibold text-amber-700'
                                : 'text-slate-800';

                    return (
                        <td
                            key={disciplina.id}
                            className={`border-r border-slate-300 px-2 py-1.5 text-center tabular-nums ${cor}`}
                        >
                            {row
                                ? formatarValor(obterCampo(row, 'mfd'))
                                : <span className="text-slate-300">—</span>}
                        </td>
                    );
                })}

                <td className="border-r border-slate-300 px-2 py-1.5 text-center">
                    <Badge estado={estado} />
                </td>

                <td className="px-2 py-1.5 text-center">
                    <button
                        type="button"
                        onClick={onToggle}
                        className="text-[11px] text-blue-600 hover:underline"
                        aria-expanded={expanded}
                    >
                        {expanded ? 'Ocultar' : 'Ver'}
                    </button>
                </td>
            </tr>

            {expanded && (
                <tr className="border-b border-slate-300 bg-slate-50">
                    <td
                        colSpan={disciplinas.length + 4}
                        className="p-4"
                    >
                        <DetalhesGrupo
                            grupo={grupo}
                            disciplinas={disciplinas}
                        />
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
                    <span className="text-slate-500">Nome original:</span>{' '}
                    <b>{grupo.aluno?.nome_original ?? '—'}</b>
                </div>

                <div>
                    <span className="text-slate-500">Nº pauta:</span>{' '}
                    <b>{grupo.aluno?.numero_pauta ?? '—'}</b>
                </div>

                <div>
                    <span className="text-slate-500">Estado:</span>{' '}
                    <b>{obterEstadoAluno(grupo.aluno)}</b>
                </div>

                <div>
                    <span className="text-slate-500">Disciplinas:</span>{' '}
                    <b>{grupo.linhas.length}</b>
                </div>
            </div>

            {motivosAluno.length > 0 && (
                <div className="rounded border border-amber-300 bg-amber-50 p-3 text-xs text-amber-800">
                    <strong>Observações do aluno</strong>

                    <ul className="mt-1 list-inside list-disc">
                        {motivosAluno.map((motivo, index) => (
                            <li key={index}>{String(motivo)}</li>
                        ))}
                    </ul>
                </div>
            )}

            <div className="overflow-auto rounded border bg-white">
                <table className="w-full min-w-[700px] text-[11px]">

                    <thead className="bg-slate-100">
                        <tr className="text-left">
                            <th className="p-1.5">Disciplina</th>
                            <th className="p-1.5 text-right">MAC</th>
                            <th className="p-1.5 text-right">NPP</th>
                            <th className="p-1.5 text-right">NPT</th>
                            <th className="p-1.5 text-right">MT1</th>
                            <th className="p-1.5 text-right">MT2</th>
                            <th className="p-1.5 text-right">MT3</th>
                            <th className="p-1.5 text-right">MFD</th>
                            <th className="p-1.5 text-right">Faltas</th>
                            <th className="p-1.5">Estado</th>
                            <th className="p-1.5">Observações</th>
                        </tr>
                    </thead>

                    <tbody>
                        {disciplinas.map((disciplina) => {
                            const row = grupo.disciplinas.get(disciplina.id);

                            if (!row) {
                                return null;
                            }

                            const motivos = obterMotivos(row.motivos_json);

                            return (
                                <tr
                                    key={disciplina.id}
                                    className="border-t"
                                >
                                    <td className="p-1.5 font-medium">
                                        {disciplina.nome}
                                    </td>

                                    <td className="p-1.5 text-right tabular-nums">
                                        {formatarValor(obterCampo(row, 'mac'))}
                                    </td>

                                    <td className="p-1.5 text-right tabular-nums">
                                        {formatarValor(obterCampo(row, 'npp'))}
                                    </td>

                                    <td className="p-1.5 text-right tabular-nums">
                                        {formatarValor(obterCampo(row, 'npt'))}
                                    </td>

                                    <td className="p-1.5 text-right tabular-nums">
                                        {formatarValor(obterCampo(row, 'mt1'))}
                                    </td>

                                    <td className="p-1.5 text-right tabular-nums">
                                        {formatarValor(obterCampo(row, 'mt2'))}
                                    </td>

                                    <td className="p-1.5 text-right tabular-nums">
                                        {formatarValor(obterCampo(row, 'mt3'))}
                                    </td>

                                    <td className="p-1.5 text-right font-semibold tabular-nums">
                                        {formatarValor(obterCampo(row, 'mfd'))}
                                    </td>

                                    <td className="p-1.5 text-right tabular-nums">
                                        {formatarValor(obterCampo(row, 'faltas'))}
                                    </td>

                                    <td className="p-1.5">
                                        <Badge estado={obterEstadoLinha(row)} />
                                    </td>

                                    <td className="max-w-64 p-1.5">
                                        {motivos.length > 0
                                            ? motivos.join(' · ')
                                            : '—'}
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

// ═══════════════════════════════════════════════════════════════════════════
// ASSINATURAS
// ═══════════════════════════════════════════════════════════════════════════

function PautaSignatures() {
    return (
        <div className="grid grid-cols-1 gap-8 border-t-2 border-slate-800 px-6 py-8 text-xs sm:grid-cols-3">

            <div className="text-center">
                <div className="mb-10">O Professor</div>
                <div className="mx-auto w-40 border-t border-slate-800 pt-1" />
            </div>

            <div className="text-center">
                <div className="mb-10">O Sub-Director</div>
                <div className="mx-auto w-40 border-t border-slate-800 pt-1" />
            </div>

            <div className="text-center">
                <div className="mb-10">O Director</div>
                <div className="mx-auto w-40 border-t border-slate-800 pt-1" />
            </div>
        </div>
    );
}

// ═══════════════════════════════════════════════════════════════════════════
// BADGE
// ═══════════════════════════════════════════════════════════════════════════

function Badge({ estado }) {
    const classes = {
        OK: 'border-emerald-300 bg-emerald-100 text-emerald-800',
        AVISO: 'border-amber-300 bg-amber-100 text-amber-800',
        ERRO: 'border-red-300 bg-red-100 text-red-800',
        PENDENTE: 'border-orange-300 bg-orange-100 text-orange-800',
        RESOLVIDO: 'border-emerald-300 bg-emerald-100 text-emerald-800',
        RESOLVIDA: 'border-emerald-300 bg-emerald-100 text-emerald-800',
    };

    return (
        <span
            className={`inline-flex whitespace-nowrap rounded border px-1.5 py-0.5 text-[10px] font-semibold ${classes[estado] ??
                'border-slate-300 bg-slate-100 text-slate-700'
                }`}
        >
            {estado ?? '—'}
        </span>
    );
}
