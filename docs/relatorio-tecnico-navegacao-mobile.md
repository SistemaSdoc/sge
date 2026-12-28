# Relatório técnico: navegação atual do SGE

**Âmbito:** leitura do código no worktree atual. Este relatório descreve o estado encontrado, incluindo a bottom nav já integrada. Não foram alterados ficheiros durante a análise.

## 1. Origem do menu

### Backend e dados partilhados

Há dois serviços que montam os menus:

- [ServicoMenuLateral.php — tenant](../app/Services/Tenant/Menu/ServicoMenuLateral.php): grupos e itens da área da instituição.
- [SidebarMenuService.php — central](../app/Services/Central/Menu/SidebarMenuService.php): menu da área central.
- [HandleInertiaRequests.php](../app/Http/Middleware/HandleInertiaRequests.php): partilha a prop `sidebar` com as páginas Inertia. Escolhe o serviço conforme `tenancy()->initialized` e usa o guard `tenant` ou `web`.

No tenant, o modelo é separado em [GrupoMenu.php](../app/Services/Tenant/Menu/GrupoMenu.php) e [ItemMenu.php](../app/Services/Tenant/Menu/ItemMenu.php). Os grupos filtram os itens invisíveis e desaparecem se ficarem vazios. Um item tenant é serializado aproximadamente assim:

```json
{
  "key": "dashboard",
  "title": "Dashboard",
  "href": "https://<tenant>/dashboard",
  "icon": "LayoutGrid",
  "disabled": false
}
```

A estrutura completa é um array de grupos:

```json
[
  {
    "label": "Plataforma",
    "items": [
      {
        "key": "dashboard",
        "title": "Dashboard",
        "href": "...",
        "icon": "LayoutGrid",
        "disabled": false
      }
    ]
  }
]
```

**Não há `id`, `label` nem campo de permissão no item.** O identificador chama-se `key`; o nome do item é `title`; `label` pertence ao grupo. A permissão (`can`) existe apenas durante a montagem no PHP e **não é enviada ao frontend**. O serviço central serializa `key`, `title`, `href` e `icon`, sem `disabled`, em [MenuItem.php — central](../app/Services/Central/Menu/MenuItem.php).

### Filtro por permissões e tenant

O serviço tenant cria um `Gate::forUser($user)` e avalia condições por item. Há verificações via Policies/Gates, como `viewAny` de modelos e abilities nomeadas. Os Gates estão registados em [AppServiceProvider.php](../app/Providers/AppServiceProvider.php); funções/roles usam Spatie, por exemplo em [RolePermissionSeeder.php](../database/seeders/Tenant/RolePermissionSeeder.php).

Há também condições explícitas com `hasRole()` / `hasAnyRole()`, verificações de `instituicao_id` e tipo da instituição, e uma whitelist especial para `Secretario do Curso`. O utilizador é carregado com roles e permissões no middleware. O menu serve para **visibilidade da navegação**, não substitui autorização nas rotas/controllers.

A lista de roles tenant semeada está em [RoleSeeder.php](../database/seeders/Tenant/RoleSeeder.php): `SuperAdmin`, `Director`, `Subdirector`, `Secretaria`, `Secretario do Curso`, `Coordenador`, `Professor`, `Aluno`, `Coordenador do Grupo Disciplinar` e `Membro do Grupo Disciplinar`. Os seeders não garantem uma matriz final estática: permissões podem variar por utilizador, tenant e alterações de permissões na aplicação.

### Catálogo do menu tenant

O inventário definido em [ServicoMenuLateral.php — tenant](../app/Services/Tenant/Menu/ServicoMenuLateral.php), agrupado pelo `label`:

