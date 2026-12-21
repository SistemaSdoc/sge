import { Link, useForm } from '@inertiajs/react';
import { ArrowUpLeft } from 'lucide-react';

import { solicitarCertificadoTutela } from '@/actions/App/Http/Controllers/Tenant/SolicitacaoDocumentoController';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';

import { AlunosElegiveisTutelaLista } from './alunos-elegiveis-tutela-lista';

export function SolicitarCertificadoTutelaForm({ alunos = [], urlVoltar }) {
  const form = useForm({ turma_aluno_ids: [], motivo: '' });
  const erroAlunos =
    form.errors.turma_aluno_ids ??
    Object.entries(form.errors).find(([campo]) => campo.startsWith('turma_aluno_ids.'))?.[1];

  function alternarTodos(seleccionados) {
    form.setData(
      'turma_aluno_ids',
      seleccionados ? alunos.map((aluno) => aluno.id) : [],
    );
  }

  function alternarAluno(id, seleccionado) {
    const ids = new Set(form.data.turma_aluno_ids);

    if (seleccionado) {
      ids.add(id);
    } else {
      ids.delete(id);
    }

    form.setData('turma_aluno_ids', [...ids]);
  }

  function submeter(event) {
    event.preventDefault();

    form.post(solicitarCertificadoTutela().url, {
      preserveScroll: true,
      onSuccess: () => form.reset(),
    });
  }

  return (
    <Card>
      <CardHeader>
        <CardTitle>Novo pedido à tutela</CardTitle>
        <CardDescription>
          Um pedido existente será encaminhado sem criar duplicado. A tutela
          pode emitir antes da aprovação e do pagamento, mas o levantamento
          pelo aluno exige ambos.
        </CardDescription>
      </CardHeader>
      <CardContent>
        <form className="space-y-4" onSubmit={submeter}>
          <AlunosElegiveisTutelaLista
            alunos={alunos}
            seleccionados={form.data.turma_aluno_ids}
            erro={erroAlunos}
            onSeleccionarTodos={alternarTodos}
            onAlternarAluno={alternarAluno}
          />

          <Field data-invalid={Boolean(form.errors.motivo)}>
            <FieldLabel htmlFor="motivo-solicitacao-tutela">
              Motivo (opcional)
            </FieldLabel>
            <Input
              id="motivo-solicitacao-tutela"
              value={form.data.motivo}
              onChange={(event) => form.setData('motivo', event.target.value)}
              placeholder="Solicitação administrativa do colégio"
              maxLength={500}
            />
            {form.errors.motivo && <FieldError>{form.errors.motivo}</FieldError>}
          </Field>

          <Field>
            <Button
              type="submit"
              disabled={form.processing || form.data.turma_aluno_ids.length === 0}
              className="hover:cursor-pointer"
            >
              {form.processing && <Spinner data-icon="inline-start" />}
              {form.data.turma_aluno_ids.length === 1
                ? 'Enviar 1 pedido'
                : `Enviar ${form.data.turma_aluno_ids.length} pedidos`}
            </Button>

            <Button
              asChild
              variant="outline"
              disabled={form.processing}
              className="hover:cursor-pointer"
            >
              <Link href={urlVoltar}>
                <ArrowUpLeft />
                Voltar aos pedidos
              </Link>
            </Button>
          </Field>
        </form>
      </CardContent>
    </Card>
  );
}
