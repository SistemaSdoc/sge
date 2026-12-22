import { router, useForm } from '@inertiajs/react';
import { useEffect } from 'react';
import { AlertCircle } from 'lucide-react';
import { toast } from 'sonner';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import {
  Combobox,
  ComboboxContent,
  ComboboxEmpty,
  ComboboxInput,
  ComboboxItem,
  ComboboxList,
} from '@/components/ui/combobox';
import {
  Field,
  FieldError,
  FieldGroup,
  FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import {
  Select,
  SelectContent,
  SelectGroup,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import { CartSummary } from './cart-summary';
import { CartItem } from './cart-items';
import { store } from '@/actions/App/Http/Controllers/Tenant/PagamentoController';

const metodos = [
  { value: 'dinheiro', label: 'Dinheiro' },
  { value: 'transferencia', label: 'Transferência' },
  { value: 'multicaixa', label: 'Multicaixa' },
  { value: 'outro', label: 'Outro' },
];

const NO_PENDENCIAS = [];

function agruparPendencias(pendencias) {
  const grupos = new Map();

  pendencias.forEach((pendencia) => {
    const ano = Number(pendencia.ano);
    const chave = `${pendencia.item_pagavel_id}-${ano}`;
    const grupo = grupos.get(chave) ?? {
      item_pagavel_id: pendencia.item_pagavel_id,
      ano,
      meses: [],
    };

    if (pendencia.mes !== null && pendencia.mes !== undefined) {
      grupo.meses.push(Number(pendencia.mes));
    }

    grupo.nome = grupo.nome ?? pendencia.nome;
    grupo.frequencia = grupo.frequencia ?? pendencia.frequencia;
    grupo.valor_base = grupo.valor_base ?? pendencia.valor_base;

    grupos.set(chave, grupo);
  });

  return [...grupos.values()].map((grupo) => ({
    ...grupo,
    meses: [...new Set(grupo.meses)].sort((a, b) => a - b),
  }));
}

function itensIniciais(pendencias, temDividas, itemDocumentoId, anoAtual) {
  if (temDividas) {
    const itens = agruparPendencias(pendencias);

    if (itemDocumentoId) {
      itens.push({ item_pagavel_id: itemDocumentoId, ano: anoAtual, meses: [] });
    }

    return itens;
  }

  return itemDocumentoId
    ? [{ item_pagavel_id: itemDocumentoId, ano: anoAtual, meses: [] }]
    : [];
}

export function PagamentosForm({
  alunos,
  itensPagaveis,
  paidRecord,
  pendenciasComMulta = {},
  pendenciasAluno = NO_PENDENCIAS,
  temDividasPendentes = false,
  alunoInicialId,
  itemPagavelInicialId,
  solicitacaoDocumentoInicialId,
  voltarParaPedidosDocumento = false,
  avisoEmolumentoPedido,
}) {
  const currentMonth = new Date().getMonth() + 1;
  const currentYear = new Date().getFullYear();
  const itemInicial = itensPagaveis.find(
    (item) => item.id === itemPagavelInicialId,
  );

  const { data, setData, post, processing, errors } = useForm({
    aluno_id: alunoInicialId ?? null,
    solicitacao_documento_id: solicitacaoDocumentoInicialId ?? null,
    data_pagamento: new Date().toISOString().slice(0, 10),
    metodo: 'dinheiro',
    referencia: '',
    observacoes: '',
    itens: itensIniciais(
      pendenciasAluno,
      temDividasPendentes,
      itemInicial?.id,
      currentYear,
    ),
    voltar_para_pedidos_documentos: voltarParaPedidosDocumento,
  });

  useEffect(() => {
    setData(
      'itens',
      itensIniciais(
        pendenciasAluno,
        temDividasPendentes,
        itemInicial?.id,
        currentYear,
      ),
    );
  }, [pendenciasAluno, temDividasPendentes, itemInicial?.id, currentYear, setData]);

  const aluno = alunos.find((a) => a.id === data.aluno_id) ?? null;
  const studentPaid = paidRecord ?? {};

  function paidMonthsFor(itemPagavelId) {
    return studentPaid[itemPagavelId] ?? [];
  }

  // Função que busca o valor com multa para um item/mês/ano
  function valorDoMes(itemId, mes, ano) {
    const linhas = pendenciasComMulta[itemId] ?? [];
    const encontrada = linhas.find((p) => p.mes === mes && p.ano === ano);
    return encontrada ?? null;
  }

  function handleAlunoChange(a) {
    setData((prev) => ({ ...prev, aluno_id: a?.id ?? null, itens: [] }));
    if (a?.id) {
      router.reload({
        only: [
          'paidRecord',
          'itensPagaveis',
          'pendenciasComMulta',
          'temDividasPendentes',
          'pendenciasAluno',
        ],
        data: { aluno_id: a.id },
        preserveState: true,
        preserveScroll: true,
      });
    }
  }

  function handleToggleItem(item, checked, ano, mesesDaDivida = []) {
    setData((prev) => {
      if (!checked) {
        const itensDepois = prev.itens.filter(
          (entry) =>
            entry.item_pagavel_id !== item.id || Number(entry.ano) !== ano,
        );

        if (item.tipo !== 'documento' && temDividasPendentes) {
          const restaDivida = itensDepois.some((entry) => {
            const itemIncluido = itensPagaveis.find(
              (itemPagavel) => itemPagavel.id === entry.item_pagavel_id,
            );

            return itemIncluido?.tipo !== 'documento';
          });

          if (!restaDivida) {
            const itensSemEmolumento = itensDepois.filter((entry) => {
              const itemIncluido = itensPagaveis.find(
                (itemPagavel) => itemPagavel.id === entry.item_pagavel_id,
              );

              return itemIncluido?.tipo !== 'documento';
            });

            toast.warning('Pague primeiro as dívidas. O emolumento foi removido do pagamento.');

            return { ...prev, itens: itensSemEmolumento };
          }
        }

        return { ...prev, itens: itensDepois };
      }

      if (temDividasPendentes && item.tipo === 'documento') {
        const temDividaSelecionada = prev.itens.some((entry) => {
          const itemIncluido = itensPagaveis.find(
            (itemPagavel) => itemPagavel.id === entry.item_pagavel_id,
          );

          return itemIncluido?.tipo !== 'documento';
        });

        if (!temDividaSelecionada) {
          toast.warning('Pague primeiro as dívidas de propina antes de selecionar o emolumento deste documento.');
          return prev;
        }
      }

      const meses =
        item.frequencia === 'mensal'
          ? temDividasPendentes
            ? mesesDaDivida
            : paidMonthsFor(item.id).includes(currentMonth)
              ? []
              : [currentMonth]
          : [];

      return {
        ...prev,
        itens: [
          ...prev.itens.filter(
            (entry) =>
              entry.item_pagavel_id !== item.id || Number(entry.ano) !== ano,
          ),
          {
            item_pagavel_id: item.id,
            ano,
            meses,
          },
        ],
      };
    });
  }

  function handleMonthsChange(itemPagavelId, ano, meses) {
    setData((prev) => ({
      ...prev,
      itens: prev.itens.map((e) =>
        e.item_pagavel_id === itemPagavelId && Number(e.ano) === ano
          ? { ...e, meses }
          : e,
      ),
    }));
  }

  function handleRemove(itemPagavelId, ano) {
    setData((prev) => {
      const itensDepois = prev.itens.filter(
        (entry) =>
          entry.item_pagavel_id !== itemPagavelId || Number(entry.ano) !== ano,
      );

      const itemRemovido = itensPagaveis.find((item) => item.id === itemPagavelId);
      if (itemRemovido?.tipo !== 'documento' && temDividasPendentes) {
        const restaDivida = itensDepois.some((entry) => {
          const itemIncluido = itensPagaveis.find(
            (itemPagavel) => itemPagavel.id === entry.item_pagavel_id,
          );

          return itemIncluido?.tipo !== 'documento';
        });

        if (!restaDivida) {
          toast.warning('Pague primeiro as dívidas. O emolumento foi removido do pagamento.');

          return {
            ...prev,
            itens: itensDepois.filter((entry) => {
              const itemIncluido = itensPagaveis.find(
                (itemPagavel) => itemPagavel.id === entry.item_pagavel_id,
              );

              return itemIncluido?.tipo !== 'documento';
            }),
          };
        }
      }

      return { ...prev, itens: itensDepois };
    });
  }

  function handleSubmit() {
    post(store().url, { onSuccess: () => setData('itens', []) });
  }

  const hasErrors = Object.keys(errors).length > 0;
  const dividasAgrupadas = agruparPendencias(pendenciasAluno);
  const itensExibidos = solicitacaoDocumentoInicialId
    ? [
        ...temDividasPendentes
          ? dividasAgrupadas
              .map((divida) => ({
                ...divida,
                item:
                  itensPagaveis.find(
                    (item) => item.id === divida.item_pagavel_id,
                  ) ?? {
                    id: divida.item_pagavel_id,
                    nome: divida.nome ?? 'Propina',
                    frequencia: divida.frequencia ?? 'mensal',
                    tipo: 'financeiro',
                    valor: divida.valor_base ?? 0,
                  },
              }))
              .filter((divida) => divida.item)
          : [],
        ...itensPagaveis
          .filter(
            (item) =>
              item.id === itemPagavelInicialId &&
              item.tem_solicitacao_documento_pendente,
          )
          .map((item) => ({ item, ano: currentYear, meses: [] })),
      ]
    : temDividasPendentes
    ? [
        ...dividasAgrupadas
          .map((divida) => ({
            ...divida,
            item:
              itensPagaveis.find(
                (item) => item.id === divida.item_pagavel_id,
              ) ?? {
                id: divida.item_pagavel_id,
                nome: divida.nome ?? 'Propina',
                frequencia: divida.frequencia ?? 'mensal',
                tipo: 'financeiro',
                valor: divida.valor_base ?? 0,
              },
          }))
          .filter((divida) => divida.item),
        ...itensPagaveis
          .filter(
            (item) =>
              item.id === itemPagavelInicialId &&
              item.tem_solicitacao_documento_pendente,
          )
          .map((item) => ({
            item,
            ano: currentYear,
            meses: [],
          })),
      ]
    : itensPagaveis
      .filter((item) => !itemPagavelInicialId || item.id === itemPagavelInicialId)
      .map((item) => ({
        item,
        ano: currentYear,
        meses: [],
      }));

  return (
    <main className="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 md:p-6">
      <header className="flex flex-col gap-1">
        <h1 className="text-xl font-bold tracking-tight">
          Pagamento de Emolumentos
        </h1>
        <p className="text-sm text-muted-foreground">
          Selecione o aluno, escolha os itens a pagar e confirme o pagamento.
        </p>
      </header>

      {avisoEmolumentoPedido && (
        <Alert variant="warning">
          <AlertCircle />
          <AlertTitle>Emolumento não cadastrado</AlertTitle>
          <AlertDescription>{avisoEmolumentoPedido}</AlertDescription>
        </Alert>
      )}

      {hasErrors && (
        <div
          role="alert"
          className="rounded-lg border border-destructive/30 bg-destructive/10 p-4 text-sm"
        >
          <p className="font-medium">Não foi possível registar o pagamento.</p>
          <ul className="mt-2 list-disc space-y-1 pl-5">
            {Object.entries(errors).map(([key, message]) => (
              <li key={key}>{message}</li>
            ))}
          </ul>
        </div>
      )}

      <FieldGroup className="grid grid-cols-1 gap-4 md:grid-cols-3">
        <Field data-invalid={Boolean(errors.aluno_id)}>
          <FieldLabel>Aluno</FieldLabel>
          <Combobox
            items={alunos}
            itemToStringValue={(a) => a.nome}
            value={aluno?.nome ?? ''}
            onValueChange={(a) => handleAlunoChange(a ?? null)}
            showClear
          >
            <ComboboxInput
              placeholder="Pesquisar aluno..."
              aria-invalid={Boolean(errors.aluno_id)}
            />
            <ComboboxContent>
              <ComboboxEmpty>Nenhum aluno encontrado.</ComboboxEmpty>
              <ComboboxList>
                {(a) => (
                  <ComboboxItem key={a.id} value={a}>
                    {a.nome}
                  </ComboboxItem>
                )}
              </ComboboxList>
            </ComboboxContent>
          </Combobox>
          {errors.aluno_id && <FieldError>{errors.aluno_id}</FieldError>}
        </Field>

        <Field data-invalid={Boolean(errors.data_pagamento)}>
          <FieldLabel htmlFor="data_pagamento">Data</FieldLabel>
          <Input
            id="data_pagamento"
            type="date"
            value={data.data_pagamento}
            onChange={(e) => setData('data_pagamento', e.target.value)}
            aria-invalid={Boolean(errors.data_pagamento)}
          />
          {errors.data_pagamento && (
            <FieldError>{errors.data_pagamento}</FieldError>
          )}
        </Field>

        <Field data-invalid={Boolean(errors.metodo)}>
          <FieldLabel htmlFor="metodo">Método</FieldLabel>
          <Select
            value={data.metodo}
            onValueChange={(val) => setData('metodo', val)}
          >
            <SelectTrigger
              id="metodo"
              className="w-full"
              aria-invalid={Boolean(errors.metodo)}
            >
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectGroup>
                {metodos.map((m) => (
                  <SelectItem key={m.value} value={m.value}>
                    {m.label}
                  </SelectItem>
                ))}
              </SelectGroup>
            </SelectContent>
          </Select>
          {errors.metodo && <FieldError>{errors.metodo}</FieldError>}
        </Field>
      </FieldGroup>

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section className="flex flex-col gap-3" aria-label="Itens a pagar">
          <h2 className="text-sm font-medium">
            {temDividasPendentes ? 'Dívidas do aluno' : 'Itens a pagar'}
          </h2>
          {temDividasPendentes && (
            <p className="text-sm text-muted-foreground">
              Pode pagar apenas as dívidas ou pagar as dívidas e o emolumento deste
              pedido no mesmo processo. O emolumento isolado não é permitido enquanto
              houver dívidas pendentes.
            </p>
          )}
          {!aluno && (
            <p className="text-sm text-muted-foreground">
              Selecione primeiro um aluno para ativar os itens.
            </p>
          )}
          {solicitacaoDocumentoInicialId && itensExibidos.length === 0 && (
            <p className="text-xs text-muted-foreground">
              Nenhum emolumento deste pedido disponível.
            </p>
          )}
          {itensExibidos.map(({ item, ano, meses }) => {
            const entry = data.itens.find(
              (e) =>
                e.item_pagavel_id === item.id && Number(e.ano) === Number(ano),
            );
            const chave = `${item.id}-${ano}`;
            return (
              <CartItem
                key={chave}
                item={item}
                ano={ano}
                mesesDaDivida={meses}
                modoDivida={temDividasPendentes}
                selected={entry !== undefined}
                selectedMonths={entry?.meses ?? []}
                paidMonths={
                  aluno && !temDividasPendentes ? paidMonthsFor(item.id) : []
                }
                disabled={!aluno}
                temDividasPendentes={temDividasPendentes}
                onToggle={(checked) =>
                  handleToggleItem(item, checked, Number(ano), meses)
                }
                onMonthsChange={(meses) =>
                  handleMonthsChange(item.id, Number(ano), meses)
                }
                valorDoMes={(mes) => valorDoMes(item.id, mes, Number(ano))}
              />
            );
          })}
        </section>

        <aside className="lg:sticky lg:top-8 lg:self-start">
          <CartSummary
            student={aluno}
            entries={data.itens}
            feeItems={solicitacaoDocumentoInicialId ? itensExibidos.map(({ item }) => item) : itensPagaveis}
            processing={processing}
            temDividasPendentes={temDividasPendentes}
            onRemove={handleRemove}
            onSubmit={handleSubmit}
            valorDoMes={valorDoMes}
          />
        </aside>
      </div>
    </main>
  );
}
