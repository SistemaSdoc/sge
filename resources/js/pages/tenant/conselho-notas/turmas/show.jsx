
import { useMemo, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, FileText } from 'lucide-react';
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

import { EmptyState } from '@/components/empty-state';
import { gestao as conselhoNotasGestao } from '@/actions/App/Http/Controllers/Tenant/ConselhoNotaController';
import { index as conselhoNotasIndex } from '@/routes/tenant/dashboard/conselho-notas';

const CAMPOS_POR_PERIODO = {
    1: [
        { key: 'mac', label: 'MAC' },
        { key: 'nota_prova_professor', label: 'P.P' },
        { key: 'nota_prova_trimestral', label: 'P.T' },
        { key: 'media_trimestral', label: 'Média Trim.' },
        { key: 'faltas', label: 'Faltas' },
        { key: 'situacao_trimestral', label: 'Situação Trim.' },
    ],
    2: [
        { key: 'mac', label: 'MAC' },
        { key: 'nota_prova_professor', label: 'P.P' },
        { key: 'nota_prova_trimestral', label: 'P.T' },
        { key: 'media_trimestral', label: 'Média Trim.' },
        { key: 'faltas', label: 'Faltas' },
        { key: 'situacao_trimestral', label: 'Situação Trim.' },
    ],
    3: [
        { key: 'mac', label: 'MAC' },
        { key: 'nota_prova_professor', label: 'P.P' },
        { key: 'nota_prova_trimestral', label: 'P.T' },
        { key: 'media_trimestral', label: 'Média Trim.' },
        { key: 'faltas', label: 'Faltas' },
        { key: 'situacao_trimestral', label: 'Situação Trim.' },
        { key: 'media_final', label: 'Média Final' },
        { key: 'situacao_anual', label: 'Situação Anual' },
    ],
    4: [
        { key: 'media_trimestral', label: 'Nota de Recurso' },
    ],
};

function formatarValor(valor, campo) {
    if (valor === null || valor === undefined || valor === '') {
        return '—';
    }

    if (
        campo === 'situacao_trimestral' ||
        campo === 'situacao_anual'
    ) {
        return valor;
    }

    if (
        typeof valor === 'number' ||
        (typeof valor === 'string' &&
            valor.trim() !== '' &&
            !Number.isNaN(Number(valor)))
    ) {
        return new Intl.NumberFormat('pt-PT', {
            maximumFractionDigits: campo === 'faltas' ? 0 : 1,
        }).format(Number(valor));
    }

    return valor;
}

function valoresDiferentes(original, oficial) {
    if (
        original === null ||
        original === undefined ||
        original === ''
    ) {
        return (
            oficial !== null &&
            oficial !== undefined &&
            oficial !== ''
        );
    }

    if (
        oficial === null ||
        oficial === undefined ||
        oficial === ''
    ) {
        return true;
    }

    const originalNumero = Number(original);
    const oficialNumero = Number(oficial);

    if (
        String(original).trim() !== '' &&
        String(oficial).trim() !== '' &&
        Number.isFinite(originalNumero) &&
        Number.isFinite(oficialNumero)
    ) {
        return originalNumero !== oficialNumero;
    }

    return String(original) !== String(oficial);
}

function encontrarNota(aluno, disciplinaId, periodo) {
    return aluno.notas?.find(
        (nota) =>
            String(nota.turma_disciplina_professor_id) ===
            String(disciplinaId) &&
            String(nota.periodo) === String(periodo),
    );
}

function nomePeriodo(periodo) {
    const nomes = {
        1: '1.º Trimestre',
        2: '2.º Trimestre',
        3: '3.º Trimestre',
        4: 'Recurso',
    };

    return nomes[String(periodo)] ?? `Período ${periodo}`;
}

