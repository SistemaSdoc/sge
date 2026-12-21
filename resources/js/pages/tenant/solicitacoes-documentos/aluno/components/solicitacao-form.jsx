import { useForm } from '@inertiajs/react';
import { useState } from 'react';

import { store } from '@/actions/App/Http/Controllers/Tenant/SolicitacaoDocumentoController';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
  Select,
  SelectContent,
  SelectGroup,
  SelectItem,
  SelectLabel,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';

export default function SolicitacaoForm({
  tipos,
  classesDisponiveis,
  podeCertificado,
  cursoAtual,
  turmaAtual,
  classeAtual,
  anoLectivoAtual,
  bloqueiosTipo,
  onSuccess,
}) {
  const form = useForm({
    tipo_documento: '',
    curso_id: cursoAtual?.id ?? '',
    turma_id: turmaAtual?.id ?? '',
    classe_id: classeAtual?.id ?? '',
    ano_lectivo_id: anoLectivoAtual?.id ?? '',
    instituicao_emissora_id: '',
    motivo: '',
    observacoes: '',
  });
  const [bloqueiosAoAbrir] = useState(bloqueiosTipo);
  const tipoBloqueado = form.data.tipo_documento
    ? bloqueiosAoAbrir[form.data.tipo_documento]
    : null;
  const bloqueioSemClasseDisponivel =
    form.data.tipo_documento === 'declaracao_com_notas' &&
    classesDisponiveis.length === 0
      ? bloqueiosAoAbrir.declaracao_com_notas
      : null;

  const submit = (event) => {
    event.preventDefault();
    form.post(store().url, {
      preserveScroll: true,
      onSuccess: () => {
        form.reset();
        form.clearErrors();
        onSuccess?.();
      },
    });
  };

  return (
    <form className="space-y-4" onSubmit={submit}>
      <div className="space-y-2">
        <Label htmlFor="tipo-documento">Tipo de documento</Label>
        <Select
          value={form.data.tipo_documento}
          onValueChange={(value) => {
            form.clearErrors();
            form.setData('tipo_documento', value);
            if (value === 'declaracao_com_notas') {
              form.setData('classe_id', '');
            }
          }}
          disabled={form.processing}
        >
          <SelectTrigger id="tipo-documento" className="w-full">
            <SelectValue placeholder="Selecione o documento a solicitar" />
          </SelectTrigger>
          <SelectContent>
            <SelectGroup>
              <SelectLabel>Tipos de documento</SelectLabel>
              {tipos.map((tipo) => {
                if (tipo.value === 'certificado' && !podeCertificado) {
                  return null;
                }

                return (
                  <SelectItem key={tipo.value} value={tipo.value}>
                    {tipo.label}
                  </SelectItem>
                );
              })}
            </SelectGroup>
          </SelectContent>
        </Select>
        {form.errors.tipo_documento && (
          <p className="text-xs text-red-600">{form.errors.tipo_documento}</p>
        )}
        {tipoBloqueado && !bloqueioSemClasseDisponivel && (
          <p className="text-sm text-red-600">{tipoBloqueado.mensagem}</p>
        )}
      </div>

      <p className="border bg-muted/30 p-3 text-sm text-muted-foreground">
        {cursoAtual?.nome ?? 'Curso não identificado'} ·{' '}
        {classeAtual?.nome ?? 'Classe não identificada'} ·{' '}
        {turmaAtual?.nome ?? 'Turma não identificada'}
      </p>

      {form.data.tipo_documento === 'declaracao_com_notas' && (
        <div className="space-y-2">
          <Label htmlFor="classe-declaracao">Classe para declaração</Label>
          <Select
            value={form.data.classe_id ?? ''}
            onValueChange={(value) => form.setData('classe_id', value)}
            disabled={form.processing || classesDisponiveis.length === 0}
          >
            <SelectTrigger id="classe-declaracao" className="w-full">
              <SelectValue placeholder="Seleccionar classe" />
            </SelectTrigger>
            <SelectContent>
              <SelectGroup>
                <SelectLabel>Classes disponíveis</SelectLabel>
                {classesDisponiveis.map((classe) => (
                  <SelectItem key={classe.id} value={String(classe.id)}>
                    {classe.nome}
                  </SelectItem>
                ))}
              </SelectGroup>
            </SelectContent>
          </Select>
          {form.errors.classe_id && (
            <p className="text-xs text-red-600">{form.errors.classe_id}</p>
          )}
          {bloqueioSemClasseDisponivel && (
            <p className="text-xs text-muted-foreground">
              {bloqueioSemClasseDisponivel.mensagem}
            </p>
          )}
        </div>
      )}

      <div className="space-y-2">
        <Label htmlFor="motivo">Motivo</Label>
        <Input
          id="motivo"
          value={form.data.motivo}
          onChange={(event) => form.setData('motivo', event.target.value)}
          placeholder="Ex.: matrícula, continuidade, apoio académico"
        />
        {form.errors.motivo && (
          <p className="text-xs text-red-600">{form.errors.motivo}</p>
        )}
      </div>

      <div className="space-y-2">
        <Label htmlFor="observacoes">Observações (opcional)</Label>
        <Textarea
          id="observacoes"
          value={form.data.observacoes}
          onChange={(event) => form.setData('observacoes', event.target.value)}
          rows={3}
        />
        {form.errors.observacoes && (
          <p className="text-xs text-red-600">{form.errors.observacoes}</p>
        )}
      </div>

      <Button
        type="submit"
        className="w-full"
        disabled={
          form.processing ||
          !form.data.tipo_documento ||
          !!tipoBloqueado ||
          (form.data.tipo_documento === 'declaracao_com_notas' &&
            classesDisponiveis.length === 0)
        }
      >
        {form.processing ? 'A enviar...' : 'Enviar pedido'}
      </Button>
    </form>
  );
}
