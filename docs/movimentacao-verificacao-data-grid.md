# Movimentação e verificação do REUI Data Grid

**Verificado em:** 11-12-2026  
**Âmbito:** movimentação dos componentes, resolução de imports, dependências e tokens CSS. Não foram executados servidor, build ou lint.

## 1. Movimentos

Os 13 ficheiros foram movidos sem alteração de conteúdo:

- `components/reui/badge.tsx` → [badge.tsx](../resources/js/components/reui/badge.tsx)
- `components/reui/data-grid/data-grid.tsx` → [data-grid.tsx](../resources/js/components/reui/data-grid/data-grid.tsx)
- `components/reui/data-grid/data-grid-cell-selection.tsx` → [data-grid-cell-selection.tsx](../resources/js/components/reui/data-grid/data-grid-cell-selection.tsx)
- `components/reui/data-grid/data-grid-column-filter.tsx` → [data-grid-column-filter.tsx](../resources/js/components/reui/data-grid/data-grid-column-filter.tsx)
- `components/reui/data-grid/data-grid-column-header.tsx` → [data-grid-column-header.tsx](../resources/js/components/reui/data-grid/data-grid-column-header.tsx)
- `components/reui/data-grid/data-grid-column-visibility.tsx` → [data-grid-column-visibility.tsx](../resources/js/components/reui/data-grid/data-grid-column-visibility.tsx)
- `components/reui/data-grid/data-grid-i18n.tsx` → [data-grid-i18n.tsx](../resources/js/components/reui/data-grid/data-grid-i18n.tsx)
- `components/reui/data-grid/data-grid-pagination.tsx` → [data-grid-pagination.tsx](../resources/js/components/reui/data-grid/data-grid-pagination.tsx)
- `components/reui/data-grid/data-grid-scroll-area.tsx` → [data-grid-scroll-area.tsx](../resources/js/components/reui/data-grid/data-grid-scroll-area.tsx)
- `components/reui/data-grid/data-grid-table-dnd-rows.tsx` → [data-grid-table-dnd-rows.tsx](../resources/js/components/reui/data-grid/data-grid-table-dnd-rows.tsx)
- `components/reui/data-grid/data-grid-table-dnd.tsx` → [data-grid-table-dnd.tsx](../resources/js/components/reui/data-grid/data-grid-table-dnd.tsx)
- `components/reui/data-grid/data-grid-table-virtual.tsx` → [data-grid-table-virtual.tsx](../resources/js/components/reui/data-grid/data-grid-table-virtual.tsx)
- `components/reui/data-grid/data-grid-table.tsx` → [data-grid-table.tsx](../resources/js/components/reui/data-grid/data-grid-table.tsx)

## 2. Estado da raiz e imports

A verificação final confirmou que `components/` já não existia. A tentativa de remover `components/examples/` encontrou-a também já inexistente; não foi possível atribuir quando desapareceu. O backup [backup/antes-data-grid/](../backup/antes-data-grid/) continua preservado. O `git status` mostra `resources/js/components/reui/` como não rastreada.

Foram verificados os imports nos 13 ficheiros. Todos os destinos `@/components/reui/...` e `@/components/ui/...` existem; não foram encontrados imports relativos nem imports sem destino.

