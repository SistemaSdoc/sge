import { Link } from '@inertiajs/react';
import { ArrowUpLeft } from 'lucide-react';
import { Spinner } from '@/components/spinner';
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
import {
  Select,
  SelectContent,
  SelectGroup,
  SelectItem,
  SelectLabel,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';

function valorDoProfessor(professor) {
  return JSON.stringify([String(professor.id), professor.tenant_id ?? null]);
}

export function BancaJuriForm({
  data,
  errors,
  processing,
  canSubmit = true,
  professores = [],
  setData,
  funcoes = [],
  title,
  description,
  submitLabel,
  processingLabel,
  backUrl,
}) {
  const seleccionarProfessor = (valor) => {
    const professor = professores.find(
      (opcao) => valorDoProfessor(opcao) === valor,
    );

    setData({
      ...data,
      professor_id: professor?.id ?? '',
      professor_externo_tenant_id: professor?.tenant_id ?? '',
    });
  };

  return (
    <div className="mx-auto w-full max-w-sm px-6 py-6 md:max-w-md lg:max-w-195">
      <Card className="overflow-visible">
        <CardHeader className="border-b">
          <CardTitle>{title}</CardTitle>
          <CardDescription>{description}</CardDescription>
        </CardHeader>

        <CardContent>
          <FieldGroup>
            <FieldSet>
              <Field>
                <FieldLabel>Professor</FieldLabel>

                <Select
                  name="professor_id"
                  value={
                    data.professor_id
                      ? valorDoProfessor({
                          id: data.professor_id,
                          tenant_id: data.professor_externo_tenant_id || null,
                        })
                      : ''
                  }
                  onValueChange={seleccionarProfessor}
                >
                  <SelectTrigger className="w-full">
                    <SelectValue placeholder="Selecione o professor" />
                  </SelectTrigger>

                  <SelectContent>
                    <SelectGroup>
                      <SelectLabel>Professores do curso</SelectLabel>
                      {professores.map((professor) => (
                        <SelectItem
                          key={valorDoProfessor(professor)}
                          value={valorDoProfessor(professor)}
                        >
                          {professor.nome}
                        </SelectItem>
                      ))}
                    </SelectGroup>
                  </SelectContent>
                </Select>

                {errors.professor_id && (
                  <FieldError>{errors.professor_id}</FieldError>
                )}
              </Field>

              <Field>
                <FieldLabel>Função</FieldLabel>

                <Select
                  name="funcao"
                  value={data.funcao ?? ''}
                  onValueChange={(value) => setData('funcao', value)}
                >
                  <SelectTrigger className="w-full">
                    <SelectValue placeholder="Selecione a função" />
                  </SelectTrigger>

                  <SelectContent>
                    <SelectGroup>
                      <SelectLabel>Funções</SelectLabel>
                      {funcoes.map((funcao) => (
                        <SelectItem key={funcao} value={funcao}>
                          {funcao}
                        </SelectItem>
                      ))}
                    </SelectGroup>
                  </SelectContent>
                </Select>

                {errors.funcao && <FieldError>{errors.funcao}</FieldError>}
              </Field>

              <Field>
                <Button type="submit" disabled={processing || !canSubmit}>
                  {processing ? (
                    <>
                      <Spinner className="size-4" /> {processingLabel}
                    </>
                  ) : (
                    submitLabel
                  )}
                </Button>

                <Button asChild variant="outline">
                  <Link href={backUrl}>
                    <ArrowUpLeft aria-hidden="true" />
                    Voltar à banca de defesa
                  </Link>
                </Button>
              </Field>
            </FieldSet>
          </FieldGroup>
        </CardContent>
      </Card>
    </div>
  );
}
