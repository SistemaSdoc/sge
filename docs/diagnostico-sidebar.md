# Diagnóstico da navegação lateral

**Âmbito:** leitura do código no worktree atual. O relatório descreve o estado encontrado; não foram alterados ficheiros de implementação.

## 1. Origem dos dados da sidebar

A prop `sidebar` é partilhada por [`HandleInertiaRequests::share`](../app/Http/Middleware/HandleInertiaRequests.php). É uma prop lazy e escolhe o construtor conforme o contexto:

- Tenant: [`ServicoMenuLateral::build`](../app/Services/Tenant/Menu/ServicoMenuLateral.php).
- Central: [`SidebarMenuService::build`](../app/Services/Central/Menu/SidebarMenuService.php).

Estrutura enviada, sem conteúdo:

```ts
NavGroup[] = {
  id: string;
  label: string;
  items: {
    key: string;
    title: string;
    href: string;
    icon: string;
    disabled?: boolean;
    mobile_priority?: number;
    short_title?: string;
  }[];
}[]
```

Os itens são filtrados por permissões; no tenant também há filtro específico para Secretário do Curso e prioridades para navegação móvel. O backend central não serializa `disabled`; o tenant serializa-o.

Cada grupo recebe um identificador fixo, independente do título apresentado.

**Limite:** os grupos e itens concretos dependem do utilizador autenticado, dos papéis, dos Gates e, em alguns casos, da instituição.

## 2. Forma atual dos grupos

O grupo tem `id`, `label` e `items`; não tem `key`. Isto está definido nos serializadores [`GrupoMenu::toArray`](../app/Services/Tenant/Menu/GrupoMenu.php) e [`MenuGroup::toArray`](../app/Services/Central/Menu/MenuGroup.php).

Cada item tem `key`, `title`, `href` e `icon`. O tenant acrescenta `disabled` sempre como booleano; `mobile_priority` e `short_title` são opcionais. Não há `isActive` nos dados enviados pelo backend.

Os IDs tenant são `plataforma`, `avaliacao`, `diario_aulas`, `matriculas`, `gestao_utilizadores`, `gestao_colegios`, `pagamentos`, `comunicacao` e `relatorios`. Os IDs centrais são `gestao_clientes` e `gestao_utilizadores`.

**Diferença:** os tipos TypeScript aceitam mais do que o backend envia (`isActive` e `icon` opcional).

**Limite:** itens ocultados por permissões não aparecem na resposta.

## 3. Tipos em TypeScript

As definições estão em [`navigation.ts`](../resources/js/types/navigation.ts):

```ts
export type NavItem = {
  key: string;
  title: string;
  href: NonNullable<InertiaLinkProps['href']>;
  icon?: string;
  isActive?: boolean;
  disabled?: boolean;
  mobile_priority?: number | null;
  short_title?: string | null;
};

export type NavGroup = {
  label: string;
  items: NavItem[];
};

export interface LocalNavItem {
  title: string;
  href: string;
  icon?: LucideIcon;
}
```

A prop partilhada `sidebar` está tipada como `NavGroup[]` em [`global.d.ts`](../resources/js/types/global.d.ts).

**Diferença:** `LocalNavItem` usa um componente Lucide como ícone; `NavItem` usa o nome do ícone em string.

**Limite:** nenhum; estas definições estão explícitas no código.

## 4. Componentes envolvidos

Na layout principal, [`AppLayout`](../resources/js/layouts/app/index.tsx) monta [`AppSidebar`](../resources/js/components/navigation/desktop/app-sidebar/index.tsx). O `AppSidebar` renderiza [`NavMain`](../resources/js/components/nav-main.tsx) no conteúdo e, como elementos separados no rodapé, [`NavFooter`](../resources/js/components/nav-footer.tsx) e [`NavUser`](../resources/js/components/nav-user.tsx). `NavMain` usa `group.id` como chave React e continua a apresentar `group.label` como título.

**Portanto, não é uma cadeia sequencial** `AppSidebar → NavMain → NavFooter → NavUser`: `NavMain`, `NavFooter` e `NavUser` são irmãos dentro da sidebar. A lista de itens de `NavFooter` está atualmente vazia.

Outras superfícies de navegação encontradas:

- Header da sidebar, incluindo o sino: [`app-sidebar-header`](../resources/js/components/navigation/desktop/app-sidebar-header/index.tsx).
- Sidebar e topbar próprias para PAP: [`pap-group-sidebar`](../resources/js/components/navigation/desktop/pap-group-sidebar/index.tsx) e [`pap-group-topbar`](../resources/js/components/navigation/desktop/pap-group-topbar/index.tsx).
- Navegação mobile: [`mobile-bottom-nav`](../resources/js/components/navigation/mobile/mobile-bottom-nav/index.jsx) e o respetivo drawer/menu.
- Existe ainda [`app-header.tsx`](../resources/js/components/app-header.tsx), uma navegação de header diferente.

**Diferença:** há mais do que uma implementação de navegação; a layout PAP usa componentes próprios.

Na navegação PAP, [`pap-group-sidebar`](../resources/js/components/navigation/desktop/pap-group-sidebar/index.tsx) constrói um grupo frontend com ID estável `grupo_pap`. No mobile, [`mobile-navigation.ts`](../resources/js/lib/mobile-navigation.ts) transporta o `label` para as secções do drawer; [`navigation-list`](../resources/js/components/navigation/mobile/menu-drawer/navigation-list/index.jsx) continua a usar `section.label` como chave quando a secção tem rótulo. Estes usos de `label` não foram alterados.

**Limite:** não foi confirmado visualmente em que páginas cada variante é apresentada.

## 5. Ícones

Os itens do backend enviam nomes em string, por exemplo, para `icon`. [`resolveIcon`](../resources/js/lib/icon-registry.ts) procura o nome no `iconRegistry`, que associa strings a componentes Lucide.

Se o nome não estiver registado, lança erro em desenvolvimento; fora desse modo usa `CircleDashed` como fallback. Para itens locais, como o rodapé, o tipo aceita diretamente `LucideIcon`.

**Diferença:** os ícones da sidebar principal não são componentes enviados pelo servidor: são strings resolvidas no frontend.

**Limite:** não foi verificado individualmente se todos os nomes condicionais de todos os perfis estão no registo.

## 6. Estado atual dos grupos

Não foi encontrado estado de expansão/colapso **por grupo** em `NavMain`; não usa `Collapsible`, `localStorage` ou Zustand para isso.

Existe estado para a sidebar inteira: [`SidebarProvider`](../resources/js/components/ui/sidebar.tsx) controla `expanded`/`collapsed` e persiste em cookie `sidebar_state`. O middleware lê esse cookie e fornece `sidebarOpen`; [`AppShell`](../resources/js/components/app-shell.tsx) usa-o como `defaultOpen`.

A navegação mobile tem estado local para abrir/fechar o drawer em [`use-mobile-nav-state.js`](../resources/js/components/navigation/mobile/mobile-bottom-nav/use-mobile-nav-state.js), não para colapsar grupos.

**Diferença:** a persistência existente é para a sidebar global, não para grupos individuais.

**Limite:** não foi verificada a persistência do drawer mobile entre carregamentos; o estado observado é local ao componente.

## 7. Rotas da sidebar

Os destinos declarados nos construtores foram comparados com `php artisan route:list --except-vendor`. **Não foram encontrados destinos de sidebar sem rota correspondente.** As entradas são condicionais; a lista abaixo cobre os destinos configurados, não garante que todos apareçam para cada utilizador.

### Central

Todos os destinos estão registados e definidos em [`SidebarMenuService`](../app/Services/Central/Menu/SidebarMenuService.php):

- `/dashboard`
- `/dashboard/tenants`
- `/dashboard/cursos`
- `/dashboard/anos-lectivos`
- `/dashboard/disciplinas`
- `/dashboard/calendario-anual`
- `/dashboard/users`

### Tenant

Todos os destinos estão registados:

- [`GrupoMenuPlataforma`](../app/Services/Tenant/Menu/Grupos/GrupoMenuPlataforma.php): `/dashboard`, `/dashboard/instituicoes/{instituicao}`, `/dashboard/instituicoes/{instituicao}/cursos-tutelados`, `/dashboard/classes`, `/dashboard/turnos`, `/dashboard/turmas`, `/dashboard/pautas`, `/dashboard/grelha-curricular`, `/dashboard/minhas-notas`, `/dashboard/horarios`, `/dashboard/pap`, `/dashboard/pap/grupos/{grupoPap}`, `/dashboard/regras-avaliacao`, `/dashboard/calendarios-anuais`, `/dashboard/pautas/solicitacoes`, `/dashboard/documentos`.
- [`GrupoMenuAvaliacao`](../app/Services/Tenant/Menu/Grupos/GrupoMenuAvaliacao.php): `/dashboard/diretor/prazos`, `/dashboard/professor/provas`, `/dashboard/planificacoes`, `/dashboard/calendario-provas`.
- [`GrupoMenuDiarioAulas`](../app/Services/Tenant/Menu/Grupos/GrupoMenuDiarioAulas.php): `/dashboard/professor/aulas`, `/dashboard/aulas` (dois itens apontam para esta última).
- [`GrupoMenuMatriculas`](../app/Services/Tenant/Menu/Grupos/GrupoMenuMatriculas.php): `/dashboard/inscricoes`.
- [`GrupoMenuGestaoUtilizadores`](../app/Services/Tenant/Menu/Grupos/GrupoMenuGestaoUtilizadores.php): `/dashboard/users`, `/dashboard/roles`, `/dashboard/professores`, `/dashboard/alunos`.
- [`GrupoMenuGestaoColegios`](../app/Services/Tenant/Menu/Grupos/GrupoMenuGestaoColegios.php): `/dashboard/colegios`.
- [`GrupoMenuPagamentos`](../app/Services/Tenant/Menu/Grupos/GrupoMenuPagamentos.php): `/dashboard/itens-pagaveis`, `/dashboard/pagamentos`.
- [`GrupoMenuComunicacao`](../app/Services/Tenant/Menu/Grupos/GrupoMenuComunicacao.php): `/dashboard/notificacoes`, `/dashboard/avisos`.
- [`GrupoMenuRelatorios`](../app/Services/Tenant/Menu/Grupos/GrupoMenuRelatorios.php): `/dashboard/relatorios`, `/dashboard/professor/desempenho`, `/dashboard/aluno/desempenho`.

**Exceção de dados, não de rota:** os itens institucionais usam `#` como fallback se não houver `instituicao_id`; pelas condições de visibilidade observadas, ficam ocultos nesse caso. O destino PAP de um aluno pode ser o índice `/dashboard/pap` ou uma rota de grupo específico.

**Limite:** `route:list` confirma a existência das rotas, não que todas sejam acessíveis ou apareçam para cada papel.

## 8. Central de Notificações

A página tenant está em `GET /dashboard/notificacoes`, com nome `tenant.dashboard.notificacoes.index`; o controller renderiza `tenant/notificacoes/index` ([`NotificacaoController`](../app/Http/Controllers/Tenant/NotificacaoController.php), [`routes/tenant.php`](../routes/tenant.php)).

O sino em [`AppSidebarHeader`](../resources/js/components/navigation/desktop/app-sidebar-header/index.tsx) **não é um link**: é um botão que abre `NotificacoesDrawer`. O [`PapGroupTopbar`](../resources/js/components/navigation/desktop/pap-group-topbar/index.tsx) também abre esse drawer. O endpoint do sino para carregar notificações é `/dashboard/notificacoes/sino`. Dentro do drawer, “Abrir central de notificações” liga à página quando não há notificações por ler.

**Diferença:** o clique no sino abre o drawer, não navega diretamente para a página.

**Limite:** as rotas da página e do sino foram verificadas na lista de rotas; o fluxo não foi testado no browser.

## 9. Estrutura de pastas relevante

Árvore de diretórios até ao segundo nível:

```text
resources/js/
├── components/                 existe
│   ├── desempenho/             existe
│   ├── desempenho-aluno/       existe
│   ├── icons/                  existe
│   ├── navigation/             existe
│   │   ├── desktop/            existe
│   │   └── mobile/             existe
│   ├── relatorio/              existe
│   └── ui/                     existe
├── hooks/                      existe; sem subdiretórios
├── lib/                        existe; sem subdiretórios
├── types/                      existe
│   └── models/                 existe
└── stores/                     existe; sem subdiretórios
```

**Diferença:** não foram encontrados subdiretórios em `hooks/`, `lib/` ou `stores/`; `types/` tem `models/` nesse nível.

**Limite:** a árvore lista diretórios, não todos os ficheiros.

## 10. Resultado da adição de IDs estáveis