| Ficheiro | Imports internos `@/components/reui/...` |
|---|---|
| [badge.tsx](../resources/js/components/reui/badge.tsx) | Nenhum |
| [data-grid-cell-selection.tsx](../resources/js/components/reui/data-grid/data-grid-cell-selection.tsx) | `data-grid/data-grid` |
| [data-grid-column-filter.tsx](../resources/js/components/reui/data-grid/data-grid-column-filter.tsx) | `badge`, `data-grid/data-grid` |
| [data-grid-column-header.tsx](../resources/js/components/reui/data-grid/data-grid-column-header.tsx) | `data-grid/data-grid` |
| [data-grid-column-visibility.tsx](../resources/js/components/reui/data-grid/data-grid-column-visibility.tsx) | `data-grid/data-grid` |
| [data-grid-i18n.tsx](../resources/js/components/reui/data-grid/data-grid-i18n.tsx) | Nenhum |
| [data-grid-pagination.tsx](../resources/js/components/reui/data-grid/data-grid-pagination.tsx) | `data-grid/data-grid` |
| [data-grid-scroll-area.tsx](../resources/js/components/reui/data-grid/data-grid-scroll-area.tsx) | `data-grid/data-grid` |
| [data-grid-table-dnd-rows.tsx](../resources/js/components/reui/data-grid/data-grid-table-dnd-rows.tsx) | `data-grid/data-grid`, `data-grid/data-grid-table` |
| [data-grid-table-dnd.tsx](../resources/js/components/reui/data-grid/data-grid-table-dnd.tsx) | `data-grid/data-grid`, `data-grid/data-grid-table` |
| [data-grid-table-virtual.tsx](../resources/js/components/reui/data-grid/data-grid-table-virtual.tsx) | `data-grid/data-grid`, `data-grid/data-grid-table` |
| [data-grid-table.tsx](../resources/js/components/reui/data-grid/data-grid-table.tsx) | `data-grid/data-grid` |
| [data-grid.tsx](../resources/js/components/reui/data-grid/data-grid.tsx) | `data-grid/data-grid-i18n` |

Os imports `@/components/ui/...` também foram verificados contra [resources/js/components/ui/](../resources/js/components/ui/); todos os destinos existem.

## 3. Dependências

Saída de `npm view`:

```text
npm view @tanstack/react-table version
9.3.1

npm view @dnd-kit/sortable version
10.0.0
```

Saída de `npm ls @tanstack/react-table @dnd-kit/core @dnd-kit/sortable @dnd-kit/modifiers @dnd-kit/utilities @tanstack/react-virtual`:

```text
sge@ /var/www/sge
├─┬ @dnd-kit/core@6.3.1
│ └── @dnd-kit/utilities@3.2.2 deduped
├─┬ @dnd-kit/modifiers@9.0.0
│ ├── @dnd-kit/core@6.3.1 deduped
│ └── @dnd-kit/utilities@3.2.2 deduped
├─┬ @dnd-kit/sortable@10.0.0
│ ├── @dnd-kit/core@6.3.1 deduped
│ └── @dnd-kit/utilities@3.2.2 deduped
├── @dnd-kit/utilities@3.2.2
├─┬ @headlessui/react@2.2.10
│ └── @tanstack/react-virtual@3.14.34 deduped
├── @tanstack/react-table@9.3.1
└── @tanstack/react-virtual@3.14.34
```

## 4. Variáveis CSS e tokens

As referências diretas a `--background`, `--border`, `--card`, `--destructive`, `--muted` e `--primary` estão definidas em [app.css](../resources/css/app.css).

Os tokens de cor semânticos usados por classes `bg-*`, `text-*` e `border-*` também estão definidos no tema, exceto:

- `--color-focus` e `--color-focus-foreground`: não encontrados no tema. As classes `bg-focus`, `border-focus` e `text-focus-foreground` aparecem em [badge.tsx](../resources/js/components/reui/badge.tsx).

Outras referências:

- `--color-amber-500` e `--color-green-500` não estão declaradas diretamente em `app.css`; são cores da paleta padrão do Tailwind importado pelo tema.
- `--data-grid-surface` e `--data-grid-scrollbar-size` não têm declaração encontrada em `app.css` nem nos componentes. As referências incluem valores de fallback.
- `--data-grid-fill` e `--data-grid-fill-size` são definidos dinamicamente via `style.setProperty`.
- `--col-…-size` e `--header-…-size` são gerados dinamicamente pelo componente da tabela.
- `--data-grid-card-surface`, `--data-grid-dir` e `--data-grid-overlay-*` são definidos localmente por classes Tailwind.

## 5. Limites da verificação

Não foram executados servidor, build ou lint. Não foram instaladas nem atualizadas dependências e nenhuma página foi alterada.