| Grupo | Itens definidos |
|---|---|
| Plataforma | Dashboard; Minha Instituição; Meus Cursos; Classes; Turnos; Turmas; Pautas; Grelha Curricular; Minhas Notas; Horários; Grupos PAP / Meu Grupo PAP; Regras de Avaliação; Anos Lectivos; Calendários; Solicitações de Lançamentos; Documentos Escolares |
| Avaliação | Proposta de Provas; Submeter Provas; Planificações |
| Diário de Aulas | As minhas aulas; Sumários; Aulas e Sumários |
| Matrículas | Matrículas |
| Usuários | Usuários; Funções e permissões; Professores; Alunos |
| Gestão de Colégios | Colégios Tutelados |
| Pagamentos | Emolumentos Escolares; Pagamentos |
| Comunicação | Central de Notificações; Avisos |
| Relatórios | Relatórios; Meu Desempenho para Professor; Meu Desempenho para Aluno |

**Itens diretamente condicionados pelo role** — isto não inclui os itens que também dependem de Gates:

| Role | Condições de navegação explícitas no serviço |
|---|---|
| Director | Horários, se `horarios.viewAny`; Aulas e Sumários, se `aula.viewAny`; Relatórios, salvo se o utilizador também tiver role Aluno/Professor |
| Professor | Horários, Submeter Provas e As minhas aulas, cada um sujeito ao respetivo Gate; Meu Desempenho |
| Aluno | Grelha Curricular, Minhas Notas, Horários, Sumários e Meu Desempenho, sujeitos aos Gates aplicáveis; Meu Grupo PAP apenas quando a navegação PAP resolve um grupo |
| Secretaria | Aulas e Sumários se `aula.viewAny`; Relatórios, salvo se também tiver role Aluno/Professor; os restantes dependem dos Gates |
| Secretario do Curso | O serviço restringe o resultado a Dashboard, Meus Cursos, Grupos PAP, Turmas, Pautas, Matrículas e Alunos; cada item continua sujeito às condições/Gates anteriores |
| Subdirector / Coordenador | Aulas e Sumários se `aula.viewAny`; Relatórios, salvo se também tiver role Aluno/Professor; os restantes dependem dos Gates |
| Coordenador ou Membro do Grupo Disciplinar | Relatórios pela regra geral; outros itens dependem dos Gates atribuídos |
| SuperAdmin | O `Gate::before` permite os Gates em geral, mas verificações explícitas como `! isSuperAdmin()` continuam a ocultar alguns itens exclusivos de Aluno/Professor |

A matriz **completa em runtime** não pode ser reduzida só ao nome do role: muitos itens dependem de permissões editáveis, instituição, tenant e relações do utilizador. Por exemplo, `Minha Instituição` depende de instituição e Policy; `Meus Cursos`, de instituição e cursos associados; `Grupos PAP` varia entre a lista e o grupo do aluno. O caso de `Secretario do Curso` é deliberadamente mais restrito pela whitelist.

Na área central, [SidebarMenuService.php — central](../app/Services/Central/Menu/SidebarMenuService.php) define **Gestão de Clientes** (Dashboard, Instituições, Cursos, Anos Lectivos, Disciplinas, Calendários) e **Gestão de Usuários** (Usuários). Os itens estão com `can: true`; não há filtragem por role nesse serviço.

## 2. Frontend

### Sidebar e estado ativo

A sidebar é uma implementação local no padrão **shadcn/ui**, com contexto React e Sheet para mobile em [sidebar.tsx](../resources/js/components/ui/sidebar.tsx). Usa `useIsMobile()` e renderiza a sidebar mobile como `Sheet`; em desktop, é recolhível e aparece a partir de `md`.

[AppSidebar.tsx](../resources/js/components/app-sidebar.tsx) lê `props.sidebar` e passa os grupos a [NavMain.tsx](../resources/js/components/nav-main.tsx), que renderiza links Inertia e ícones Lucide. O estado ativo usa [use-current-url.ts](../resources/js/hooks/use-current-url.ts): por omissão compara o **pathname exato**; existe também uma opção `startsWith`, mas `NavMain` não a ativa. Query strings não fazem parte dessa comparação.

### Bottom nav e “Mais”

A implementação está em [mobile-bottom-nav.jsx](../resources/js/components/navigation/mobile-bottom-nav.jsx):

