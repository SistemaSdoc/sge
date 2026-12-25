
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

// ─────────────────────────────────────────────────────────────────────────────
// HELPERS
// ─────────────────────────────────────────────────────────────────────────────

function csrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

async function apiFetch(url, { method = 'GET', body = null, json = true } = {}) {
    const headers = {
        Accept: 'application/json',
        'X-CSRF-TOKEN': csrf(),
    };

    let payload = body;

    if (json && body) {
        headers['Content-Type'] = 'application/json';
        payload = JSON.stringify(body);
    }

    const response = await fetch(url, {
        method,
        headers,
        body: payload,
        credentials: 'same-origin',
    });

    const text = await response.text();
    let data = null;

    try {
        data = text ? JSON.parse(text) : null;
    } catch {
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
                `Erro ${response.status} (${response.statusText}).`,
        );
    }

    return data;
}

function obterLinhas(data) {
    if (Array.isArray(data?.linhas)) {
        return data.linhas;
    }

    if (Array.isArray(data?.linhas?.data)) {
        return data.linhas.data;
    }

    return [];
}

function obterMotivos(motivos) {
    if (Array.isArray(motivos)) {
        return motivos;
    }

    if (typeof motivos === 'string') {
        try {
            const parsed = JSON.parse(motivos);
            return Array.isArray(parsed) ? parsed : [];
        } catch {
            return [];
        }
    }

    return [];
}

