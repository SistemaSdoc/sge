import { Link } from '@inertiajs/react';
import { Users2Icon } from 'lucide-react';
import { create as adicionarJuradoColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/BancaJuriPapController';
import { create as adicionarJuradoInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/BancaJuriPapController';
import { EmptyState } from '@/components/empty-state';
import TablePagination from '@/components/table-pagination';
import { Button } from '@/components/ui/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import { useDialog } from '@/hooks/use-dialog';
import { BancaTable } from './banca-table';

export function BancaCard({
  params,
  pagination,
  onPageChange,
  removerJuradoFn,
  can,
  routeContext = 'instituicao',
}) {
  const adicionarJurado =
    routeContext === 'colegio'
      ? adicionarJuradoColegio
      : adicionarJuradoInstituicao;
  const jurados = pagination?.data ?? [];

  const canCreateBanca = Boolean(can?.banca?.create);

  const canShowCreateBanca =
    canCreateBanca || Boolean(can?.banca?.createQuandoDataDefinida);

  const canAtualizarBanca = Boolean(can?.banca?.update);

  const canRemoverBanca = Boolean(can?.banca?.delete);

  const hasActionsColumn = canAtualizarBanca || canRemoverBanca;

  const { alert } = useDialog();

  const alertarDataDefesaNecessaria = () =>
    alert({
      title: 'Pré-requisitos da banca em falta',
      description:
        'A data da defesa tem de estar definida antes de adicionar membros à banca.',
      confirmLabel: 'Entendi',
    });

  return (
    <Card className="gap-0 pb-0">
      <CardHeader className="flex flex-col gap-3 border-b sm:flex-row sm:items-center sm:justify-between">
        <div>
          <CardTitle>Integrantes da banca</CardTitle>
          <CardDescription>Professores avaliadores e funções</CardDescription>
        </div>

        {canShowCreateBanca && (
          <div className="w-full sm:w-auto">
            {canCreateBanca ? (
              <Button className="w-full sm:w-auto" asChild>
                <Link href={adicionarJurado.url(params)}>Adicionar</Link>
              </Button>
            ) : (
              <Button
                className="w-full sm:w-auto"
                onClick={alertarDataDefesaNecessaria}
              >
                Adicionar
              </Button>
            )}
          </div>
        )}
      </CardHeader>

      <CardContent className="p-0!">
        {jurados.length === 0 ? (
          <EmptyState
            variant="table"
            icon={Users2Icon}
            title="Nenhum membro da banca"
            description="Clique no botão abaixo para adicionar um jurado à banca do grupo."
            action={
              canShowCreateBanca
                ? {
                    label: 'Adicionar juri',
                    variant: 'outline',
                    ...(canCreateBanca
                      ? { href: adicionarJurado.url(params) }
                      : { onClick: alertarDataDefesaNecessaria }),
                  }
                : undefined
            }
          />
        ) : (
          <BancaTable
            jurados={jurados}
            params={params}
            hasActionsColumn={hasActionsColumn}
            canAtualizarBanca={canAtualizarBanca}
            canRemoverBanca={canRemoverBanca}
            routeContext={routeContext}
            onRemove={removerJuradoFn}
          />
        )}
      </CardContent>

      <TablePagination
        pagination={pagination.meta}
        onPageChange={onPageChange}
      />
    </Card>
  );
}