- Achata os grupos em ordem e seleciona os primeiros **três** itens navegáveis, não desativados e com `href` diferente de `#`.
- O quarto lugar é “Mais”, que abre um `Sheet` inferior.
- O Sheet preserva os grupos recebidos e mostra os itens restantes; itens indisponíveis aparecem desativados.
- A seleção não usa prioridade por role nem preferência pessoal: segue a ordem atual do array recebido.
- No menu PAP, os grupos são construídos especificamente para o grupo atual por [sidebar.jsx — PAP](../resources/js/layouts/pap-group/sidebar.jsx).

Exemplo da seleção atual:

```jsx
const primaryItems = availableItems
  .filter((item) => !item.disabled && item.href && item.href !== '#')
  .slice(0, PRIMARY_ITEM_LIMIT);
```

O estado ativo chama `isCurrentUrl(item.href)`. A bottom nav não tem badge por item; a contagem de notificações pertence ao header.

### Layouts e montagem

O layout normal é [app-sidebar-layout.tsx](../resources/js/layouts/app/app-sidebar-layout.tsx): `AppShell`/`SidebarProvider`, `AppSidebar`, `AppContent` com header e conteúdo, e `MobileBottomNav`. O conteúdo reserva `5rem + safe-area` em mobile.

O header está em [app-sidebar-header.tsx](../resources/js/components/app-sidebar-header.tsx): tem 64 px (`h-16`), breadcrumbs e botão de notificações; o trigger da sidebar está oculto abaixo de `md`. O badge de notificações apresenta `9+` quando excede nove.

O layout PAP está em [pap-group-layout.jsx](../resources/js/layouts/pap-group-layout.jsx), usa [topbar.jsx — PAP](../resources/js/layouts/pap-group/topbar.jsx) e passa os grupos PAP à mesma bottom nav. O trigger da sidebar PAP também está oculto em mobile. A sidebar mobile continua implementada como Sheet, mas o trigger visual não está disponível nesse breakpoint.

## 3. Tokens e estilo

### Tailwind, tipografia e breakpoints

- A versão resolvida no lockfile é **Tailwind CSS 4.3.4**; o projeto integra Tailwind pelo plugin Vite. Ver [package.json](../package.json), [package-lock.json](../package-lock.json) e [vite.config.ts](../vite.config.ts).
- A configuração de tema está em [app.css](../resources/css/app.css), com `@import "tailwindcss"` e `@theme`. Não encontrei `tailwind.config.*` nem definições `--breakpoint-*`; aplicam-se os breakpoints padrão Tailwind.
- Não há tamanho global de fonte definido no CSS base; o root mantém o tamanho padrão do browser. `html` aplica `font-mono`, mapeado no tema para Roboto.
- O hook [use-mobile.ts](../resources/js/hooks/use-mobile.ts) define mobile como largura inferior a 768 px. O `md` padrão do Tailwind também começa em 48 rem / 768 px.

### Classes relevantes

Bottom nav em [mobile-bottom-nav.jsx](../resources/js/components/navigation/mobile-bottom-nav.jsx): barra fixa, quatro colunas, `min-h-[5rem]`, `text-[11px]`, ícones `size-5` e fundo/ícone ativos com `bg-muted` / `text-secondary`. O rótulo mantém `text-foreground`. Há `env(safe-area-inset-*)` na barra.

```jsx
<div className="... grid min-h-[5rem] ... grid-cols-4 ...">
  ...
  <NavigationItemIcon className="size-5 ..." />
  <span className="... text-center leading-[13px]">...</span>
</div>
```

Header normal em [app-sidebar-header.tsx](../resources/js/components/app-sidebar-header.tsx): `h-16`, `px-4`, `gap-2`; o ícone de notificação é `size-5`.

Os cartões de métricas do Director usam [metricas/index.jsx](../resources/js/pages/tenant/dashboards/director/components/metricas/index.jsx) e [metricas/item.jsx](../resources/js/pages/tenant/dashboards/director/components/metricas/item.jsx): grelha `grid-cols-1 md:grid-cols-2 lg:grid-cols-4`, cartão com `p-4`, label `text-xs`, valor `text-2xl`. A barra KPI central em [kpi-strip.jsx](../resources/js/pages/central/dashboard/components/kpi-strip.jsx) usa `grid-cols-2 md:grid-cols-3 xl:grid-cols-5`, item `p-4`, label `text-xs` e valor `text-3xl`.