function obterDadosOrigem(row) {
    const dados = row?.dados_origem_json;

    if (!dados) return {};

    if (typeof dados === 'object') return dados;

    if (typeof dados === 'string') {
        try {
            return JSON.parse(dados);
        } catch {
            return {};
        }
    }

    return {};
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

function obterNomeAluno(row) {
    return (
        row?.batch_aluno?.nome_original ??
        row?.dados_origem_json?.nome_original ??
        'Aluno não identificado'
    );
}

function obterEstadoAluno(aluno) {
    return aluno?.estado_resolucao ?? 'PENDENTE';
}

function obterEstadoDisciplina(row) {
    return row?.disciplina_estado ?? 'PENDENTE';
}

function obterEstadoLinha(row) {
    return row?.estado ?? 'PENDENTE';
}

function obterContador(contadores, ...chaves) {
    for (const chave of chaves) {
        const valor = contadores?.[chave];

        if (valor !== null && valor !== undefined) {
            return Number(valor) || 0;
        }
    }

    return 0;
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

// Associa cada linha ao respectivo ImportBatchAluno.
// Funciona mesmo quando o controller não envia a relação batchAluno carregada.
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

// Agrupa as linhas por aluno.
// Cada aluno aparece apenas uma vez na tabela principal.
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

        // Uma disciplina ocupa uma única coluna por aluno.
        // Não substituímos uma nota válida por um valor vazio.
        const existente = grupo.disciplinas.get(disciplinaKey);

        if (!existente) {
            grupo.disciplinas.set(disciplinaKey, row);
        } else {
            const valorExistente = obterCampo(existente, 'mfd');
            const novoValor = obterCampo(row, 'mfd');

            if (
                (valorExistente === null || valorExistente === '') &&
                novoValor !== null &&
                novoValor !== ''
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

function obterEstadoGrupo(grupo) {
    const alunoResolvido =
        obterEstadoAluno(grupo.aluno) === 'RESOLVIDO';

    const disciplinasResolvidas = grupo.linhas.every(
        (row) => obterEstadoDisciplina(row) === 'RESOLVIDA',
    );

    const estados = grupo.linhas.map(obterEstadoLinha);

    if (estados.includes('ERRO')) return 'ERRO';
    if (estados.includes('AVISO')) return 'AVISO';
    if (!alunoResolvido || !disciplinasResolvidas) return 'PENDENTE';

    return 'OK';
}

function obterEstadoDisciplinaGrupo(grupo) {
    return grupo.linhas.every(
        (row) => obterEstadoDisciplina(row) === 'RESOLVIDA',
    )
        ? 'RESOLVIDA'
        : 'PENDENTE';
}

function obterMotivosGrupo(grupo) {
    const motivos = [];

    motivos.push(...obterMotivos(grupo.aluno?.motivos_json));

    grupo.linhas.forEach((row) => {
        motivos.push(...obterMotivos(row.motivos_json));
    });

    return motivos;
}

const CAMPOS_AVALIACAO = [
    { key: 'mac', label: 'MAC' },
    { key: 'npp', label: 'NPP' },
    { key: 'npt', label: 'NPT' },
    { key: 'mt1', label: 'MT1' },
    { key: 'mt2', label: 'MT2' },
    { key: 'mt3', label: 'MT3' },
    { key: 'mt', label: 'MT' },
    { key: 'mfd', label: 'MFD' },
    { key: 'exame', label: 'Exame' },
    { key: 'recurso', label: 'Recurso' },
    { key: 'faltas', label: 'Faltas' },
];

const ESTADOS = ['todos', 'OK', 'AVISO', 'ERRO', 'PENDENTE'];

// ─────────────────────────────────────────────────────────────────────────────
// PÁGINA PRINCIPAL
// ─────────────────────────────────────────────────────────────────────────────

export default function ImportarHistoricoModal({
    turmaId,
    anoLectivoId,
    turmaNome,
    onCancel,
    onSuccess,
}) {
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

    const prepararImportacao = async (formData) => {
        setErro(null);

        const data = await apiFetch(
            '/dashboard/historico/importar/preparar',
            {
                method: 'POST',
                body: formData,
                json: false,
            },
        );

        if (!data?.batch?.id) {
            throw new Error(
                data?.message ||
                    'O servidor não devolveu o lote de importação.',
            );
        }

        setBatch(data.batch);

        setPrevia({
            rows: associarAlunos(obterLinhas(data), data.alunos ?? []),
            alunos: data.alunos ?? [],
            contadores: data.batch.contadores ?? null,
        });

        setStep('previa');

        await carregarPrevia(data.batch.id);
    };

    const carregarPrevia = async (batchId) => {
        const data = await apiFetch(
            `/dashboard/historico/importar/${batchId}/previa`,
        );

        const alunos = data.alunos ?? [];

        setPrevia({
            rows: associarAlunos(obterLinhas(data), alunos),
            alunos,
            contadores: data.batch?.contadores ?? null,
        });

        if (data.batch) {
            setBatch(data.batch);
        }

        return data;
    };

    const actualizarPrevia = async () => {
        if (!batch || refreshing) return;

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

    const cancelarImportacao = async () => {
        if (confirming || refreshing) return;

        if (batch) {
            try {
                await apiFetch(
                    `/dashboard/historico/importar/${batch.id}/cancelar`,
                    { method: 'POST' },
                );
            } catch (error) {
                setErro(error.message);
                return;
            }
        }

        onCancel?.();
    };

    const grupos = useMemo(
        () => agruparPorAluno(previa.rows),
        [previa.rows],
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

        return Array.from(mapa.values());
    }, [previa.rows]);

    const totalOk = obterContador(
        previa.contadores,
        'ok',
        'total_ok',
    );

    const totalAvisos = obterContador(
        previa.contadores,
        'avisos',
        'total_avisos',
    );

    const totalErros = obterContador(
        previa.contadores,
        'erros',
        'total_erros',
    );

    const podeConfirmar =
        totalErros === 0 && totalOk + totalAvisos > 0;

    const confirmarImportacao = async () => {
        if (!batch || confirming || !podeConfirmar) return;

        setConfirming(true);
        setErro(null);

        try {
            await apiFetch(
                `/dashboard/historico/importar/${batch.id}/confirmar`,
                { method: 'POST' },
            );

            onSuccess?.();
        } catch (error) {
            setErro(error.message);
        } finally {
            setConfirming(false);
        }
    };

    return (
        <div className="min-h-screen space-y-6 bg-slate-50 p-4 md:p-6">
            <div className="mx-auto max-w-[1600px] space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div className="text-sm text-slate-500">
                            Preenchimento de histórico
                        </div>

                        <h1 className="text-2xl font-bold text-slate-900">
                            Importação de pautas históricas
                        </h1>

                        <p className="mt-1 text-sm text-slate-600">
                            Importe, confira e valide as classificações
                            dos alunos antes de confirmar.
                        </p>
                    </div>

                    <Button
                        type="button"
                        variant="outline"
                        onClick={onCancel}
                    >
                        Voltar
                    </Button>
                </div>

                {erro && (
                    <div
                        role="alert"
                        className="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
                    >
                        {erro}
                    </div>
                )}

                {step === 'upload' && (
                    <UploadForm
                        turmaId={turmaId}
                        anoLectivoId={anoLectivoId}
                        turmaNome={turmaNome}
                        onSubmit={prepararImportacao}
                    />
                )}

                {step === 'previa' && batch && (
                    <>
                        <div className="rounded-lg border bg-white p-4">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                <Informacao
                                    label="Turma"
                                    value={turmaNome}
                                />

                                <Informacao
                                    label="Alunos"
                                    value={grupos.length}
                                />

                                <Informacao
                                    label="Disciplinas"
                                    value={disciplinas.length}
                                />

                                <Informacao
                                    label="Estado do lote"
                                    value={batch.estado}
                                />
                            </div>

                            <div className="mt-4 border-t pt-3">
                                <div className="text-xs text-slate-500">
                                    Identificador do lote
                                </div>

                                <div className="break-all font-mono text-xs text-slate-700">
                                    {batch.id}
                                </div>

                                <div className="mt-2 text-xs text-slate-500">
                                    Modo: {formatarValor(batch.modo)}
                                </div>
                            </div>
                        </div>

                        <Contadores
                            contadores={previa.contadores}
                            totalAlunos={grupos.length}
                            totalLinhas={previa.rows.length}
                        />

                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 className="text-lg font-semibold text-slate-900">
                                    Pré-visualização da pauta
                                </h2>

                                <p className="text-sm text-slate-500">
                                    Cada aluno aparece uma única vez.
                                    As disciplinas são apresentadas nas colunas.
                                </p>
                            </div>

                            <Button
                                type="button"
                                variant="outline"
                                onClick={actualizarPrevia}
                                disabled={refreshing || confirming}
                            >
                                {refreshing
                                    ? 'A actualizar...'
                                    : 'Actualizar pré-visualização'}
                            </Button>
                        </div>

                        <PreviaTable
                            grupos={grupos}
                            disciplinas={disciplinas}
                        />

                        <div className="flex flex-wrap items-center justify-between gap-3 border-t pt-4">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={cancelarImportacao}
                                disabled={confirming || refreshing}
                            >
                                Cancelar importação
                            </Button>

                            <div className="flex flex-wrap items-center gap-2">
                                <a
                                    href={`/dashboard/historico/importar/${batch.id}/relatorio`}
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
                                        : `Confirmar importação (${totalOk + totalAvisos})`}
                                </Button>
                            </div>
                        </div>

                        {!podeConfirmar && (
                            <p className="text-right text-xs text-amber-700">
                                A confirmação está indisponível enquanto
                                existirem erros ou não houver linhas válidas.
                            </p>
                        )}
                    </>
                )}
            </div>
        </div>
    );
}

// ─────────────────────────────────────────────────────────────────────────────
// INFORMAÇÃO
// ─────────────────────────────────────────────────────────────────────────────

function Informacao({ label, value }) {
    return (
        <div className="min-w-0">
            <div className="text-xs text-slate-500">{label}</div>
            <div className="truncate font-semibold text-slate-800">
                {formatarValor(value)}
            </div>
        </div>
    );
}

// ─────────────────────────────────────────────────────────────────────────────
// FORMULÁRIO DE UPLOAD
// ─────────────────────────────────────────────────────────────────────────────

function UploadForm({
    turmaId,
    anoLectivoId,
    turmaNome,
    onSubmit,
}) {
    const [modo, setModo] = useState('COMPONENTES');
    const [file, setFile] = useState(null);
    const [processing, setProcessing] = useState(false);
    const [erro, setErro] = useState(null);

    const submit = async (event) => {
        event.preventDefault();

        if (!turmaId || !anoLectivoId || !file) {
            setErro(
                'Não foi possível identificar a turma, o ano lectivo ou o ficheiro.',
            );
            return;
        }

        setProcessing(true);
        setErro(null);

        const formData = new FormData();

        formData.append('ficheiro', file);
        formData.append('turma_id', turmaId);
        formData.append('ano_lectivo_id', anoLectivoId);
        formData.append('modo', modo);

        try {
            await onSubmit(formData);
        } catch (error) {
            setErro(error.message);
        } finally {
            setProcessing(false);
        }
    };

    return (
        <div className="rounded-lg border bg-white p-5">
            <div className="mb-5">
                <h2 className="text-lg font-semibold text-slate-900">
                    Carregar pauta
                </h2>

                <p className="text-sm text-slate-500">
                    Seleccione o ficheiro Excel que contém as classificações.
                </p>
            </div>

            <form onSubmit={submit} className="max-w-2xl space-y-5">
                <div className="rounded-md border bg-slate-50 p-3">
                    <div className="text-xs text-slate-500">
                        Turma seleccionada
                    </div>

                    <div className="font-medium text-slate-800">
                        {turmaNome || 'Turma actual'}
                    </div>
                </div>

                {erro && (
                    <div
                        role="alert"
                        className="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"
                    >
                        {erro}
                    </div>
                )}

                <Field>
                    <FieldLabel>Modo de importação</FieldLabel>

                    <Select value={modo} onValueChange={setModo}>
                        <SelectTrigger>
                            <SelectValue />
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
                        Ficheiro da pauta (.xls / .xlsx)
                    </FieldLabel>

                    <input
                        type="file"
                        accept=".xls,.xlsx"
                        onChange={(event) => {
                            setFile(event.target.files?.[0] ?? null);
                            setErro(null);
                        }}
                        className="block w-full text-sm file:mr-3 file:rounded file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-blue-700"
                    />
                </Field>

                {file && (
                    <div className="rounded border bg-slate-50 p-3 text-sm">
                        <div className="font-medium text-slate-800">
                            {file.name}
                        </div>

                        <div className="text-xs text-slate-500">
                            {(file.size / 1024).toFixed(1)} KB
                        </div>
                    </div>
                )}

                <div className="flex justify-end">
                    <Button
                        type="submit"
                        disabled={
                            processing ||
                            !turmaId ||
                            !anoLectivoId ||
                            !file
                        }
                    >
                        {processing
                            ? 'A processar pauta...'
                            : 'Ler pauta e pré-visualizar'}
                    </Button>
                </div>
            </form>
        </div>
    );
}

// ─────────────────────────────────────────────────────────────────────────────
// CONTADORES
// ─────────────────────────────────────────────────────────────────────────────

function Contadores({ contadores, totalAlunos, totalLinhas }) {
    const items = [
        {
            label: 'Alunos',
            value: totalAlunos,
            cls: 'text-slate-800',
        },
        {
            label: 'Linhas de avaliação',
            value: obterContador(contadores, 'total') || totalLinhas,
            cls: 'text-slate-800',
        },
        {
            label: 'OK',
            value: obterContador(contadores, 'ok', 'total_ok'),
            cls: 'text-emerald-600',
        },
        {
            label: 'Avisos',
            value: obterContador(contadores, 'avisos', 'total_avisos'),
            cls: 'text-amber-600',
        },
        {
            label: 'Erros',
            value: obterContador(contadores, 'erros', 'total_erros'),
            cls: 'text-red-600',
        },
        {
            label: 'Alunos resolvidos',
            value: obterContador(
                contadores,
                'alunos_resolvidos',
                'alunos_ok',
            ),
            cls: 'text-emerald-600',
        },
        {
            label: 'Alunos pendentes',
            value: obterContador(
                contadores,
                'alunos_pendentes',
                'alunos_inexistentes',
            ),
            cls: 'text-amber-600',
        },
        {
            label: 'Alunos ambíguos',
            value: obterContador(contadores, 'alunos_ambiguos'),
            cls: 'text-amber-600',
        },
        {
            label: 'Disciplinas processadas',
            value: obterContador(
                contadores,
                'disciplinas_processadas',
                'disciplinas_ok',
            ),
            cls: 'text-emerald-600',
        },
        {
            label: 'Disciplinas não resolvidas',
            value: obterContador(
                contadores,
                'disciplinas_nao_resolvidas',
                'disciplinas_desconhecidas',
            ),
            cls: 'text-red-600',
        },
    ];

    return (
        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            {items.map((item) => (
                <div
                    key={item.label}
                    className="rounded-lg border bg-white p-3"
                >
                    <div className="text-[10px] uppercase tracking-wide text-slate-500">
                        {item.label}
                    </div>

                    <div className={`mt-1 text-xl font-bold ${item.cls}`}>
                        {item.value}
                    </div>
                </div>
            ))}
        </div>
    );
}

// ─────────────────────────────────────────────────────────────────────────────
// TABELA AGRUPADA POR ALUNO
// ─────────────────────────────────────────────────────────────────────────────

function PreviaTable({ grupos, disciplinas }) {
    const [filtro, setFiltro] = useState('todos');
    const [pesquisa, setPesquisa] = useState('');
    const [expandidos, setExpandidos] = useState({});

    const filtrados = useMemo(() => {
        const termo = normalizarTexto(pesquisa);

        return grupos.filter((grupo) => {
            const estado = obterEstadoGrupo(grupo);

            const correspondeEstado =
                filtro === 'todos' || estado === filtro;

            const correspondePesquisa =
                !termo ||
                normalizarTexto(grupo.aluno?.nome_original).includes(termo) ||
                String(grupo.aluno?.numero_pauta ?? '').includes(termo);

            return correspondeEstado && correspondePesquisa;
        });
    }, [grupos, filtro, pesquisa]);

    const alternarDetalhes = (id) => {
        setExpandidos((actual) => ({
            ...actual,
            [id]: !actual[id],
        }));
    };

    return (
        <div className="space-y-3">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="flex flex-wrap gap-1">
                    {ESTADOS.map((estado) => (
                        <button
                            key={estado}
                            type="button"
                            onClick={() => setFiltro(estado)}
                            className={`rounded-md px-3 py-1.5 text-xs font-medium ${
                                filtro === estado
                                    ? 'bg-blue-600 text-white'
                                    : 'border bg-white text-slate-700 hover:bg-slate-100'
                            }`}
                        >
                            {estado === 'todos' ? 'Todos' : estado}
                        </button>
                    ))}
                </div>

                <input
                    type="search"
                    value={pesquisa}
                    onChange={(event) => setPesquisa(event.target.value)}
                    placeholder="Pesquisar número ou nome do aluno..."
                    className="w-full rounded-md border bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 sm:w-72"
                />
            </div>

            <div className="flex items-center justify-between text-xs text-slate-500">
                <span>
                    A mostrar {filtrados.length} de {grupos.length} alunos.
                </span>

                <span>
                    {disciplinas.length} disciplinas
                </span>
            </div>

            <div className="overflow-auto rounded-lg border bg-white">
                <table className="w-full min-w-max border-collapse text-sm">
                    <thead className="sticky top-0 z-10 bg-slate-100">
                        <tr className="border-b text-left">
                            <th className="whitespace-nowrap px-3 py-3 text-center">
                                N.º
                            </th>

                            <th className="min-w-[260px] whitespace-nowrap px-3 py-3">
                                Nome do aluno
                            </th>

                            {disciplinas.map((disciplina) => (
                                <th
                                    key={disciplina.id}
                                    className="min-w-[115px] whitespace-nowrap px-3 py-3 text-center"
                                >
                                    {disciplina.nome}
                                </th>
                            ))}

                            <th className="whitespace-nowrap px-3 py-3 text-center">
                                Estado
                            </th>

                            <th className="whitespace-nowrap px-3 py-3 text-center">
                                Detalhes
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        {filtrados.length === 0 && (
                            <tr>
                                <td
                                    colSpan={disciplinas.length + 4}
                                    className="px-4 py-12 text-center text-sm text-slate-500"
                                >
                                    Não existem alunos para os critérios seleccionados.
                                </td>
                            </tr>
                        )}

                        {filtrados.map((grupo) => (
                            <LinhaAluno
                                key={grupo.id}
                                grupo={grupo}
                                disciplinas={disciplinas}
                                expanded={Boolean(expandidos[grupo.id])}
                                onToggle={() => alternarDetalhes(grupo.id)}
                            />
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

// ─────────────────────────────────────────────────────────────────────────────
// LINHA DO ALUNO
// ─────────────────────────────────────────────────────────────────────────────

function LinhaAluno({
    grupo,
    disciplinas,
    expanded,
    onToggle,
}) {
    const estado = obterEstadoGrupo(grupo);

    return (
        <>
            <tr className="border-b transition-colors hover:bg-slate-50">
                <td className="px-3 py-3 text-center font-medium tabular-nums">
                    {formatarValor(grupo.aluno?.numero_pauta)}
                </td>

                <td className="px-3 py-3">
                    <div className="font-medium text-slate-800">
                        {grupo.aluno?.nome_original ??
                            'Aluno não identificado'}
                    </div>

                    <div className="mt-1 text-[10px] text-slate-500">
                        {grupo.linhas.length} disciplinas registadas
                    </div>
                </td>

                {disciplinas.map((disciplina) => {
                    const row = grupo.disciplinas.get(disciplina.id);

                    return (
                        <td
                            key={disciplina.id}
                            className="px-3 py-3 text-center tabular-nums"
                        >
                            {row ? (
                                <span
                                    className={
                                        obterEstadoDisciplina(row) === 'RESOLVIDA'
                                            ? 'font-medium text-slate-800'
                                            : 'font-medium text-amber-700'
                                    }
                                >
                                    {formatarValor(obterCampo(row, 'mfd'))}
                                </span>
                            ) : (
                                <span className="text-slate-300">—</span>
                            )}
                        </td>
                    );
                })}

                <td className="px-3 py-3 text-center">
                    <Badge estado={estado} />
                </td>

                <td className="px-3 py-3 text-center">
                    <button
                        type="button"
                        onClick={onToggle}
                        className="font-medium text-blue-600 hover:underline"
                    >
                        {expanded ? 'Ocultar' : 'Ver detalhes'}
                    </button>
                </td>
            </tr>

            {expanded && (
                <tr className="border-b bg-slate-50">
                    <td
                        colSpan={disciplinas.length + 4}
                        className="p-4"
                    >
                        <DetalhesAluno
                            grupo={grupo}
                            disciplinas={disciplinas}
                        />
                    </td>
                </tr>
            )}
        </>
    );
}

// ─────────────────────────────────────────────────────────────────────────────
// DETALHES DO ALUNO E DAS DISCIPLINAS
// ─────────────────────────────────────────────────────────────────────────────

function DetalhesAluno({ grupo, disciplinas }) {
    const motivosAluno = obterMotivos(grupo.aluno?.motivos_json);
    const motivosGrupo = obterMotivosGrupo(grupo);

    return (
        <div className="space-y-4">
            <div className="grid grid-cols-1 gap-3 md:grid-cols-3">
                <div className="rounded-md border bg-white p-3">
                    <h4 className="mb-3 font-semibold text-slate-800">
                        Identificação do aluno
                    </h4>

                    <CampoDetalhe
                        label="Nome original"
                        value={grupo.aluno?.nome_original}
                    />

                    <CampoDetalhe
                        label="Número da pauta"
                        value={grupo.aluno?.numero_pauta}
                    />

                    <CampoDetalhe
                        label="Aluno ID"
                        value={grupo.aluno?.aluno_id}
                    />

                    <CampoDetalhe
                        label="Matrícula ID"
                        value={grupo.aluno?.turma_aluno_id}
                    />

                    <CampoDetalhe
                        label="Estado de resolução"
                        value={grupo.aluno?.estado_resolucao}
                    />

                    <CampoDetalhe
                        label="Resultado final"
                        value={grupo.aluno?.resultado_final}
                    />

                    <CampoDetalhe
                        label="Quadro de honra"
                        value={grupo.aluno?.quadro_honra}
                    />
                </div>

                <div className="rounded-md border bg-white p-3">
                    <h4 className="mb-3 font-semibold text-slate-800">
                        Resumo da importação
                    </h4>

                    <CampoDetalhe
                        label="Total de disciplinas"
                        value={grupo.linhas.length}
                    />

                    <CampoDetalhe
                        label="Estado do aluno"
                        value={obterEstadoAluno(grupo.aluno)}
                    />

                    <CampoDetalhe
                        label="Estado das disciplinas"
                        value={obterEstadoDisciplinaGrupo(grupo)}
                    />

                    <CampoDetalhe
                        label="Estado geral"
                        value={obterEstadoGrupo(grupo)}
                    />

                    <CampoDetalhe
                        label="Registo do lote"
                        value={grupo.aluno?.id}
                    />
                </div>

                <div className="rounded-md border bg-white p-3">
                    <h4 className="mb-3 font-semibold text-slate-800">
                        Motivos de validação
                    </h4>

                    {motivosGrupo.length > 0 ? (
                        <ListaMotivos motivos={motivosGrupo} />
                    ) : (
                        <p className="text-xs text-slate-500">
                            Não existem motivos de validação registados.
                        </p>
                    )}
                </div>
            </div>

            <div className="overflow-auto rounded-md border bg-white">
                <table className="w-full min-w-[900px] text-xs">
                    <thead className="bg-slate-100">
                        <tr className="text-left">
                            <th className="p-2">Disciplina</th>
                            <th className="p-2 text-right">MAC</th>
                            <th className="p-2 text-right">NPP</th>
                            <th className="p-2 text-right">NPT</th>
                            <th className="p-2 text-right">MT1</th>
                            <th className="p-2 text-right">MT2</th>
                            <th className="p-2 text-right">MT3</th>
                            <th className="p-2 text-right">MT</th>
                            <th className="p-2 text-right">MFD</th>
                            <th className="p-2 text-right">Exame</th>
                            <th className="p-2 text-right">Recurso</th>
                            <th className="p-2 text-right">Faltas</th>
                            <th className="p-2">Estado</th>
                            <th className="p-2">Origem</th>
                        </tr>
                    </thead>

                    <tbody>
                        {disciplinas.map((disciplina) => {
                            const row = grupo.disciplinas.get(disciplina.id);

                            if (!row) return null;

                            return (
                                <tr
                                    key={disciplina.id}
                                    className="border-t"
                                >
                                    <td className="p-2 font-medium">
                                        {disciplina.nome}
                                    </td>

                                    {CAMPOS_AVALIACAO.map((campo) => (
                                        <td
                                            key={campo.key}
                                            className="p-2 text-right tabular-nums"
                                        >
                                            {formatarValor(
                                                obterCampo(row, campo.key),
                                            )}
                                        </td>
                                    ))}

                                    <td className="p-2">
                                        <Badge
                                            estado={obterEstadoLinha(row)}
                                        />
                                    </td>

                                    <td className="p-2">
                                        <button
                                            type="button"
                                            onClick={() => {
                                                const element =
                                                    document.getElementById(
                                                        `origem-${row.id}`,
                                                    );

                                                element?.open
                                                    ? (element.open = false)
                                                    : (element.open = true);
                                            }}
                                            className="text-blue-600 hover:underline"
                                        >
                                            Dados
                                        </button>
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </div>

            {grupo.linhas.map((row) => (
                <details
                    key={row.id}
                    id={`origem-${row.id}`}
                    className="rounded-md border bg-white p-3"
                >
                    <summary className="cursor-pointer text-xs font-semibold text-slate-700">
                        {obterNomeDisciplina(row)} — Dados originais e fórmulas
                    </summary>

                    <div className="mt-3 grid grid-cols-1 gap-3 lg:grid-cols-2">
                        <div>
                            <h5 className="mb-2 text-xs font-semibold">
                                Dados de origem
                            </h5>

                            <pre className="max-h-64 overflow-auto whitespace-pre-wrap break-all rounded bg-slate-900 p-3 text-[10px] text-slate-100">
                                {JSON.stringify(
                                    obterDadosOrigem(row),
                                    null,
                                    2,
                                )}
                            </pre>
                        </div>

                        <div>
                            <h5 className="mb-2 text-xs font-semibold">
                                Fórmulas originais
                            </h5>

                            <pre className="max-h-64 overflow-auto whitespace-pre-wrap break-all rounded bg-slate-900 p-3 text-[10px] text-slate-100">
                                {JSON.stringify(
                                    row.formulas_json ?? {},
                                    null,
                                    2,
                                )}
                            </pre>
                        </div>
                    </div>

                    <div className="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <CampoDetalhe
                            label="Linha ID"
                            value={row.id}
                        />

                        <CampoDetalhe
                            label="Linha de origem"
                            value={row.linha_origem}
                        />

                        <CampoDetalhe
                            label="Disciplina ID"
                            value={row.disciplina_id}
                        />

                        <CampoDetalhe
                            label="Estado da disciplina"
                            value={row.disciplina_estado}
                        />
                    </div>

                    {obterMotivos(row.motivos_json).length > 0 && (
                        <div className="mt-3">
                            <h5 className="mb-2 text-xs font-semibold">
                                Motivos desta disciplina
                            </h5>

                            <ListaMotivos
                                motivos={obterMotivos(row.motivos_json)}
                            />
                        </div>
                    )}
                </details>
            ))}

            {motivosAluno.length > 0 && (
                <div className="rounded-md border border-amber-200 bg-amber-50 p-3">
                    <h4 className="mb-2 text-xs font-semibold text-amber-900">
                        Motivos específicos do aluno
                    </h4>

                    <ListaMotivos motivos={motivosAluno} />
                </div>
            )}
        </div>
    );
}

// ─────────────────────────────────────────────────────────────────────────────
// COMPONENTES DE DETALHE
// ─────────────────────────────────────────────────────────────────────────────

function CampoDetalhe({ label, value }) {
    return (
        <div className="mb-1 grid grid-cols-[125px_1fr] gap-2 text-[11px]">
            <span className="text-slate-500">{label}</span>

            <span className="break-all font-medium text-slate-800">
                {formatarValor(value)}
            </span>
        </div>
    );
}

function ListaMotivos({ motivos }) {
    return (
        <ul className="list-inside list-disc space-y-1 text-xs text-amber-800">
            {motivos.map((motivo, index) => (
                <li key={index}>
                    {typeof motivo === 'object'
                        ? JSON.stringify(motivo)
                        : String(motivo)}
                </li>
            ))}
        </ul>
    );
}

// ─────────────────────────────────────────────────────────────────────────────
// ESTADO VISUAL
// ─────────────────────────────────────────────────────────────────────────────

function Badge({ estado }) {
    const classes = {
        OK: 'bg-emerald-100 text-emerald-800',
        AVISO: 'bg-amber-100 text-amber-800',
        ERRO: 'bg-red-100 text-red-800',
        PENDENTE: 'bg-orange-100 text-orange-800',
    };

    return (
        <span
            className={`inline-flex whitespace-nowrap rounded px-2 py-1 text-[10px] font-semibold ${
                classes[estado] ?? 'bg-slate-100 text-slate-700'
            }`}
        >
            {estado ?? 'SEM ESTADO'}
        </span>
    );
}
