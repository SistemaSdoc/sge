import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import {
  Breadcrumb,
  BreadcrumbItem,
  BreadcrumbLink,
  BreadcrumbList,
  BreadcrumbPage,
  BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import {
  Card,
  CardAction,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import { Field, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { EmptyState } from '@/components/empty-state';
import { Spinner } from '@/components/spinner';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Show({ prazo, submissoes = [], justificativas = [] }) {
  const [loadingFechar, setLoadingFechar] = useState(false);
  const [loadingProrrogar, setLoadingProrrogar] = useState(false);

  const [prorrogarDialog, setProrrogarDialog] = useState(false);
  const [novaData, setNovaData] = useState('');

  const algumLoading = loadingFechar || loadingProrrogar;

  const handleFecharPrazo = () => {
    if (
      !confirm(
        `Encerrar o prazo "${prazo.titulo}"?\n\nOs professores deixam de poder submeter provas.`,
      )
    ) {
      return;
    }

    setLoadingFechar(true);
    router.post(
      `/dashboard/diretor/prazos/${prazo.id}/fechar`,
      {},
      {
        onSuccess: () => {
          toast.success('Prazo encerrado');
        },
        onError: () => toast.error('Erro ao encerrar prazo'),
        onFinish: () => setLoadingFechar(false),
      },
    );
  };

  const handleProrrogar = () => {
    if (!novaData) {
      toast.error('Informe a nova data limite.');
      return;
    }

    setLoadingProrrogar(true);
    router.post(
      `/dashboard/diretor/prazos/${prazo.id}/prorrogar`,
      { nova_data_limite: novaData },
      {
        onSuccess: () => {
          toast.success('Prazo prorrogado');
          setProrrogarDialog(false);
          setNovaData('');
        },
        onError: () => toast.error('Erro ao prorrogar prazo'),
        onFinish: () => setLoadingProrrogar(false),
      },
    );
  };

  const submissoesAvaliadas = submissoes.filter((submissao) =>
    ['aprovado', 'rejeitado'].includes(submissao.estado),
  );
  const totalSubmissoesAvaliadas = submissoesAvaliadas.length;
  const aprovadas = submissoesAvaliadas.filter(
    (s) => s.estado === 'aprovado',
  ).length;
  const rejeitadas = submissoesAvaliadas.filter(
    (s) => s.estado === 'rejeitado',
  ).length;

  setMobileHeader({
    title: `Prazo: ${prazo.titulo}`,
    backUrl: mobileHeaderParent().url,
  });
  return (
    <>
      <Head title={`Prazo: ${prazo.titulo}`} />

      <div className="mx-auto w-full max-w-5xl space-y-4 p-4 sm:p-6">
        {/* ── Header do prazo ─────────────────────────── */}
        <Card className="gap-0 pb-0">
          <CardHeader className="flex flex-col gap-3 border-b border-foreground/10 md:flex-row md:items-start">
            <div className="min-w-0 md:flex-1">
              <Breadcrumb>
                <BreadcrumbList className="flex-wrap">
                  <BreadcrumbItem className="min-w-0">
                    <BreadcrumbLink asChild>
                      <Link
                        href="/dashboard/diretor/prazos"
                        className="line-clamp-2 text-sm font-semibold text-primary"
                      >
                        Submissões
                      </Link>
                    </BreadcrumbLink>
                  </BreadcrumbItem>
                  <BreadcrumbSeparator />
                  <BreadcrumbItem className="min-w-0">
                    <BreadcrumbPage className="line-clamp-2 text-sm font-semibold text-secondary">
                      {prazo.titulo}
                    </BreadcrumbPage>
                  </BreadcrumbItem>
                </BreadcrumbList>
              </Breadcrumb>

              <div className="mt-2 flex flex-wrap items-center gap-2">
                <Badge variant="outline">{prazo.status_label}</Badge>
              </div>

              <CardDescription className="mt-2">
                {prazo.abrangencia ||
                  [prazo.disciplina?.nome, prazo.classe?.nome]
                    .filter(Boolean)
                    .join(' • ')}
                {prazo.periodo && ` • ${prazo.periodo}`}
              </CardDescription>
            </div>

            <CardAction className="flex flex-wrap items-center gap-2">
              <Button variant="outline" size="sm" asChild>
                <Link href="/dashboard/diretor/prazos">Voltar</Link>
              </Button>
            </CardAction>
          </CardHeader>

          {/* Meta do prazo */}
          <CardContent className="grid grid-cols-1 gap-4 p-4 sm:grid-cols-2 md:grid-cols-4">
            <div className="min-w-0">
              <p className="text-[11px] font-medium tracking-wide text-muted-foreground uppercase">
                Tipo
              </p>
              <p className="truncate text-sm font-medium">{prazo.tipo_prova}</p>
            </div>
            <div className="min-w-0">
              <p className="text-[11px] font-medium tracking-wide text-muted-foreground uppercase">
                Início
              </p>
              <p className="truncate text-sm font-medium whitespace-nowrap">
                {prazo.data_inicio}
              </p>
            </div>
            <div className="min-w-0">
              <p className="text-[11px] font-medium tracking-wide text-muted-foreground uppercase">
                Limite
              </p>
              <p className="truncate text-sm font-medium whitespace-nowrap">
                {prazo.data_limite}
              </p>
            </div>
            <div className="min-w-0">
              <p className="text-[11px] font-medium tracking-wide text-muted-foreground uppercase">
                Ano letivo
              </p>
              <p className="truncate text-sm font-medium">{prazo.ano_letivo}</p>
            </div>
            <div className="col-span-1 sm:col-span-2 md:col-span-4">
              <p className="text-[11px] font-medium tracking-wide text-muted-foreground uppercase">
                Observações / Diretrizes
              </p>
              <p className="text-sm font-medium whitespace-pre-wrap">
                {prazo.observacoes || 'Nenhuma'}
              </p>
            </div>
          </CardContent>

          {/* Ações do prazo */}
          <div className="flex flex-wrap items-center gap-2 border-t px-4 py-3">
            {prazo.status === 'aberto' && (
              <Button
                variant="outline"
                onClick={handleFecharPrazo}
                disabled={algumLoading}
                className="hover:cursor-pointer"
              >
                {loadingFechar ? (
                  <>
                    <Spinner />
                    Encerrando...
                  </>
                ) : (
                  'Encerrar prazo'
                )}
              </Button>
            )}

            <Button
              variant="default"
              onClick={() => setProrrogarDialog(true)}
              disabled={algumLoading}
              className="hover:cursor-pointer"
            >
              {loadingProrrogar ? (
                <>
                  <Spinner />
                  Prorrogando...
                </>
              ) : (
                'Prorrogar'
              )}
            </Button>

            <Button variant="outline" asChild className="hover:cursor-pointer">
              <Link href={`/dashboard/diretor/prazos/${prazo.id}/edit`}>
                Editar
              </Link>
            </Button>
          </div>
        </Card>

        {/* ── Secundária 1: Resumo de submissões ──────── */}
        <Card className="gap-0">
          <CardHeader className="flex flex-col gap-3 border-b md:flex-row md:items-center md:justify-between">
            <div className="min-w-0 md:flex-1">
              <CardTitle className="text-base">Submissões avaliadas</CardTitle>
              <CardDescription>
                {totalSubmissoesAvaliadas}{' '}
                {totalSubmissoesAvaliadas === 1
                  ? 'submissão avaliada'
                  : 'submissões avaliadas'}
              </CardDescription>
            </div>
            <CardAction>
              <Button variant="outline" size="sm" asChild>
                <Link href="/dashboard/diretor/prazos">Ver e avaliar →</Link>
              </Button>
            </CardAction>
          </CardHeader>

          <CardContent className="p-4">
            {totalSubmissoesAvaliadas === 0 ? (
              <EmptyState
                variant="table"
                title="Sem submissões avaliadas"
                description="As provas e chaves estarão disponíveis aqui depois da avaliação."
              />
            ) : (
              <>
                <div className="grid grid-cols-2 gap-3">
                  <div>
                    <p className="text-[11px] font-medium tracking-wide text-muted-foreground uppercase">
                      Aprovadas
                    </p>
                    <p className="text-xl font-bold">{aprovadas}</p>
                  </div>
                  <div>
                    <p className="text-[11px] font-medium tracking-wide text-muted-foreground uppercase">
                      Rejeitadas
                    </p>
                    <p className="text-xl font-bold">{rejeitadas}</p>
                  </div>
                </div>

                <div className="mt-4 divide-y border-t">
                  {submissoesAvaliadas.map((submissao) => (
                    <div
                      key={submissao.id}
                      className="flex flex-col gap-3 py-4 sm:flex-row sm:items-start sm:justify-between"
                    >
                      <div className="min-w-0 space-y-1">
                        <div className="flex flex-wrap items-center gap-2">
                          <p className="font-medium">
                            {submissao.professor?.nome || 'Professor'}
                          </p>
                          {submissao.turma?.nome && (
                            <Badge variant="outline" className="text-[10px]">
                              {submissao.turma.nome}
                            </Badge>
                          )}
                          {submissao.classe?.nome && (
                            <Badge variant="outline" className="text-[10px]">
                              {submissao.classe.nome}
                            </Badge>
                          )}
                          {submissao.disciplinas?.map((disciplina) => (
                            <Badge
                              key={`${submissao.id}-${disciplina}`}
                              variant="outline"
                              className="text-[10px]"
                            >
                              {disciplina}
                            </Badge>
                          ))}
                          <Badge variant="outline" className="text-[10px]">
                            {submissao.estado_label}
                          </Badge>
                        </div>
                        <p className="text-xs text-muted-foreground">
                          Versão {submissao.versao} · submetida em{' '}
                          {submissao.data_submissao}
                        </p>
                        {submissao.comentario && (
                          <p className="text-sm whitespace-pre-wrap text-muted-foreground">
                            {submissao.comentario}
                          </p>
                        )}
                      </div>

                      <div className="flex shrink-0 flex-wrap gap-2">
                        {submissao.url_prova && (
                          <Button
                            size="sm"
                            className="bg-primary font-semibold text-primary-foreground hover:bg-primary/90"
                            asChild
                          >
                            <a
                              href={submissao.url_prova}
                              target="_blank"
                              rel="noreferrer"
                            >
                              Visualizar prova
                            </a>
                          </Button>
                        )}
                        {submissao.url_chave && (
                          <Button
                            size="sm"
                            className="bg-primary font-semibold text-primary-foreground hover:bg-primary/90"
                            asChild
                          >
                            <a
                              href={submissao.url_chave}
                              target="_blank"
                              rel="noreferrer"
                            >
                              Visualizar chave
                            </a>
                          </Button>
                        )}
                      </div>
                    </div>
                  ))}
                </div>
              </>
            )}
          </CardContent>
        </Card>

        {/* ── Secundária 2: Justificativas ───────────── */}
        <Card className="gap-0">
          <CardHeader className="flex flex-col gap-3 border-b">
            <div className="min-w-0 md:flex-1">
              <CardTitle className="text-base">Justificativas</CardTitle>
              <CardDescription>
                {justificativas.length === 0
                  ? 'Nenhuma justificativa recebida'
                  : `${justificativas.length} ${justificativas.length === 1 ? 'justificativa' : 'justificativas'}`}
              </CardDescription>
            </div>
          </CardHeader>

          <CardContent className="p-0!">
            {justificativas.length === 0 ? (
              <EmptyState
                variant="table"
                title="Sem justificativas"
                description="Nenhum professor justificou a não submissão."
              />
            ) : (
              <div className="divide-y">
                {justificativas.map((j) => (
                  <div key={j.id} className="space-y-1 px-4 py-3">
                    <div className="flex flex-wrap items-center gap-2">
                      <p className="text-sm font-medium">{j.professor}</p>
                      {j.turma_nome && j.turma_nome !== '—' && (
                        <Badge variant="outline" className="text-[10px]">
                          {j.turma_nome}
                        </Badge>
                      )}
                      <Badge variant="outline" className="text-[10px]">
                        {j.status_label}
                      </Badge>
                    </div>
                    <p className="line-clamp-2 text-xs text-muted-foreground">
                      {j.motivo}
                    </p>
                    <p className="text-[10px] text-muted-foreground">
                      {j.data}
                      {j.avaliador && ` · avaliada por ${j.avaliador}`}
                    </p>
                  </div>
                ))}
              </div>
            )}
          </CardContent>
        </Card>
      </div>

      {/* ── Dialog: Prorrogar ────────────────────────── */}
      <Dialog open={prorrogarDialog} onOpenChange={setProrrogarDialog}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Prorrogar Prazo</DialogTitle>
            <DialogDescription>
              Informe a nova data limite. Os professores serão notificados.
            </DialogDescription>
          </DialogHeader>
          <Field>
            <FieldLabel htmlFor="novaData">Nova data limite</FieldLabel>
            <Input
              id="novaData"
              type="datetime-local"
              value={novaData}
              onChange={(e) => setNovaData(e.target.value)}
              required
            />
          </Field>
          <DialogFooter>
            <Button
              variant="outline"
              onClick={() => setProrrogarDialog(false)}
              disabled={loadingProrrogar}
              className="hover:cursor-pointer"
            >
              Cancelar
            </Button>
            <Button
              variant="default"
              onClick={handleProrrogar}
              disabled={loadingProrrogar}
              className="hover:cursor-pointer"
            >
              {loadingProrrogar ? (
                <>
                  <Spinner />
                  Prorrogando...
                </>
              ) : (
                'Prorrogar'
              )}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </>
  );
}