O cartão partilhado está em [card.tsx](../resources/js/components/ui/card.tsx): base `text-xs/relaxed`, título `text-sm`, descrição `text-xs/relaxed`; header/conteúdo usam `px-4`. O painel está em [dashboard-panel.jsx](../resources/js/components/dashboard-panel.jsx).

### Ícones e safe area

A biblioteca é `lucide-react`; os nomes vindos do backend são resolvidos por [icon-registry.ts](../resources/js/lib/icon-registry.ts). A bottom nav usa ícones de 20 px (`size-5`).

Há suporte CSS a safe area na bottom nav e padding inferior dos dois layouts. Porém, [app.blade.php](../resources/views/app.blade.php) declara `width=device-width, initial-scale=1`, **sem** `viewport-fit=cover`. O suporte aos insets está no código; a configuração do viewport pode limitar o comportamento esperado em alguns dispositivos iOS.

## 4. Restrições e riscos para o redesign

- **Rotas dinâmicas:** `Grupos PAP` pode apontar para a lista ou para o grupo atual do aluno, conforme [GrupoPapNavigationService.php](../app/Services/Tenant/GrupoPap/GrupoPapNavigationService.php). `Minha Instituição` e `Meus Cursos` também incorporam o ID da instituição. Os links já chegam como URLs geradas no servidor.
- **Grupos:** os grupos servem para organizar a sidebar e são reutilizados por “Mais”. Não há submenus aninhados nem grupos colapsáveis no menu atual.
- **Badges:** não há badge nos itens de menu. A contagem `naoLidas` está no header; redesenhar apenas a nav não a transfere automaticamente.
- **Dependência do contexto da sidebar:** [NavUser.tsx](../resources/js/components/nav-user.tsx) chama `useSidebar()`. O layout precisa manter `AppShell`/`SidebarProvider`; o footer de “Mais” também monta `NavUser`.
- **Mobile:** o componente Sidebar troca para Sheet abaixo de 768 px, mas o trigger está oculto nesse breakpoint. O redesign deve manter acesso à conta e a qualquer ação hoje disponível pelo menu lateral.
- **Ativo:** a comparação do URL é exata por padrão. Rotas-filhas podem não marcar o item-pai como ativo, a menos que se use explicitamente a opção `startsWith`.
- **Prioridade:** não existe campo de prioridade mobile no item; o corte dos três primeiros pode expor uma ordem pouco relevante para alguns perfis.
- **Permissões:** a prop é filtrada no servidor; não convém recriar filtros de roles/permissões no cliente.

## 5. Fluxo e pontos de extensão

```text
ServicoMenuLateral (tenant) ou SidebarMenuService (central)
  -> avalia can/Gate, roles e contexto de tenant
  -> GrupoMenu (tenant) ou MenuGroup (central) filtra itens e grupos vazios
  -> HandleInertiaRequests partilha props.sidebar
  -> AppSidebar / NavMain renderiza a sidebar
  -> MobileBottomNav escolhe 3 links e usa o resto em “Mais”
```

**Prioridade mobile:** o campo opcional pertence a `ItemMenu` (tenant) e `MenuItem` (central), com serialização `toArray()`. O servidor já conhece roles, permissões e tenant; pode decidir a prioridade sem enviar lógica de autorização ao frontend. Depois, o frontend ordena apenas itens já autorizados, mantendo uma ordenação estável.

**Agrupamento de “Mais”:** os campos `GrupoMenu.label` (tenant) e `MenuGroup.label` (central) já cumprem esse papel e a bottom nav preserva os grupos. Só acrescentaria outro campo se “Mais” precisar de agrupamento diferente da sidebar; nesse caso, convém definir esse contrato no backend, não inferi-lo a partir de labels no cliente.