Os grupos tenant e central agora incluem `id` no array serializado. Os IDs são constantes nos construtores dos grupos tenant e em `SidebarMenuService` na área central. `NavGroup` exige `id: string`, e `NavMain` usa `group.id` como chave React, mantendo `group.label` como texto apresentado.

A sidebar de PAP também constrói um `NavGroup`; foi-lhe atribuído o ID fixo `grupo_pap`. A navegação mobile continua a receber `groups` e a consumir `items` e `label`; não depende do novo `id`, pelo que a sua lógica e os itens apresentados não foram alterados.

### Verificações

- Pint, ESLint nos ficheiros TypeScript alterados e `git diff --check` passaram.
- Os testes específicos de serialização dos IDs e de ordem dos grupos tenant passaram.
- O ficheiro de testes afetado executou 12 testes: 11 passaram e um falhou na expectativa preexistente de `mobile_priority` para `relatorios`. O teste escolhe a precedência do papel Director, cujo mapa atual não atribui essa prioridade. A falha não está nas alterações de IDs.
- `npm run types:check` não inicia a análise: o `tsconfig.json` define `ignoreDeprecations: "6.0"`, mas o compilador instalado é TypeScript 5.9.3. Com essa opção substituída apenas na linha de comando, o typecheck reporta erros em ficheiros não alterados; não reportou erros nos ficheiros TypeScript alterados.
- Não foi feito teste visual no browser; por isso, a ausência de warnings no console não foi confirmada em runtime. Os IDs definidos são distintos dentro de cada menu e a ordem tenant foi verificada no teste referido acima.

### Ficheiros alterados para esta implementação

**Backend e documentação do menu:**

- [MenuGroup.php](../app/Services/Central/Menu/MenuGroup.php)
- [SidebarMenuService.php](../app/Services/Central/Menu/SidebarMenuService.php)
- [README.md do menu central](../app/Services/Central/Menu/README.md)
- [GrupoMenu.php](../app/Services/Tenant/Menu/GrupoMenu.php)
- [ServicoMenuLateral.php](../app/Services/Tenant/Menu/ServicoMenuLateral.php)
- [AtribuidorPrioridadesMenuMovel.php](../app/Services/Tenant/Menu/Filtros/AtribuidorPrioridadesMenuMovel.php)
- [FiltroSecretarioCurso.php](../app/Services/Tenant/Menu/Filtros/FiltroSecretarioCurso.php)
- [GrupoMenuAvaliacao.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuAvaliacao.php)
- [GrupoMenuComunicacao.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuComunicacao.php)
- [GrupoMenuDiarioAulas.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuDiarioAulas.php)
- [GrupoMenuGestaoColegios.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuGestaoColegios.php)
- [GrupoMenuGestaoUtilizadores.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuGestaoUtilizadores.php)
- [GrupoMenuMatriculas.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuMatriculas.php)
- [GrupoMenuPagamentos.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuPagamentos.php)
- [GrupoMenuPlataforma.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuPlataforma.php)
- [GrupoMenuRelatorios.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuRelatorios.php)

**Frontend e testes:**

- [navigation.ts](../resources/js/types/navigation.ts)
- [nav-main.tsx](../resources/js/components/nav-main.tsx)
- [pap-group-sidebar](../resources/js/components/navigation/desktop/pap-group-sidebar/index.tsx)
- [ServicoMenuLateralTest.php](../tests/Unit/Tenant/Menu/ServicoMenuLateralTest.php)

## 11. Reagrupamento da navegação tenant por tarefa

### Implementação

O menu tenant mantém os construtores e as condições de visibilidade existentes. Depois de serializar os itens visíveis, [`ServicoMenuLateral`](../app/Services/Tenant/Menu/ServicoMenuLateral.php) classifica cada href pelo respetivo caminho e cria os sete grupos na ordem pedida. Os caminhos na configuração são critérios de classificação; **não são atribuídos como hrefs**. Os itens continuam a receber os destinos atuais de `action([...])` ou `route(...)` — por exemplo, a [chamada atual a `action([PrazoProvaController::class, 'index'])`](../app/Services/Tenant/Menu/Grupos/GrupoMenuAvaliacao.php:34) mantém-se.

O fluxo é: visibilidade dos itens → reagrupamento por href → filtro do Secretário do Curso → prioridades mobile. Os grupos vazios são omitidos. Se um novo item visível não corresponder a nenhum destino configurado, o serviço lança uma `LogicException` com a key e o href, em vez de o descartar silenciosamente.

