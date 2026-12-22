import { ArrowUpLeft } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import {
  Field,
  FieldError,
  FieldGroup,
  FieldLabel,
  FieldSet,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import {
  Select,
  SelectContent,
  SelectGroup,
  SelectItem,
  SelectLabel,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';

export function TipoDocumentoForm({
  title,
  description,
  data,
  setData,
  errors,
  processing,
  categorias,
  onSubmit,
  editing = false,
  codigo,
}) {
  return (
    <div className="mx-auto w-full max-w-2xl p-4 md:p-6">
      <form onSubmit={onSubmit}>
        <Card>
          <CardHeader className="border-b">
            <CardTitle>{title}</CardTitle>
            <CardDescription>{description}</CardDescription>
          </CardHeader>
          <CardContent>
            <FieldGroup>
              <FieldSet>
                <Field data-invalid={Boolean(errors.nome)}>
                  <FieldLabel htmlFor="nome">Nome</FieldLabel>
                  <Input
                    id="nome"
                    value={data.nome}
                    onChange={(event) => setData('nome', event.target.value)}
                    placeholder="Nome apresentado aos utilizadores"
                  />
                  {errors.nome && <FieldError>{errors.nome}</FieldError>}
                </Field>

                {editing ? (
                  <Field>
                    <FieldLabel>Código</FieldLabel>
                    <Input value={codigo} disabled />
                  </Field>
                ) : (
                  <Field data-invalid={Boolean(errors.codigo)}>
                    <FieldLabel htmlFor="codigo">Código</FieldLabel>
                    <Input
                      id="codigo"
                      value={data.codigo}
                      onChange={(event) =>
                        setData('codigo', event.target.value)
                      }
                      placeholder="Ex.: declaracao_escolar"
                    />
                    {errors.codigo && <FieldError>{errors.codigo}</FieldError>}
                  </Field>
                )}

                <Field data-invalid={Boolean(errors.categoria)}>
                  <FieldLabel>Categoria</FieldLabel>
                  <Select
                    value={data.categoria}
                    onValueChange={(value) => setData('categoria', value)}
                  >
                    <SelectTrigger className="w-full">
                      <SelectValue placeholder="Seleccione a categoria" />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectGroup>
                        <SelectLabel>Notas do documento</SelectLabel>
                        {Object.entries(categorias).map(([value, label]) => (
                          <SelectItem key={value} value={value}>
                            {label}
                          </SelectItem>
                        ))}
                      </SelectGroup>
                    </SelectContent>
                  </Select>
                  {errors.categoria && (
                    <FieldError>{errors.categoria}</FieldError>
                  )}
                </Field>

                <Field data-invalid={Boolean(errors.descricao)}>
                  <FieldLabel htmlFor="descricao">Descrição</FieldLabel>
                  <Textarea
                    id="descricao"
                    value={data.descricao ?? ''}
                    onChange={(event) =>
                      setData('descricao', event.target.value)
                    }
                    rows={3}
                  />
                  {errors.descricao && (
                    <FieldError>{errors.descricao}</FieldError>
                  )}
                </Field>

                <Field data-invalid={Boolean(errors.ativo)}>
                  <FieldLabel>Estado</FieldLabel>
                  <Select
                    value={data.ativo ? '1' : '0'}
                    onValueChange={(value) => setData('ativo', value === '1')}
                  >
                    <SelectTrigger className="w-full">
                      <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem value="1">Activo</SelectItem>
                      <SelectItem value="0">Inactivo</SelectItem>
                    </SelectContent>
                  </Select>
                  {errors.ativo && <FieldError>{errors.ativo}</FieldError>}
                </Field>

                <Field>
                  <Button type="submit" disabled={processing}>
                    Guardar tipo
                  </Button>
                  <Button
                    type="button"
                    variant="outline"
                    disabled={processing}
                    onClick={() => window.history.back()}
                  >
                    <ArrowUpLeft />
                    Voltar
                  </Button>
                </Field>
              </FieldSet>
            </FieldGroup>
          </CardContent>
        </Card>
      </form>
    </div>
  );
}