export default function Show({
    turma,
    disciplinas = [],
    alunos = [],
}) {
    const primeiraDisciplina = disciplinas[0];

    const [disciplinaSelecionada, setDisciplinaSelecionada] =
        useState(
            primeiraDisciplina
                ? String(primeiraDisciplina.id)
                : '',
        );

    const disciplinaActual = useMemo(
        () =>
            disciplinas.find(
                (disciplina) =>
                    String(disciplina.id) === disciplinaSelecionada,
            ) ?? null,
        [disciplinas, disciplinaSelecionada],
    );

    const periodos = disciplinaActual?.periodos ?? [];

    const [periodoSelecionado, setPeriodoSelecionado] = useState(
        String(periodos[0] ?? ''),
    );

    const periodoActualValido = periodos.some(
        (periodo) => String(periodo) === periodoSelecionado,
    );

    const periodoActual = periodoActualValido
        ? periodoSelecionado
        : String(periodos[0] ?? '');

    const camposNota =
        CAMPOS_POR_PERIODO[Number(periodoActual)] ?? [];

    function alterarDisciplina(valor) {
        const novaDisciplina = disciplinas.find(
            (disciplina) => String(disciplina.id) === valor,
        );

        setDisciplinaSelecionada(valor);
        setPeriodoSelecionado(
            String(novaDisciplina?.periodos?.[0] ?? ''),
        );
    }

    const nomeInstituicao =
        turma.instituicao?.nome ??
        'Instituição';

    return (
        <>
            <Head title={`Conselho de Notas - ${turma.nome}`} />

            <div className="space-y-6 p-4 md:p-6">
                <div>
                    <Link
                        href={conselhoNotasIndex().url}
                        className="mb-3 inline-flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Voltar às turmas
                    </Link>

                    <Card className="gap-0! overflow-visible pb-0">
                        <CardHeader className="border-b border-foreground/10">
                            <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div className="min-w-0 space-y-1">
                                    <Breadcrumb>
                                        <BreadcrumbList className="flex-wrap">
                                            <BreadcrumbItem>
                                                <BreadcrumbPage className="text-sm font-semibold text-secondary">
                                                    Conselho de Notas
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

                                    <CardTitle className="pt-2 text-xl">
                                        {turma.nome ?? 'Turma'}
                                    </CardTitle>

                                    <CardDescription>
                                        Consulta das notas originais e dos
                                        resultados oficiais após as decisões
                                        do Conselho.
                                    </CardDescription>
                                </div>

                                <Button
                                    variant="outline"
                                    className="shrink-0"
                                    asChild
                                >
                                    <Link href={conselhoNotasGestao({
                                        turma: turma.id,
                                    }).url}>
                                        <FileText className="mr-2 size-4" />
                                        Gestão de decisões
                                    </Link>
                                </Button>
                            </div>
                        </CardHeader>

                        <CardContent className="grid gap-4 p-4 sm:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <p className="text-sm text-muted-foreground">
                                    Classe
                                </p>
                                <p className="font-medium">
                                    {turma.classe ?? '—'}
                                </p>
                            </div>

                            <div>
                                <p className="text-sm text-muted-foreground">
                                    Turno
                                </p>
                                <p className="font-medium">
                                    {turma.turno ?? '—'}
                                </p>
                            </div>

                            <div>
                                <p className="text-sm text-muted-foreground">
                                    Curso
                                </p>
                                <p className="font-medium">
                                    {turma.curso ?? '—'}
                                </p>
                            </div>

                            <div>
                                <p className="text-sm text-muted-foreground">
                                    Alunos
                                </p>
                                <p className="font-medium">
                                    {alunos.length}
                                </p>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                {disciplinas.length === 0 ? (
                    <EmptyState
                        icon={FileText}
                        title="Sem disciplinas disponíveis"
                        description="Não existem disciplinas com pautas publicadas e abrangidas pelo seu âmbito de consulta."
                    />
                ) : (
                    <>
                        <Card>
                            <CardHeader>
                                <CardTitle>
                                    Consulta das notas
                                </CardTitle>

                                <CardDescription>
                                    Seleccione a disciplina e o período
                                    que pretende consultar.
                                </CardDescription>
                            </CardHeader>

                            <CardContent className="flex flex-col gap-4 sm:flex-row">
                                <div className="w-full space-y-2 sm:max-w-sm">
                                    <label className="text-sm font-medium">
                                        Disciplina
                                    </label>

                                    <Select
                                        value={disciplinaSelecionada}
                                        onValueChange={alterarDisciplina}
                                    >
                                        <SelectTrigger>
                                            <SelectValue placeholder="Seleccionar disciplina" />
                                        </SelectTrigger>

                                        <SelectContent>
                                            {disciplinas.map((disciplina) => (
                                                <SelectItem
                                                    key={disciplina.id}
                                                    value={String(disciplina.id)}
                                                >
                                                    {disciplina.nome}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>

                                <div className="w-full space-y-2 sm:max-w-xs">
                                    <label className="text-sm font-medium">
                                        Período
                                    </label>

                                    <Select
                                        value={periodoActual}
                                        onValueChange={setPeriodoSelecionado}
                                        disabled={periodos.length === 0}
                                    >
                                        <SelectTrigger>
                                            <SelectValue placeholder="Seleccionar período" />
                                        </SelectTrigger>

                                        <SelectContent>
                                            {periodos.map((periodo) => (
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
                            </CardContent>
                        </Card>

                        {periodos.length === 0 ? (
                            <EmptyState
                                icon={FileText}
                                title="Sem períodos publicados"
                                description="Esta disciplina ainda não possui períodos com pautas disponíveis para consulta."
                            />
                        ) : (
                            <Card>
                                <CardHeader>
                                    <CardTitle>
                                        {disciplinaActual?.nome ?? 'Disciplina'}
                                    </CardTitle>

                                    <CardDescription>
                                        {nomePeriodo(periodoActual)} ·{' '}
                                        {alunos.length} aluno(s)
                                    </CardDescription>
                                </CardHeader>

                                <CardContent>
                                    {alunos.length === 0 ? (
                                        <EmptyState
                                            icon={FileText}
                                            title="Sem alunos"
                                            description="Não existem alunos activos nesta turma."
                                        />
                                    ) : (
                                        <div className="overflow-x-auto">
                                            <div className="min-w-max">
                                                <Table>
                                                    <TableHeader>
                                                        <TableRow>
                                                            <TableHead
                                                                rowSpan={2}
                                                                className="min-w-52 align-middle"
                                                            >
                                                                Aluno
                                                            </TableHead>

                                                            <TableHead
                                                                colSpan={camposNota.length}
                                                                className="text-center"
                                                            >
                                                                Nota original — Professor
                                                            </TableHead>

                                                            <TableHead
                                                                colSpan={camposNota.length}
                                                                className="text-center"
                                                            >
                                                                Nota oficial — Conselho
                                                            </TableHead>
                                                        </TableRow>

                                                        <TableRow>
                                                            {[
                                                                ...camposNota,
                                                                ...camposNota,
                                                            ].map((campo, index) => (
                                                                <TableHead
                                                                    key={`${campo.key}-${index}`}
                                                                    className="whitespace-nowrap text-center"
                                                                >
                                                                    {campo.label}
                                                                </TableHead>
                                                            ))}
                                                        </TableRow>
                                                    </TableHeader>

                                                    <TableBody>
                                                        {alunos.map((aluno) => {
                                                            const nota = encontrarNota(
                                                                aluno,
                                                                disciplinaActual.id,
                                                                periodoActual,
                                                            );

                                                            return (
                                                                <TableRow key={aluno.id}>
                                                                    <TableCell className="font-medium">
                                                                        {aluno.nome ?? '—'}
                                                                    </TableCell>

                                                                    {camposNota.map((campo) => (
                                                                        <TableCell
                                                                            key={`original-${campo.key}`}
                                                                            className="whitespace-nowrap text-center"
                                                                        >
                                                                            {formatarValor(
                                                                                nota?.original?.[campo.key],
                                                                                campo.key,
                                                                            )}
                                                                        </TableCell>
                                                                    ))}

                                                                    {camposNota.map((campo) => {
                                                                        const original =
                                                                            nota?.original?.[campo.key];

                                                                        const oficial =
                                                                            nota?.oficial?.[campo.key];

                                                                        const foiAlterado =
                                                                            valoresDiferentes(
                                                                                original,
                                                                                oficial,
                                                                            );

                                                                        return (
                                                                            <TableCell
                                                                                key={`oficial-${campo.key}`}
                                                                                className={`whitespace-nowrap text-center ${foiAlterado
                                                                                    ? 'font-semibold text-primary'
                                                                                    : ''
                                                                                    }`}
                                                                            >
                                                                                {formatarValor(
                                                                                    oficial,
                                                                                    campo.key,
                                                                                )}
                                                                            </TableCell>
                                                                        );
                                                                    })}
                                                                </TableRow>
                                                            );
                                                        })}
                                                    </TableBody>
                                                </Table>
                                            </div>
                                        </div>
                                    )}

                                    <p className="mt-4 text-xs text-muted-foreground">
                                        A nota original corresponde ao registo
                                        do professor. A nota oficial reflecte
                                        o resultado reconstruído com base nas
                                        decisões do Conselho. Os valores
                                        oficiais destacados representam
                                        diferenças relativamente ao registo
                                        original. Esta página é apenas de
                                        consulta.
                                    </p>
                                </CardContent>
                            </Card>
                        )}
                    </>
                )}
            </div>
        </>
    );
}
