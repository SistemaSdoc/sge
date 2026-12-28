import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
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
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import {
  Card,
  CardAction,
  CardContent,
  CardDescription,
  CardHeader,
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
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/spinner';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Create({ periodos = [] }) {
  const { data, setData, post, processing, errors } = useForm({
    periodo: '',
    hora_inicio: '08:00',
    hora_limite: '23:59',
    observacoes: '',
  });

  const submit = (event) => {
    event.preventDefault();

    post('/dashboard/diretor/prazos', {
      preserveScroll: true,
      onSuccess: () => toast.success('Prazo(s) criado(s) com sucesso!'),
      onError: () => toast.error('Erro ao criar prazo. Verifique os campos.'),
    });
  };

  setMobileHeader({
    title: 'Novo Prazo de Provas',
    backUrl: mobileHeaderParent().url,
  });
  return (
    <>
      <Head title="Novo Prazo de Provas" />

      <div className="mx-auto w-full max-w-3xl space-y-4 p-4 sm:p-6">
        <Card className="gap-0 pb-0">
          <CardHeader className="flex flex-col gap-3 border-b border-foreground/10 md:flex-row md:items-center">
            <div className="min-w-0 md:flex-1">
              <Breadcrumb>
                <BreadcrumbList className="flex-wrap">
                  <BreadcrumbItem className="min-w-0">
                    <BreadcrumbLink asChild>
                      <Link
                        href="/dashboard/diretor/prazos"
                        className="line-clamp-2 text-sm font-semibold text-primary"
                      >
                        Submissões de Provas 
                      </Link>
                    </BreadcrumbLink> 
                  </BreadcrumbItem>
                  <BreadcrumbSeparator />
                  <BreadcrumbItem className="min-w-0">
                    <BreadcrumbPage className="line-clamp-2 text-sm font-semibold text-secondary">
                      Novo prazo 
                    </BreadcrumbPage>
                  </BreadcrumbItem>
                </BreadcrumbList>
              </Breadcrumb>
              <CardDescription>
                Defina o período, as horas de início e limite e as observações
                para as provas.
              </CardDescription>
            </div>
            <CardAction>
              <Button variant="outline" size="sm" asChild>
                <Link href="/dashboard/diretor/prazos">
                  <ArrowLeft className="mr-1.5 size-4" />
                  Voltar
                </Link>
              </Button>
            </CardAction>
          </CardHeader>

          <CardContent className="p-4 sm:p-6">
            <form onSubmit={submit}>
              <FieldGroup>
                <FieldSet>
                  <Field>
                    <FieldLabel htmlFor="periodo">Período *</FieldLabel>
                    <Select
                      value={data.periodo}
                      onValueChange={(value) => setData('periodo', value)}
                      disabled={processing}
                    >
                      <SelectTrigger id="periodo" className="w-full">
                        <SelectValue placeholder="Selecione o período" />
                      </SelectTrigger>
                      <SelectContent>
                        {periodos.map((periodo) => (
                          <SelectItem key={periodo.value} value={periodo.value}>
                            {periodo.label}
                          </SelectItem>
                        ))}
                      </SelectContent>
                    </Select>
                    {errors.periodo && (
                      <FieldError>{errors.periodo}</FieldError>
                    )}
                  </Field>

                  <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <Field>
                      <FieldLabel htmlFor="hora_inicio">
                        Hora de início *
                      </FieldLabel>
                      <Input
                        id="hora_inicio"
                        type="time"
                        value={data.hora_inicio}
                        onChange={(event) =>
                          setData('hora_inicio', event.target.value)
                        }
                        disabled={processing}
                        required
                      />
                      {errors.hora_inicio && (
                        <FieldError>{errors.hora_inicio}</FieldError>
                      )}
                    </Field>

                    <Field>
                      <FieldLabel htmlFor="hora_limite">
                        Hora limite *
                      </FieldLabel>
                      <Input
                        id="hora_limite"
                        type="time"
                        value={data.hora_limite}
                        min={data.hora_inicio}
                        onChange={(event) =>
                          setData('hora_limite', event.target.value)
                        }
                        disabled={processing}
                        required
                      />
                      {errors.hora_limite && (
                        <FieldError>{errors.hora_limite}</FieldError>
                      )}
                    </Field>
                  </div>

                  <Field>
                    <FieldLabel htmlFor="observacoes">
                      Observações / diretrizes *
                    </FieldLabel>
                    <Textarea
                      id="observacoes"
                      rows={4}
                      value={data.observacoes}
                      onChange={(event) =>
                        setData('observacoes', event.target.value)
                      }
                      placeholder="Indique orientações para a submissão das provas."
                      disabled={processing}
                      required
                    />
                    {errors.observacoes && (
                      <FieldError>{errors.observacoes}</FieldError>
                    )}
                  </Field>
                </FieldSet>
              </FieldGroup>

              <div className="mt-6 flex flex-col-reverse gap-2 border-t pt-4 sm:flex-row sm:justify-end">
                <Button
                  type="button"
                  variant="outline"
                  asChild
                  disabled={processing}
                  className="w-full hover:cursor-pointer sm:w-auto"
                >
                  <Link href="/dashboard/diretor/prazos">Cancelar</Link>
                </Button>
                <Button
                  type="submit"
                  disabled={processing}
                  className="w-full hover:cursor-pointer sm:w-auto"
                >
                  {processing ? (
                    <>
                      <Spinner />
                      Criando...
                    </>
                  ) : (
                    'Criar Prazo'
                  )}
                </Button>
              </div>
            </form>
          </CardContent>
        </Card>
      </div>
    </>
  );
}
