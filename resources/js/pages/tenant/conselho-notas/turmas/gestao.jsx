import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    BookOpen,
    FileText,
    History,
    RotateCcw,
    Save,
} from 'lucide-react';
import { useMemo, useState } from 'react';

import {
    alterar,
    reverter,
} from '@/actions/App/Http/Controllers/Tenant/ConselhoNotaController';
import { EmptyState } from '@/components/empty-state';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Breadcrumb,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';

import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';




import { index as conselhoNotasIndex } from '@/routes/tenant/dashboard/conselho-notas';

const CAMPOS_POR_PERIODO = {
    1: [
        { key: 'mac', label: 'MAC', step: '0.1' },
        { key: 'nota_prova_professor', label: 'Prova do Professor', step: '0.1' },
        { key: 'nota_prova_trimestral', label: 'Prova Trimestral', step: '0.1' },
        { key: 'faltas', label: 'Faltas', step: '1' },
    ],
    2: [
        { key: 'mac', label: 'MAC', step: '0.1' },
        { key: 'nota_prova_professor', label: 'Prova do Professor', step: '0.1' },
        { key: 'nota_prova_trimestral', label: 'Prova Trimestral', step: '0.1' },
        { key: 'faltas', label: 'Faltas', step: '1' },
    ],
    3: [
        { key: 'mac', label: 'MAC', step: '0.1' },
        { key: 'nota_prova_professor', label: 'Prova do Professor', step: '0.1' },
        { key: 'nota_prova_trimestral', label: 'Prova Trimestral', step: '0.1' },
        { key: 'faltas', label: 'Faltas', step: '1' },
    ],
    4: [
        { key: 'media_trimestral', label: 'Nota de Recurso', step: '0.1' },
    ],
};

const NOMES_CAMPOS = {
    mac: 'MAC',
    nota_prova_professor: 'Prova do Professor',
    nota_prova_trimestral: 'Prova Trimestral',
    media_trimestral: 'Média Trimestral / Recurso',
    faltas: 'Faltas',
};

function nomePeriodo(periodo) {
    const nomes = {
        1: '1.º Trimestre',
        2: '2.º Trimestre',
        3: '3.º Trimestre',
        4: 'Recurso',
    };

    return nomes[periodo] ?? `Período ${periodo}`;
}

function formatarValor(valor, campo = '') {
    if (valor === null || valor === undefined || valor === '') {
        return '—';
    }

    const numero = Number(valor);

    if (!Number.isNaN(numero) && String(valor).trim() !== '') {
        return new Intl.NumberFormat('pt-PT', {
            maximumFractionDigits: campo === 'faltas' ? 0 : 1,
        }).format(numero);
    }

    return String(valor);
}

function formatarData(data) {
    if (!data) {
        return '—';
    }

    const dataConvertida = new Date(data);

    if (Number.isNaN(dataConvertida.getTime())) {
        return String(data);
    }

    return new Intl.DateTimeFormat('pt-PT', {
        dateStyle: 'short',
        timeStyle: 'short',
    }).format(dataConvertida);
}

function obterValor(decisao, propriedade) {
    const valor = decisao?.[propriedade];

    if (valor && typeof valor === 'object') {
        return valor.valor ?? null;
    }

    return valor;
}

