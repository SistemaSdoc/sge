import { router } from '@inertiajs/react';
import { useState } from 'react';
import { LayersIcon, Check, X } from 'lucide-react';
import { toast } from 'sonner';
import { EmptyState } from '@/components/empty-state';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Textarea } from '@/components/ui/textarea';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import { Field, FieldLabel } from '@/components/ui/field';
import {
  Card,
  CardAction,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table';
import TablePagination from '@/components/table-pagination';
import { Spinner } from '@/components/spinner';

export default function SubmissoesTable({
  submissoes = [],
  totais = {},
  pagination = {},
  onPageChange,
  onCreate,
  onViewPrazos,
}) {
  const [processing, setProcessing] = useState({});
  const [rejectDialog, setRejectDialog] = useState(null);
  const [motivoRejeicao, setMotivoRejeicao] = useState('');

  const isEmpty = submissoes.length === 0;

  // ── Avaliar submissão (aprovar/rejeitar) ────────────────
  const avaliar = (submissaoId, acao, parecer = null) => {
    setProcessing((prev) => ({ ...prev, [submissaoId]: true }));

    const payload = { acao };
    if (parecer) payload.parecer = parecer;

    router.patch(
      `/dashboard/diretor/submissoes/${submissaoId}/avaliar`,
      payload,
      {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
          toast.success(
            acao === 'aprovar' ? 'Submissão aprovada' : 'Submissão rejeitada',
            { description: 'O professor foi notificado.' },
          );
          if (acao === 'rejeitar') {
            setRejectDialog(null);
          }
        },
        onError: () => {
          toast.error('Erro ao avaliar submissão');
        },
        onFinish: () => {
          setProcessing((prev) => ({ ...prev, [submissaoId]: false }));
        },
      },
    );
  };

  const abrirRejeitar = (sub) => {
    setMotivoRejeicao('');
    setRejectDialog(sub);
  };

  const confirmarRejeitar = () => {
    if (!motivoRejeicao.trim()) {
      toast.error('Informe o motivo da rejeição.');
      return;
    }
    const { id } = rejectDialog;
    avaliar(id, 'rejeitar', motivoRejeicao.trim());
  };

  return (
    <>
      <Card className="mx-auto w-full max-w-7xl gap-0">
        <CardHeader className="flex flex-col gap-3 border-b md:flex-row md:items-center md:justify-between">
          <div className="min-w-0 md:flex-1">
            <CardTitle>Submissões</CardTitle>
            <CardDescription>
              {totais.total ?? 0}{' '}
              {totais.total === 1
                ? 'submissão registrada'
                : 'submissões registradas'}
            </CardDescription>
          </div>
          <CardAction className="flex flex-wrap items-center gap-2">
            {(totais.pendentes ?? 0) > 0 && (
              <Badge variant="outline" className="text-[10px]">
                {totais.pendentes} pendente
                {totais.pendentes === 1 ? '' : 's'}
              </Badge>
            )}
            {(totais.aprovadas ?? 0) > 0 && (
              <Badge variant="secondary" className="text-[10px]">
                ✓ {totais.aprovadas} aprovada
                {totais.aprovadas === 1 ? '' : 's'}
              </Badge>
            )}
            {(totais.rejeitadas ?? 0) > 0 && (
              <Badge variant="outline" className="text-[10px]">
                {totais.rejeitadas} rejeitada
                {totais.rejeitadas === 1 ? '' : 's'}
              </Badge>
            )}
            {onViewPrazos && (
              <Button
                variant="outline"
                onClick={onViewPrazos}
                className="w-full md:w-auto"
              >
                Ver prazo
              </Button>
            )}
            <Button onClick={onCreate} className="w-full md:w-auto">
              Novo Prazo
            </Button>
          </CardAction>
        </CardHeader>

        <CardContent className="p-0!">
          {isEmpty ? (
            <EmptyState
              variant="table"
              icon={LayersIcon}
              title="Nenhuma submissão"
              description="Ainda não há provas submetidas para os prazos criados."
              action={{
                label: 'Criar prazo',
                onClick: onCreate,
                variant: 'outline',
              }}
            />
          ) : (
            <div className="w-full overflow-x-auto">
              <Table>
                <TableHeader>
                  <TableRow className="bg-muted/72">
                    <TableHead className="min-w-36 px-4">Disciplina</TableHead>
                    <TableHead className="min-w-24 px-4">Classe</TableHead>
                    <TableHead className="min-w-44 px-4">Professor</TableHead>
                    <TableHead className="min-w-28 px-4">Turma</TableHead>
                    <TableHead className="min-w-28 px-4 text-center">
                      Estado
                    </TableHead>
                    <TableHead className="min-w-48 px-4 text-right">
                      Ações
                    </TableHead>
                  </TableRow>
                </TableHeader>

                <TableBody>
                  {submissoes.map((sub) => {
                    const pendente = sub.estado === 'pendente';
                    const aprovada = sub.estado === 'aprovado';
                    const rejeitada = sub.estado === 'rejeitado';
                    const emProcessamento = processing[sub.id];
                    const podeAvaliar = pendente && sub.can?.avaliar;

                    return (
                      <TableRow
                        key={sub.id}
                        className={pendente ? 'bg-muted/10' : undefined}
                      >
                        <TableCell className="px-4 font-medium">
                          {sub.disciplinas?.length
                            ? sub.disciplinas.join(', ')
                            : sub.disciplina?.nome ||
                              'Disciplina não identificada'}
                        </TableCell>
                        <TableCell className="px-4">
                          {sub.classe?.nome || '—'}
                        </TableCell>
                        <TableCell className="px-4">
                          <span className="line-clamp-1">
                            {sub.professor_nome}
                          </span>
                        </TableCell>
                        <TableCell className="px-4">
                          {sub.turma_nome !== '—' ? (
                            <Badge variant="outline" className="text-[10px]">
                              {sub.turma_nome}
                            </Badge>
                          ) : (
                            <span className="text-xs text-muted-foreground">
                              —
                            </span>
                          )}
                        </TableCell>
                        <TableCell className="px-4 text-center">
                          <Badge
                            variant={aprovada ? 'secondary' : 'outline'}
                            className="text-[10px]"
                            title={sub.parecer || undefined}
                          >
                            {sub.estado_label}
                          </Badge>
                        </TableCell>

                        {/* ─── Ações ─── */}
                        <TableCell className="px-4 text-right">
                          <div className="flex justify-end gap-1">
                            {sub.urls?.ver_prazo && (
                              <Button
                                size="sm"
                                onClick={() => router.visit(sub.urls.ver_prazo)}
                                className="h-8 bg-primary px-3 font-semibold text-primary-foreground shadow-sm hover:bg-primary/90"
                              >
                                Visualizar
                              </Button>
                            )}

                            {podeAvaliar && (
                              <>
                                <Button
                                  size="sm"
                                  variant="outline"
                                  onClick={() => avaliar(sub.id, 'aprovar')}
                                  disabled={emProcessamento}
                                  className="h-7 px-2 text-xs hover:cursor-pointer"
                                  title="Aprovar"
                                >
                                  {emProcessamento ? (
                                    <Spinner />
                                  ) : (
                                    <>
                                      <Check className="mr-1 size-3" />
                                      Aprovar
                                    </>
                                  )}
                                </Button>
                                <Button
                                  size="sm"
                                  variant="outline"
                                  onClick={() => abrirRejeitar(sub)}
                                  disabled={emProcessamento}
                                  className="h-7 px-2 text-xs hover:cursor-pointer"
                                  title="Rejeitar"
                                >
                                  <X className="mr-1 size-3" />
                                  Rejeitar
                                </Button>
                              </>
                            )}

                            {!pendente && (
                              <Badge
                                variant="outline"
                                className="text-[10px] text-muted-foreground"
                              >
                                {aprovada ? 'Avaliada' : 'Rejeitada'}
                              </Badge>
                            )}
                          </div>
                        </TableCell>
                      </TableRow>
                    );
                  })}
                </TableBody>
              </Table>
            </div>
          )}
        </CardContent>

        {pagination && pagination.total > 0 && (
          <TablePagination
            pagination={pagination}
            onPageChange={onPageChange}
          />
        )}
      </Card>

      {/* ── Dialog: Rejeitar submissão ──────────────── */}
      <Dialog
        open={!!rejectDialog}
        onOpenChange={(open) => {
          if (!open && !processing[rejectDialog?.id]) {
            setRejectDialog(null);
          }
        }}
      >
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Rejeitar Submissão</DialogTitle>
            <DialogDescription>
              <strong>Professor:</strong> {rejectDialog?.professor_nome}
              {rejectDialog?.turma_nome && rejectDialog.turma_nome !== '—' && (
                <>
                  <br />
                  <strong>Turma:</strong> {rejectDialog.turma_nome}
                </>
              )}
              {rejectDialog?.disciplina?.nome && (
                <>
                  <br />
                  <strong>Disciplina:</strong> {rejectDialog.disciplina.nome}
                </>
              )}
            </DialogDescription>
          </DialogHeader>
          <Field>
            <FieldLabel>Motivo *</FieldLabel>
            <Textarea
              rows={3}
              value={motivoRejeicao}
              onChange={(e) => setMotivoRejeicao(e.target.value)}
              placeholder="Descreva o motivo da rejeição..."
            />
          </Field>
          <DialogFooter>
            <Button
              variant="outline"
              onClick={() => setRejectDialog(null)}
              disabled={processing[rejectDialog?.id]}
              className="hover:cursor-pointer"
            >
              Cancelar
            </Button>
            <Button
              variant="outline"
              onClick={confirmarRejeitar}
              disabled={processing[rejectDialog?.id]}
              className="hover:cursor-pointer"
            >
              {processing[rejectDialog?.id] ? <Spinner /> : 'Rejeitar'}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </>
  );
}
