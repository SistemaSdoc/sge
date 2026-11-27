import { useState } from 'react';
import { Link } from '@inertiajs/react';
import { UsersIcon } from 'lucide-react';
import { create as adicionarElemento } from '@/actions/App/Http/Controllers/Tenant/Pap/ElementoGrupoPapController';
import { EmptyState } from '@/components/empty-state';
import { Button } from '@/components/ui/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import TablePagination from '@/components/table-pagination';
import { ElementosTable } from './elementos-table';

export function ElementosCard({
  params,
  notas,
  setNotas,
  actualizarNotaFn,
  removerIntegranteFn,
  pagination,
  onPageChange,
  can,
  currentUserId,
}) {
  const [editando, setEditando] = useState({});
  const elementos = pagination?.data ?? [];
  const canCreateIntegrante = Boolean(can?.elementos?.create);
  const canAtualizarNota = Boolean(can?.elementos?.atualizarNota);
  const canRemoverIntegrante = Boolean(can?.elementos?.delete);

  function handleSalvar(elemento) {
    const nota = notas[elemento.id] ?? elemento.nota_individual;

    if (nota == null || String(nota).trim() === '') {
      return;
    }

    actualizarNotaFn(
      {
        elementoId: elemento.id,
        data: { nota_individual: String(nota).trim() },
      },
      {
        onSuccess: () =>
          setEditando((prev) => ({ ...prev, [elemento.id]: false })),
      },
    );
  }

  function iniciarEdicaoNota(elemento) {
    setNotas((prev) => ({
      ...prev,
      [elemento.id]: String(elemento.nota_individual),
    }));
    setEditando((prev) => ({ ...prev, [elemento.id]: true }));
  }

  return (
    <Card className="gap-0 pb-0">
      <CardHeader className="flex flex-col gap-3 border-b sm:flex-row sm:items-center sm:justify-between">
        <div>
          <CardTitle>Integrantes do grupo</CardTitle>
          <CardDescription>
            Estudantes membros e notas da defesa
          </CardDescription>
        </div>

        {canCreateIntegrante && (
          <div className="w-full sm:w-auto">
            <Button className="w-full sm:w-auto" asChild>
              <Link href={adicionarElemento.url(params)}>Adicionar</Link>
            </Button>
          </div>
        )}
      </CardHeader>

      <CardContent className="p-0!">
        {elementos.length === 0 ? (
          <EmptyState
            variant="table"
            icon={UsersIcon}
            title="Nenhum integrante no grupo"
            description="Comece adicionando os primeiros membros do grupo PAP"
            action={
              canCreateIntegrante
                ? {
                    label: 'Adicionar Integrante',
                    href: adicionarElemento.url(params),
                    variant: 'outline',
                  }
                : undefined
            }
          />
        ) : (
          <ElementosTable
            elementos={elementos}
            notas={notas}
            setNotas={setNotas}
            editando={editando}
            canAtualizarNota={canAtualizarNota}
            canRemoverIntegrante={canRemoverIntegrante}
            currentUserId={currentUserId}
            onSave={handleSalvar}
            onEdit={iniciarEdicaoNota}
            onRemove={removerIntegranteFn}
          />
        )}
      </CardContent>

      <TablePagination
        pagination={pagination?.meta}
        onPageChange={onPageChange}
      />
    </Card>
  );
}
