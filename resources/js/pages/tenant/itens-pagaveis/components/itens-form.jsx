import { Link } from '@inertiajs/react';
import { ArrowUpLeft } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
  Field,
  FieldError,
  FieldGroup,
  FieldLabel,
  FieldSet,
  FieldDescription,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { Switch } from '@/components/ui/switch';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import {
  Select,
  SelectContent,
  SelectGroup,
  SelectItem,
  SelectLabel,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import { index } from '@/actions/App/Http/Controllers/Tenant/ItemPagavelController';

const FREQUENCIAS = [
  { label: 'Mensal', value: 'mensal' },
  { label: 'Anual', value: 'anual' },
  { label: 'Único', value: 'unico' },
];

export function ItensForm({
  title,
  submitLabel = 'Guardar',
  data,
  setData,
  errors,
  processing,
  cursosClasse = [],
  tiposDocumento = [],
  submitFn,
  instituicaoTipo = 'colegio',
}) {
  const isColegio = instituicaoTipo === 'colegio';
  const temMulta = data.multa_dias_tolerancia || data.multa_valor;

  return (
    <div className="mx-auto w-full max-w-2xl p-4 md:p-6">
      <form onSubmit={submitFn}>
        <Card>
          <CardHeader className="border-b">
            <CardTitle>{title}</CardTitle>
          </CardHeader>

          <CardContent>
            <FieldGroup>
              <FieldSet className="min-w-0">
                {/* Nome */}
                <Field data-invalid={Boolean(errors?.nome)}>
                  <FieldLabel htmlFor="nome">Nome</FieldLabel>
                  <Input
                    id="nome"
                    type="text"
                    placeholder="Nome do emolumento (ex.: Propina para a 10ª classe)"
                    value={data.nome ?? ''}
                    onChange={(e) => setData('nome', e.target.value)}
                  />
                  {errors?.nome && <FieldError>{errors.nome}</FieldError>}
                </Field>

                {/* Valor e Frequência — só colégios */}
                {isColegio && (
                  <div className="grid gap-4 lg:grid-cols-2">
                    <Field data-invalid={Boolean(errors?.valor)}>
                      <FieldLabel htmlFor="valor">Valor</FieldLabel>
                      <Input
                        id="valor"
                        type="number"
                        min="0"
                        placeholder="0,00"
                        value={data.valor ?? ''}
                        onChange={(e) => setData('valor', e.target.value)}
                      />
                      {errors?.valor && <FieldError>{errors.valor}</FieldError>}
                    </Field>

                    <Field data-invalid={Boolean(errors?.frequencia)}>
                      <FieldLabel>Frequência de pagamento</FieldLabel>
                      <ToggleGroup
                        type="single"
                        variant="outline"
                        value={data.frequencia ?? 'mensal'}
                        onValueChange={(val) =>
                          val && setData('frequencia', val)
                        }
                        className="flex w-full!"
                      >
                        {FREQUENCIAS.map((f) => (
                          <ToggleGroupItem key={f.value} value={f.value}>
                            {f.label}
                          </ToggleGroupItem>
                        ))}
                      </ToggleGroup>
                      {errors?.frequencia && (
                        <FieldError>{errors.frequencia}</FieldError>
                      )}
                    </Field>
                  </div>
                )}

                {/* Tipo — colégios escolhem; institutos ficam fixos em 'documento' */}
                <Field data-invalid={Boolean(errors?.tipo)}>
                  <FieldLabel>Tipo</FieldLabel>
                  <Select
                    value={
                      isColegio ? (data.tipo ?? 'financeiro') : 'documento'
                    }
                    onValueChange={(val) => setData('tipo', val)}
                    disabled={processing}
                  >
                    <SelectTrigger className="w-full min-w-0">
                      <SelectValue placeholder="Selecione um tipo" />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectGroup>
                        <SelectLabel>Tipos</SelectLabel>
                        {isColegio && (
                          <SelectItem value="financeiro">Financeiro</SelectItem>
                        )}
                        <SelectItem value="documento">Documento</SelectItem>
                      </SelectGroup>
                    </SelectContent>
                  </Select>
                  {errors?.tipo && <FieldError>{errors.tipo}</FieldError>}
                </Field>

                {/* Subtipo — só quando tipo === 'documento' */}
                {data.tipo === 'documento' && (
                  <Field data-invalid={Boolean(errors?.subtipo)}>
                    <FieldLabel htmlFor="subtipo">
                      Subtipo <span className="text-red-500">*</span>
                    </FieldLabel>
                    <Select
                      value={data.subtipo ?? ''}
                      onValueChange={(val) => {
                        setData('subtipo', val);
                        const tipoDocumento = tiposDocumento.find(
                          (tipo) => tipo.value === val,
                        );
                        if (!data.nome && tipoDocumento) {
                          setData('nome', tipoDocumento.label);
                        }
                      }}
                    >
                      <SelectTrigger id="subtipo" className="w-full min-w-0">
                        <SelectValue placeholder="Seleccione o subtipo..." />
                      </SelectTrigger>
                      <SelectContent>
                        {tiposDocumento.map((tipo) => (
                          <SelectItem key={tipo.value} value={tipo.value}>
                            {tipo.label}
                          </SelectItem>
                        ))}
                      </SelectContent>
                    </Select>
                    {errors?.subtipo && (
                      <FieldError>{errors.subtipo}</FieldError>
                    )}
                  </Field>
                )}

                {/* Curso / Classe */}
                <Field data-invalid={Boolean(errors?.curso_classe_id)}>
                  <FieldLabel htmlFor="curso_classe_id">
                    Aplicar a Curso / Classe
                  </FieldLabel>
                  <Select
                    value={data.curso_classe_id || 'todos'}
                    onValueChange={(val) =>
                      setData('curso_classe_id', val === 'todos' ? '' : val)
                    }
                  >
                    <SelectTrigger
                      id="curso_classe_id"
                      className="w-full min-w-0"
                    >
                      <SelectValue placeholder="Aplica-se a toda a instituição" />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem value="todos">
                        Toda a instituição (sem curso/classe específico)
                      </SelectItem>
                      {cursosClasse.map((cc) => (
                        <SelectItem key={cc.id} value={String(cc.id)}>
                          {cc.nome}
                        </SelectItem>
                      ))}
                    </SelectContent>
                  </Select>
                  {errors?.curso_classe_id && (
                    <FieldError>{errors.curso_classe_id}</FieldError>
                  )}
                </Field>

                {/* Descrição */}
                <Field data-invalid={Boolean(errors?.descricao)}>
                  <FieldLabel htmlFor="descricao">Descrição</FieldLabel>
                  <Textarea
                    id="descricao"
                    placeholder="Opcional"
                    value={data.descricao ?? ''}
                    onChange={(e) => setData('descricao', e.target.value)}
                  />
                  {errors?.descricao && (
                    <FieldError>{errors.descricao}</FieldError>
                  )}
                </Field>

                {/* Bloquear e Multa — só colégios */}
                {isColegio && (
                  <>
                    <Field className="flex flex-row items-center justify-between">
                      <FieldLabel htmlFor="ativo" className="cursor-pointer">
                        Bloquear estudantes se não pagarem este emolumento?
                      </FieldLabel>
                      <Switch
                        id="ativo"
                        size="sm"
                        checked={Boolean(data.ativo)}
                        onCheckedChange={(val) => setData('ativo', val)}
                      />
                    </Field>

                    <div className="rounded-lg border p-4">
                      <p className="text-sm font-medium">Multa por atraso</p>
                      <p className="mb-3 text-xs text-muted-foreground">
                        Opcional. Deixa os dois campos vazios se não houver
                        multa. Só se aplica a itens de frequência mensal (ex.:
                        propina).
                      </p>

                      <div className="grid gap-4 lg:grid-cols-2">
                        <Field
                          data-invalid={Boolean(errors?.multa_dias_tolerancia)}
                        >
                          <FieldLabel htmlFor="multa_dias_tolerancia">
                            Dias de tolerância (a partir do início do mês)
                          </FieldLabel>
                          <Input
                            id="multa_dias_tolerancia"
                            type="number"
                            min="1"
                            max="31"
                            placeholder="Ex.: 10"
                            value={data.multa_dias_tolerancia ?? ''}
                            onChange={(e) =>
                              setData('multa_dias_tolerancia', e.target.value)
                            }
                          />
                          <FieldDescription>
                            Ex.: 10 = pode pagar até ao dia 10 sem multa; a
                            partir do dia 11, aplica-se.
                          </FieldDescription>
                          {errors?.multa_dias_tolerancia && (
                            <FieldError>
                              {errors.multa_dias_tolerancia}
                            </FieldError>
                          )}
                        </Field>

                        <Field data-invalid={Boolean(errors?.multa_valor)}>
                          <FieldLabel htmlFor="multa_valor">
                            Valor da multa (Kz)
                          </FieldLabel>
                          <Input
                            id="multa_valor"
                            type="number"
                            min="0"
                            placeholder="Ex.: 2500"
                            value={data.multa_valor ?? ''}
                            onChange={(e) =>
                              setData('multa_valor', e.target.value)
                            }
                          />
                          {errors?.multa_valor && (
                            <FieldError>{errors.multa_valor}</FieldError>
                          )}
                        </Field>
                      </div>

                      {temMulta && (
                        <p className="mt-3 text-xs text-muted-foreground">
                          Resumo: após o dia {data.multa_dias_tolerancia || '—'}{' '}
                          do mês, soma-se{' '}
                          {data.multa_valor
                            ? `${Number(data.multa_valor).toLocaleString('pt')} Kz`
                            : '—'}{' '}
                          ao valor da propina em atraso.
                        </p>
                      )}
                    </div>
                  </>
                )}

                <Field>
                  <Button type="submit" disabled={processing}>
                    {processing ? 'A guardar...' : submitLabel}
                  </Button>

                  <Button asChild variant="outline">
                    <Link href={index().url}>
                      <ArrowUpLeft aria-hidden="true" />
                      Voltar à lista de emolumentos
                    </Link>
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