As keys, os ícones, `disabled`, `mobile_priority` e `short_title` foram mantidos. Foram alterados apenas os títulos indicados na tabela e a atribuição/ordem dos grupos. Os IDs finais são `inicio`, `academico`, `avaliacao`, `pessoas`, `instituicao`, `documentos` e `comunicacao`. Os antigos IDs de agrupamento deixaram de estar nas classes de origem; `avaliacao` e `comunicacao` continuam como IDs finais.

### Grupos e itens finais

Os caminhos abaixo identificam os hrefs gerados pelos construtores; os valores efetivos continuam a ser produzidos pelas chamadas existentes a `action()`/`route()`. `/dashboard/aulas` mantém os dois itens atuais.

| Grupo | Itens, pela ordem |
|---|---|
| **Início** (`inicio`) | Hoje — `/dashboard` |
| **Académico** (`academico`) | Meus Cursos — `/dashboard/instituicoes/{instituicao}/cursos-tutelados`; Turmas — `/dashboard/turmas`; Matrículas — `/dashboard/inscricoes`; Horários — `/dashboard/horarios`; Grelha Curricular — `/dashboard/grelha-curricular`; Planificações — `/dashboard/planificacoes`; Aulas e Sumários — `/dashboard/professor/aulas`; Aulas e Sumários — `/dashboard/aulas` (`sumarios-aluno`); Aulas e Sumários — `/dashboard/aulas` (`aulas-direcao`) |
| **Avaliação** (`avaliacao`) | Pautas — `/dashboard/pautas`; Solicitações de Lançamentos — `/dashboard/pautas/solicitacoes`; Propostas de Provas — `/dashboard/professor/provas`; Calendário de Provas — `/dashboard/calendario-provas`; Regras de Avaliação — `/dashboard/regras-avaliacao`; Proposta de Provas — `/dashboard/diretor/prazos` (título atual mantido); Grupos PAP — `/dashboard/pap`; Meu Grupo PAP — `/dashboard/pap/grupos/{grupoPap}` (título atual mantido); Minhas Notas — `/dashboard/minhas-notas` |
| **Pessoas** (`pessoas`) | Alunos — `/dashboard/alunos`; Professores — `/dashboard/professores`; Usuários — `/dashboard/users`; Funções e permissões — `/dashboard/roles` |
| **Instituição** (`instituicao`) | Minha Instituição — `/dashboard/instituicoes/{instituicao}`; Colégios Tutelados — `/dashboard/colegios`; Classes — `/dashboard/classes`; Turnos — `/dashboard/turnos`; Calendários — `/dashboard/calendarios-anuais`; Anos Lectivos — `/dashboard/anos-lectivos` |
| **Documentos e Finanças** (`documentos`) | Documentos Escolares — `/dashboard/documentos`; Emolumentos Escolares — `/dashboard/itens-pagaveis`; Pagamentos — `/dashboard/pagamentos`; Relatórios — `/dashboard/relatorios`; Meu Desempenho — `/dashboard/professor/desempenho`; Meu Desempenho — `/dashboard/aluno/desempenho` |
| **Comunicação** (`comunicacao`) | Central de Notificações — `/dashboard/notificacoes`; Avisos — `/dashboard/avisos` |

### Pré-validação e impacto

- `php artisan route:list` confirmou todos os destinos pedidos; **não falta nenhuma rota**.
- Os 36 itens do inventário prévio foram atribuídos aos grupos finais. `/dashboard/aulas` está em dois itens diferentes, `sumarios-aluno` e `aulas-direcao`; ambos foram mantidos em Académico. Não foi encontrada outra duplicação de href nem item sem grupo final.
- O drawer mobile continua a receber `groups` e a escolher os quatro itens principais com base em `mobile_priority`. O restante conteúdo conserva as novas secções por grupo quando há mais de oito itens no drawer; com oito ou menos, é apresentado numa secção plana. Grupos sem itens são filtrados antes e durante a construção das secções, pelo que não são apresentadas secções vazias.
- A ordem reorganizada também é a ordem-base para itens mobile sem prioridade. As prioridades e os `short_title` não foram alterados. Não houve alterações ao frontend mobile, à Central ou à sidebar PAP.
- A verificação visual no browser/console não foi executada; a ordem dos sete IDs e a duplicação intencional de href foram verificadas por teste.

