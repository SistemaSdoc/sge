import { Paperclip } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import {
  Field,
  FieldDescription,
  FieldError,
  FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';

export function SubmissaoTrabalho({
  primeiraVersao,
  descricao,
  ficheiro,
  setFicheiro,
  processing,
  erro,
  onSubmit,
}) {
  return (
    <section className="space-y-3">
      <CardHeader className="gap-1 p-0">
        <CardTitle className="font-semibold">
          {primeiraVersao ? 'Submeter trabalho' : 'Submeter nova versão'}
        </CardTitle>
        <CardDescription>{descricao}</CardDescription>
      </CardHeader>

      <Field data-invalid={Boolean(erro)}>
        <FieldLabel htmlFor="ficheiro-trabalho">Ficheiro PDF</FieldLabel>

        <div
          className={`relative flex h-8 min-w-0 items-center border bg-background focus-within:border-ring focus-within:ring-1 focus-within:ring-ring/50 has-disabled:opacity-50 ${
            erro ? 'border-destructive' : 'border-input'
          }`}
        >
          <Input
            key={
              ficheiro ? `${ficheiro.name}-${ficheiro.size}` : 'sem-ficheiro'
            }
            id="ficheiro-trabalho"
            type="file"
            accept="application/pdf,.pdf"
            onChange={(event) => setFicheiro(event.target.files?.[0] ?? null)}
            aria-invalid={Boolean(erro)}
            aria-describedby={erro ? 'ficheiro-trabalho-error' : undefined}
            disabled={processing}
            className="absolute inset-0 z-10 h-full w-full cursor-pointer opacity-0"
          />

          <span className="pointer-events-none inline-flex h-full shrink-0 items-center gap-1.5 border-r border-input px-2 text-xs hover:cursor-pointer">
            <Paperclip className="size-3.5 text-secondary" />
            Escolher ficheiro
          </span>

          <span
            aria-live="polite"
            className="pointer-events-none min-w-0 flex-1 truncate px-2 text-xs text-muted-foreground"
            title={ficheiro?.name ?? 'Nenhum ficheiro escolhido'}
          >
            {ficheiro?.name ?? 'Nenhum ficheiro escolhido'}
          </span>
        </div>

        <FieldDescription>Apenas PDF, até 20 MB.</FieldDescription>

        {erro && <FieldError id="ficheiro-trabalho-error">{erro}</FieldError>}
      </Field>

      <Button
        type="button"
        className="w-full"
        onClick={onSubmit}
        disabled={!ficheiro || processing}
      >
        {processing
          ? 'A submeter...'
          : primeiraVersao
            ? 'Submeter trabalho'
            : 'Submeter nova versão'}
      </Button>
    </section>
  );
}