export default function GestaoConselhoNotas({
    turma,
    disciplinas = [],
    notas = [],
    decisoes = [],
}) {
    const [disciplinaSelecionada, setDisciplinaSelecionada] = useState('todas');
    const [periodoSelecionado, setPeriodoSelecionado] = useState('todos');
    const [alunoSelecionado, setAlunoSelecionado] = useState('todos');
    const [notaSelecionada, setNotaSelecionada] = useState(null);
    const [campoSelecionado, setCampoSelecionado] = useState('');
    const [decisaoSelecionada, setDecisaoSelecionada] = useState(null);

    const formularioAlteracao = useForm({
        alteracoes: {},
        motivo: '',
    });

    const formularioReversao = useForm({
        motivo: '',
    });

    const disciplinaActual = disciplinas.find(
        (disciplina) => disciplina.id === disciplinaSelecionada,
    );

    const periodosDisponiveis = useMemo(() => {
        if (disciplinaSelecionada === 'todas') {
            return [...new Set(
                disciplinas.flatMap((disciplina) => disciplina.periodos ?? []),
            )].sort((a, b) => a - b);
        }

        return disciplinaActual?.periodos ?? [];
    }, [disciplinaSelecionada, disciplinaActual, disciplinas]);

    const alunosDisponiveis = useMemo(() => {
        const nomes = notas
            .filter((nota) => {
                const disciplinaValida =
                    disciplinaSelecionada === 'todas' ||
                    nota.turma_disciplina_professor_id === disciplinaSelecionada;

                const periodoValido =
                    periodoSelecionado === 'todos' ||
                    String(nota.periodo) === periodoSelecionado;

                return disciplinaValida && periodoValido;
            })
            .map((nota) => nota.aluno);

        return [...new Set(nomes)].sort((a, b) =>
            a.localeCompare(b, 'pt'),
        );
    }, [notas, disciplinaSelecionada, periodoSelecionado]);

    const notasFiltradas = useMemo(() => {
        return notas.filter((nota) => {
            const disciplinaValida =
                disciplinaSelecionada === 'todas' ||
                nota.turma_disciplina_professor_id === disciplinaSelecionada;

            const periodoValido =
                periodoSelecionado === 'todos' ||
                String(nota.periodo) === periodoSelecionado;

            const alunoValido =
                alunoSelecionado === 'todos' ||
                nota.aluno === alunoSelecionado;

            return disciplinaValida && periodoValido && alunoValido;
        });
    }, [
        notas,
        disciplinaSelecionada,
        periodoSelecionado,
        alunoSelecionado,
    ]);

    const decisoesFiltradas = useMemo(() => {
        return decisoes.filter((decisao) => {
            const disciplinaValida =
                disciplinaSelecionada === 'todas' ||
                decisao.turma_disciplina_professor_id === disciplinaSelecionada;

            const periodoValido =
                periodoSelecionado === 'todos' ||
                String(decisao.periodo) === periodoSelecionado;

            const alunoValido =
                alunoSelecionado === 'todos' ||
                decisao.aluno === alunoSelecionado;

            return disciplinaValida && periodoValido && alunoValido;
        });
    }, [
        decisoes,
        disciplinaSelecionada,
        periodoSelecionado,
        alunoSelecionado,
    ]);

    const camposDisponiveis = notaSelecionada
        ? CAMPOS_POR_PERIODO[notaSelecionada.periodo] ?? []
        : [];

    const campoActual = camposDisponiveis.find(
        (campo) => campo.key === campoSelecionado,
    );

    function seleccionarNota(nota) {

        setNotaSelecionada(nota);
        setCampoSelecionado('');
        formularioAlteracao.reset();
        formularioAlteracao.clearErrors();
    }

    function cancelarAlteracao() {
        setNotaSelecionada(null);
        setCampoSelecionado('');
        formularioAlteracao.reset();
        formularioAlteracao.clearErrors();
    }


    function submeterAlteracao(event) {
        event.preventDefault();

        if (!notaSelecionada || !campoActual) {
            return;
        }

        const valor = formularioAlteracao.data.alteracoes[campoActual.key];

        if (valor === undefined || valor === '') {
            return;
        }

        if (!formularioAlteracao.data.motivo.trim()) {
            return;
        }

        if (!window.confirm(
            'Confirma o registo desta alteração? A decisão será gravada imediatamente e ficará no histórico imutável.',
        )) {
            return;
        }

        formularioAlteracao.transform((dados) => ({
            ...dados,
            alteracoes: {
                [campoActual.key]: dados.alteracoes[campoActual.key],
            },
        }));

        formularioAlteracao.post(
            alterar({
                turma: turma.id,
                nota: notaSelecionada.id,
            }).url,
            {
                preserveScroll: true,

                onSuccess: () => {
                    cancelarAlteracao();
                },

                onError: (errors) => {
                    console.error('[ConselhoNotas] onError:', errors);
                },

            },
        );
    }


    function submeterReversao(event) {
        event.preventDefault();

        if (!decisaoSelecionada || !formularioReversao.data.motivo.trim()) {
            return;
        }

        if (!window.confirm(
            'Confirma a reversão desta decisão? Será criado um novo registo no histórico. A decisão original não será apagada.',
        )) {
            return;
        }

        formularioReversao.post(
            reverter({
                turma: turma.id,
                decisao: decisaoSelecionada.id,
            }).url,
            {
                preserveScroll: true,
                onSuccess: () => {
                    setDecisaoSelecionada(null);
                    formularioReversao.reset();
                },
            },
        );
    }

    function abrirReversao(decisao) {
        setDecisaoSelecionada(decisao);
        formularioReversao.reset();
        formularioReversao.clearErrors();
    }

    function cancelarReversao() {
        setDecisaoSelecionada(null);
        formularioReversao.reset();
        formularioReversao.clearErrors();
    }

    return (
        <>
            <Head title={`Gestão do Conselho de Notas — ${turma.nome}`} />

            <div className="flex flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col gap-4">
                    <Breadcrumb>
                        <BreadcrumbList className="flex-wrap">
                            <BreadcrumbItem>
                                <BreadcrumbPage className="text-sm font-semibold text-secondary">
                                    <Link href={conselhoNotasIndex().url}>
                                        Conselho de Notas
                                    </Link>
                                </BreadcrumbPage>
                            </BreadcrumbItem>

                            <BreadcrumbSeparator />

                            <BreadcrumbItem>
                                <BreadcrumbPage className="line-clamp-2 text-sm font-semibold text-primary">
                                    {turma.nome ?? 'Turma'}
                                </BreadcrumbPage>
                            </BreadcrumbItem>
                        </BreadcrumbList>
                    </Breadcrumb>

                    <div>


                        <p className="text-sm text-muted-foreground">
                            {turma.nome}
                            {turma.classe ? ` · ${turma.classe}` : ''}
                            {turma.turno ? ` · ${turma.turno}` : ''}
                            {turma.curso ? ` · ${turma.curso}` : ''}
                        </p>
                    </div>
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                            <CardDescription>Notas elegíveis</CardDescription>
                            <BookOpen className="size-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <p className="text-2xl font-bold">
                                {notas.length}
                            </p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                            <CardDescription>Decisões registadas</CardDescription>
                            <History className="size-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <p className="text-2xl font-bold">
                                {decisoes.length}
                            </p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                            <CardDescription>Reversões registadas</CardDescription>
                            <RotateCcw className="size-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <p className="text-2xl font-bold">
                                {decisoes.filter(
                                    (decisao) => decisao.tipo === 'reversao',
                                ).length}
                            </p>
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Filtros</CardTitle>
                        <CardDescription>
                            Seleccione a disciplina, o período e o aluno para
                            consultar notas e decisões.
                        </CardDescription>
                    </CardHeader>

                    <CardContent className="grid gap-4 md:grid-cols-3">
                        <div className="space-y-2">
                            <label className="text-sm font-medium">
                                Disciplina
                            </label>

                            <Select
                                value={disciplinaSelecionada}
                                onValueChange={(valor) => {
                                    setDisciplinaSelecionada(valor);
                                    setPeriodoSelecionado('todos');
                                    setAlunoSelecionado('todos');
                                    cancelarAlteracao();
                                }}
                            >
                                <SelectTrigger>
                                    <SelectValue placeholder="Todas as disciplinas" />
                                </SelectTrigger>

                                <SelectContent>
                                    <SelectItem value="todas">
                                        Todas as disciplinas
                                    </SelectItem>

                                    {disciplinas.map((disciplina) => (
                                        <SelectItem
                                            key={disciplina.id}
                                            value={disciplina.id}
                                        >
                                            {disciplina.nome}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="space-y-2">
                            <label className="text-sm font-medium">
                                Período
                            </label>

                            <Select
                                value={periodoSelecionado}
                                onValueChange={(valor) => {
                                    setPeriodoSelecionado(valor);
                                    setAlunoSelecionado('todos');
                                    cancelarAlteracao();
                                }}
                            >
                                <SelectTrigger>
                                    <SelectValue placeholder="Todos os períodos" />
                                </SelectTrigger>

                                <SelectContent>
                                    <SelectItem value="todos">
                                        Todos os períodos
                                    </SelectItem>

                                    {periodosDisponiveis.map((periodo) => (
                                        <SelectItem
                                            key={periodo}
                                            value={String(periodo)}
                                        >
                                            {nomePeriodo(periodo)}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="space-y-2">
                            <label className="text-sm font-medium">
                                Aluno
                            </label>

                            <Select
                                value={alunoSelecionado}
                                onValueChange={setAlunoSelecionado}
                            >
                                <SelectTrigger>
                                    <SelectValue placeholder="Todos os alunos" />
                                </SelectTrigger>

                                <SelectContent>
                                    <SelectItem value="todos">
                                        Todos os alunos
                                    </SelectItem>

                                    {alunosDisponiveis.map((aluno) => (
                                        <SelectItem key={aluno} value={aluno}>
                                            {aluno}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Notas elegíveis para decisão</CardTitle>
                        <CardDescription>
                            Apenas notas de pautas publicadas e alunos elegíveis
                            são apresentadas. Seleccione uma nota para registar
                            uma alteração.
                        </CardDescription>
                    </CardHeader>

                    <CardContent>
                        {notasFiltradas.length === 0 ? (
                            <EmptyState
                                icon={FileText}
                                title="Sem notas disponíveis"
                                description="Não existem notas que correspondam aos filtros seleccionados."
                            />
                        ) : (
                            <div className="overflow-x-auto">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Aluno</TableHead>
                                            <TableHead>Disciplina</TableHead>
                                            <TableHead>Período</TableHead>
                                            <TableHead>MAC</TableHead>
                                            <TableHead>P.P</TableHead>
                                            <TableHead>P.T</TableHead>
                                            <TableHead>Faltas</TableHead>
                                            <TableHead className="text-right">
                                                Acção
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>

                                    <TableBody>
                                        {notasFiltradas.map((nota) => (
                                            <TableRow key={nota.id}>
                                                <TableCell className="font-medium">
                                                    {nota.aluno}
                                                </TableCell>

                                                <TableCell>
                                                    {nota.disciplina}
                                                </TableCell>

                                                <TableCell>
                                                    {nomePeriodo(nota.periodo)}
                                                </TableCell>

                                                <TableCell>
                                                    {formatarValor(nota.valores?.mac, 'mac')}
                                                </TableCell>

                                                <TableCell>
                                                    {formatarValor(nota.valores?.nota_prova_professor)}
                                                </TableCell>

                                                <TableCell>
                                                    {formatarValor(nota.valores?.nota_prova_trimestral)}
                                                </TableCell>

                                                <TableCell>
                                                    {formatarValor(nota.valores?.faltas, 'faltas')}
                                                </TableCell>

                                                <TableCell className="text-right">
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() => seleccionarNota(nota)}
                                                    >
                                                        <Save className="mr-2 size-4" />
                                                        Alterar
                                                    </Button>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>
                        )}
                    </CardContent>
                </Card>

                {notaSelecionada && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Registar alteração</CardTitle>
                            <CardDescription>
                                {notaSelecionada.aluno} · {notaSelecionada.disciplina}
                                {' · '}
                                {nomePeriodo(notaSelecionada.periodo)}
                            </CardDescription>
                        </CardHeader>

                        <CardContent>
                            <form
                                onSubmit={submeterAlteracao}
                                className="flex flex-col gap-4"
                            >
                                <div className="space-y-2">
                                    <label className="text-sm font-medium">
                                        Campo a alterar
                                    </label>

                                    <Select
                                        value={campoSelecionado}
                                        onValueChange={(campo) => {
                                            setCampoSelecionado(campo);
                                            formularioAlteracao.setData(
                                                'alteracoes',
                                                {},
                                            );
                                        }}
                                    >
                                        <SelectTrigger>
                                            <SelectValue placeholder="Seleccionar campo" />
                                        </SelectTrigger>

                                        <SelectContent>
                                            {camposDisponiveis.map((campo) => (
                                                <SelectItem
                                                    key={campo.key}
                                                    value={campo.key}
                                                >
                                                    {campo.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>

                                {campoActual && (
                                    <div className="space-y-2">
                                        <label
                                            htmlFor="novo_valor"
                                            className="text-sm font-medium"
                                        >
                                            Novo valor
                                        </label>

                                        <Input
                                            id="novo_valor"
                                            type="number"
                                            min="0"
                                            max={campoActual.key === 'faltas' ? undefined : '20'}
                                            step={campoActual.step}
                                            value={
                                                formularioAlteracao.data.alteracoes[
                                                campoActual.key
                                                ] ?? ''
                                            }
                                            onChange={(event) => {
                                                formularioAlteracao.setData(
                                                    'alteracoes',
                                                    {
                                                        [campoActual.key]:
                                                            event.target.value,
                                                    },
                                                );
                                            }}
                                            aria-invalid={Boolean(
                                                formularioAlteracao.errors[
                                                `alteracoes.${campoActual.key}`
                                                ],
                                            )}
                                        />

                                        {formularioAlteracao.errors[
                                            `alteracoes.${campoActual.key}`
                                        ] && (
                                                <p className="text-sm text-destructive">
                                                    {formularioAlteracao.errors[
                                                        `alteracoes.${campoActual.key}`
                                                    ]}
                                                </p>
                                            )}
                                    </div>
                                )}

                                <div className="space-y-2">
                                    <label
                                        htmlFor="motivo_alteracao"
                                        className="text-sm font-medium"
                                    >
                                        Fundamentação da decisão
                                    </label>

                                    <Textarea
                                        id="motivo_alteracao"
                                        value={formularioAlteracao.data.motivo}
                                        onChange={(event) =>
                                            formularioAlteracao.setData(
                                                'motivo',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Indique o motivo e a fundamentação da alteração..."
                                        rows={4}
                                        maxLength={5000}
                                        aria-invalid={Boolean(
                                            formularioAlteracao.errors.motivo,
                                        )}
                                    />

                                    <p className="text-xs text-muted-foreground">
                                        Mínimo de 5 e máximo de 5000 caracteres.
                                    </p>

                                    {formularioAlteracao.errors.motivo && (
                                        <p className="text-sm text-destructive">
                                            {formularioAlteracao.errors.motivo}
                                        </p>
                                    )}
                                </div>

                                {Object.keys(formularioAlteracao.errors).length > 0 && (
                                    <div
                                        role="alert"
                                        className="border border-destructive p-3 text-sm text-destructive"
                                    >
                                        Verifique os campos assinalados antes de
                                        continuar.
                                    </div>
                                )}

                                <div className="flex flex-wrap gap-2">
                                    <Button
                                        type="submit"
                                        disabled={
                                            formularioAlteracao.processing ||
                                            !campoActual ||
                                            !formularioAlteracao.data.motivo.trim()
                                        }
                                    >
                                        <Save className="mr-2 size-4" />
                                        {formularioAlteracao.processing
                                            ? 'A registar...'
                                            : 'Registar decisão'}
                                    </Button>

                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={cancelarAlteracao}
                                        disabled={formularioAlteracao.processing}
                                    >
                                        Cancelar
                                    </Button>
                                </div>
                            </form>
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>Histórico de decisões</CardTitle>
                        <CardDescription>
                            Registos imutáveis de alterações e reversões.
                            Uma reversão cria uma nova decisão e preserva
                            integralmente o histórico anterior.
                        </CardDescription>
                    </CardHeader>

                    <CardContent>
                        {decisoesFiltradas.length === 0 ? (
                            <EmptyState
                                icon={History}
                                title="Sem decisões registadas"
                                description="Ainda não existem decisões para os filtros seleccionados."
                            />
                        ) : (
                            <div className="overflow-x-auto">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Data</TableHead>
                                            <TableHead>Aluno</TableHead>
                                            <TableHead>Disciplina</TableHead>
                                            <TableHead>Período</TableHead>
                                            <TableHead>Campo</TableHead>
                                            <TableHead>Anterior</TableHead>
                                            <TableHead>Valor aprovado</TableHead>
                                            <TableHead>Tipo</TableHead>
                                            <TableHead>Responsável</TableHead>
                                            <TableHead>Fundamentação</TableHead>
                                            <TableHead>Estado</TableHead>
                                        </TableRow>
                                    </TableHeader>

                                    <TableBody>
                                        {decisoesFiltradas.map((decisao) => (
                                            <TableRow key={decisao.id}>
                                                <TableCell className="whitespace-nowrap">
                                                    {formatarData(decisao.created_at)}
                                                </TableCell>

                                                <TableCell>
                                                    {decisao.aluno}
                                                </TableCell>

                                                <TableCell>
                                                    {decisao.disciplina ?? '—'}
                                                </TableCell>

                                                <TableCell>
                                                    {nomePeriodo(decisao.periodo)}
                                                </TableCell>

                                                <TableCell>
                                                    {NOMES_CAMPOS[decisao.campo] ??
                                                        decisao.campo}
                                                </TableCell>

                                                <TableCell>
                                                    {formatarValor(
                                                        obterValor(decisao, 'valor_anterior'),
                                                        decisao.campo,
                                                    )}
                                                </TableCell>

                                                <TableCell className="font-medium">
                                                    {formatarValor(
                                                        obterValor(decisao, 'valor_aprovado'),
                                                        decisao.campo,
                                                    )}
                                                </TableCell>

                                                <TableCell>
                                                    <Badge
                                                        variant={
                                                            decisao.tipo === 'reversao'
                                                                ? 'secondary'
                                                                : 'default'
                                                        }
                                                    >
                                                        {decisao.tipo === 'reversao'
                                                            ? 'Reversão'
                                                            : 'Alteração'}
                                                    </Badge>
                                                </TableCell>

                                                <TableCell>
                                                    {decisao.responsavel ?? '—'}
                                                </TableCell>

                                                <TableCell className="max-w-xs whitespace-normal">
                                                    {decisao.motivo}
                                                </TableCell>

                                                <TableCell>
                                                    {decisao.tipo === 'reversao' ? (
                                                        <Badge variant="secondary">
                                                            Reversão registada
                                                        </Badge>
                                                    ) : decisao.foi_revertida ? (
                                                        <Badge variant="outline">
                                                            Revertida
                                                        </Badge>
                                                    ) : decisao.pode_reverter ? (
                                                        <div className="flex flex-col gap-2">
                                                            <Badge variant="success">
                                                                Activa
                                                            </Badge>

                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                variant="outline"
                                                                onClick={() => abrirReversao(decisao)}
                                                            >
                                                                <RotateCcw className="mr-2 size-4" />
                                                                Reverter
                                                            </Button>
                                                        </div>
                                                    ) : (
                                                        <Badge variant="outline">
                                                            Substituída
                                                        </Badge>
                                                    )}
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>
                        )}
                    </CardContent>
                </Card>

                {decisaoSelecionada && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Reverter decisão</CardTitle>
                            <CardDescription>
                                {decisaoSelecionada.aluno}
                                {' · '}
                                {NOMES_CAMPOS[decisaoSelecionada.campo] ??
                                    decisaoSelecionada.campo}
                            </CardDescription>
                        </CardHeader>

                        <CardContent>
                            <form
                                onSubmit={submeterReversao}
                                className="flex flex-col gap-4"
                            >
                                <div className="border p-3 text-sm">
                                    <p>
                                        Valor anterior:{' '}
                                        <strong>
                                            {formatarValor(
                                                obterValor(
                                                    decisaoSelecionada,
                                                    'valor_anterior',
                                                ),
                                                decisaoSelecionada.campo,
                                            )}
                                        </strong>
                                    </p>

                                    <p>
                                        Valor aprovado:{' '}
                                        <strong>
                                            {formatarValor(
                                                obterValor(
                                                    decisaoSelecionada,
                                                    'valor_aprovado',
                                                ),
                                                decisaoSelecionada.campo,
                                            )}
                                        </strong>
                                    </p>
                                </div>

                                <div className="space-y-2">
                                    <label
                                        htmlFor="motivo_reversao"
                                        className="text-sm font-medium"
                                    >
                                        Fundamentação da reversão
                                    </label>

                                    <Textarea
                                        id="motivo_reversao"
                                        value={formularioReversao.data.motivo}
                                        onChange={(event) =>
                                            formularioReversao.setData(
                                                'motivo',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Explique por que esta decisão deve ser revertida..."
                                        rows={4}
                                        maxLength={5000}
                                        aria-invalid={Boolean(
                                            formularioReversao.errors.motivo,
                                        )}
                                    />

                                    {formularioReversao.errors.motivo && (
                                        <p className="text-sm text-destructive">
                                            {formularioReversao.errors.motivo}
                                        </p>
                                    )}
                                </div>

                                {Object.keys(formularioReversao.errors).length > 0 && (
                                    <div
                                        role="alert"
                                        className="border border-destructive p-3 text-sm text-destructive"
                                    >
                                        Não foi possível registar a reversão.
                                        Verifique a fundamentação e as regras
                                        de reversão da decisão.
                                    </div>
                                )}

                                <div className="flex flex-wrap gap-2">
                                    <Button
                                        type="submit"
                                        variant="destructive"
                                        disabled={
                                            formularioReversao.processing ||
                                            !formularioReversao.data.motivo.trim()
                                        }
                                    >
                                        <RotateCcw className="mr-2 size-4" />
                                        {formularioReversao.processing
                                            ? 'A reverter...'
                                            : 'Confirmar reversão'}
                                    </Button>

                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={cancelarReversao}
                                        disabled={formularioReversao.processing}
                                    >
                                        Cancelar
                                    </Button>
                                </div>
                            </form>
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}