### Ficheiros alterados nesta tarefa

- [ServicoMenuLateral.php](../app/Services/Tenant/Menu/ServicoMenuLateral.php)
- [GrupoMenu.php](../app/Services/Tenant/Menu/GrupoMenu.php)
- [CatalogoMenuInstituicao.php](../app/Services/Tenant/Menu/CatalogoMenuInstituicao.php)
- [GrupoMenuPlataforma.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuPlataforma.php)
- [GrupoMenuAvaliacao.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuAvaliacao.php)
- [GrupoMenuDiarioAulas.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuDiarioAulas.php)
- [GrupoMenuMatriculas.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuMatriculas.php)
- [GrupoMenuGestaoUtilizadores.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuGestaoUtilizadores.php)
- [GrupoMenuGestaoColegios.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuGestaoColegios.php)
- [GrupoMenuPagamentos.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuPagamentos.php)
- [GrupoMenuComunicacao.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuComunicacao.php)
- [GrupoMenuRelatorios.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuRelatorios.php)

Nos construtores acima foram removidas as constantes/argumentos de ID dos grupos de origem.
- [ServicoMenuLateralTest.php](../tests/Unit/Tenant/Menu/ServicoMenuLateralTest.php)
- Este relatório.

### Verificações

- O teste novo de reagrupamento passou: 1 teste, 17 assertions.
- O ficheiro `ServicoMenuLateralTest.php` executou 13 testes: 12 passaram e falhou `uses the first matching role in the mobile priority precedence`, na expectativa de `mobile_priority` para `relatorios`. Esta é a falha preexistente indicada para não corrigir; o mapa do papel Director não atribui essa prioridade.
- Pint passou. `git diff --check` nos ficheiros PHP desta tarefa passou. O `git diff --check` global continua a apontar whitespace preexistente e não relacionado em [`create.jsx`](../resources/js/pages/central/tenants/create.jsx); o ficheiro não foi alterado nesta tarefa.

## 12. Grupos colapsáveis na sidebar (frontend)

### Implementação

[`NavMain`](../resources/js/components/nav-main.tsx) mantém `group.id` como chave React. Nos grupos colapsáveis, `SidebarMenuButton` é o `CollapsibleTrigger` (`asChild`) e é irmão do `CollapsibleContent`; a lista de itens não está dentro do botão nem de um `SidebarMenuItem` do trigger. O conteúdo é um `SidebarMenu` plano, sem `SidebarMenuSub` e sem Collapsible por item. O trigger mostra o ícone do primeiro item do grupo e o chevron; as linhas dos itens não mostram ícones e usam padding horizontal zero para ficarem alinhadas à esquerda, como na referência. O grupo `inicio` é uma ligação simples, sem chevron nem colapso.

O estado fica em [`nav-group-store.ts`](../resources/js/stores/nav-group-store.ts): `openGroups` e `toggle`, com persistência `sidebar-groups`, versão 1, parcial apenas com `openGroups`. Grupo sem entrada inicia aberto. O grupo que contém a rota atual permanece aberto através da condição `isGroupActive || (openGroups[group.id] ?? true)`.

### Dependências e componentes verificados

- Zustand está instalado na versão `5.0.16`; já existiam stores com `create` em `resources/js/stores/`, mas não uma store persistida.
- shadcn está instalado na versão `4.23.0`; o wrapper [collapsible.tsx](../resources/js/components/ui/collapsible.tsx) já existia e não foi instalado.
- `SidebarGroupLabel` aceita `asChild` (`sidebar.tsx`), mas não é usado como trigger na versão corrigida.
- Radix Collapsible instalado: `@radix-ui/react-collapsible` `1.2.1`.
- Não foram alterados backend, Central, sidebar PAP ou menu mobile.

### `font-bold` preservado

Em [nav-main.tsx](../resources/js/components/nav-main.tsx), ficaram intactos:

- o `font-bold` do título de um item desativado;
- `hover:[&_span]:font-bold` no link;
- o `font-bold` condicional ao item ativo;
- o `font-bold` incondicional no mesmo título.

O último torna o condicional redundante; não foi alterado nesta tarefa.

### Validação

Por pedido do utilizador, não executei comandos de lint, build, type-check ou browser após a correção estrutural para usar `SidebarMenuButton`. A validação dessa revisão final fica pendente de autorização.
