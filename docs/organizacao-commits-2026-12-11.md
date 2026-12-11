# Preparação de commits por tarefa

Relatório do estado observado em 11-12-2026. Não foram feitos commits.

## Branch

- Criada `wip/organizacao-2026-12-11` no HEAD `d872e2b7befe789d4f473642045be4cca70858de`.
- O branch de trabalho atual continua `pre-deploy`.

## A_navegacao_sidebar — 17 ficheiros

- `D` `resources/js/components/nav-footer.tsx`
- `D` `resources/js/components/nav-main.tsx`
- `D` `resources/js/components/nav-user.tsx`
- `M` [app-sidebar/index.tsx](../resources/js/components/navigation/desktop/app-sidebar/index.tsx)
- `M` [pap-group-sidebar/index.tsx](../resources/js/components/navigation/desktop/pap-group-sidebar/index.tsx)
- `M` [drawer-header/index.jsx](../resources/js/components/navigation/mobile/menu-drawer/drawer-header/index.jsx)
- `M` [navigation.ts](../resources/js/types/navigation.ts)
- `??` [footer/index.tsx](../resources/js/components/navigation/desktop/app-sidebar/footer/index.tsx)
- `??` [footer/user-card.tsx](../resources/js/components/navigation/desktop/app-sidebar/footer/user-card.tsx)
- `??` [nav-main/collapsed-group.tsx](../resources/js/components/navigation/desktop/app-sidebar/nav-main/collapsed-group.tsx)
- `??` [nav-main/expanded-group.tsx](../resources/js/components/navigation/desktop/app-sidebar/nav-main/expanded-group.tsx)
- `??` [nav-main/group-icon.tsx](../resources/js/components/navigation/desktop/app-sidebar/nav-main/group-icon.tsx)
- `??` [nav-main/home-item.tsx](../resources/js/components/navigation/desktop/app-sidebar/nav-main/home-item.tsx)
- `??` [nav-main/index.tsx](../resources/js/components/navigation/desktop/app-sidebar/nav-main/index.tsx)
- `??` [shared/nav-main/index.tsx](../resources/js/components/navigation/shared/nav-main/index.tsx)
- `??` [shared/nav-user/index.tsx](../resources/js/components/navigation/shared/nav-user/index.tsx)
- `??` [nav-group-store.ts](../resources/js/stores/nav-group-store.ts)

## B_header_command_palette — 16 ficheiros

- `M` [app-sidebar-header/index.tsx](../resources/js/components/navigation/desktop/app-sidebar-header/index.tsx)
- `M` [button.tsx](../resources/js/components/ui/button.tsx)
- `M` [command.tsx](../resources/js/components/ui/command.tsx)
- `M` [dialog.tsx](../resources/js/components/ui/dialog.tsx)
- `M` [input-group.tsx](../resources/js/components/ui/input-group.tsx)
- `M` [input.tsx](../resources/js/components/ui/input.tsx)
- `M` [textarea.tsx](../resources/js/components/ui/textarea.tsx)
- `??` [desktop-trigger.tsx](../resources/js/components/navigation/command-palette/desktop-trigger.tsx)
- `??` [command-palette/dialog.tsx](../resources/js/components/navigation/command-palette/dialog.tsx)
- `??` [command-palette/index.ts](../resources/js/components/navigation/command-palette/index.ts)
- `??` [mobile-trigger.tsx](../resources/js/components/navigation/command-palette/mobile-trigger.tsx)
- `??` [navigation-item.tsx](../resources/js/components/navigation/command-palette/navigation-item.tsx)
- `??` [profile-action.tsx](../resources/js/components/navigation/command-palette/profile-action.tsx)
- `??` [header-leading.tsx](../resources/js/components/navigation/desktop/app-sidebar-header/header-leading.tsx)
- `??` [notifications-button.tsx](../resources/js/components/navigation/desktop/app-sidebar-header/notifications-button.tsx)
- `??` [user-menu.tsx](../resources/js/components/navigation/desktop/app-sidebar-header/user-menu.tsx)

## C_menu_tenant — 24 ficheiros

- `M` [MenuGroup.php](../app/Services/Central/Menu/MenuGroup.php)
- `M` [README.md](../app/Services/Central/Menu/README.md)
- `M` [SidebarMenuService.php](../app/Services/Central/Menu/SidebarMenuService.php)
- `M` [CatalogoMenuInstituicao.php](../app/Services/Tenant/Menu/CatalogoMenuInstituicao.php)
- `M` [AtribuidorPrioridadesMenuMovel.php](../app/Services/Tenant/Menu/Filtros/AtribuidorPrioridadesMenuMovel.php)
- `M` [FiltroSecretarioCurso.php](../app/Services/Tenant/Menu/Filtros/FiltroSecretarioCurso.php)
- `M` [GrupoMenu.php](../app/Services/Tenant/Menu/GrupoMenu.php)
- `M` [GrupoMenuAvaliacao.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuAvaliacao.php)
- `M` [GrupoMenuComunicacao.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuComunicacao.php)
- `D` `app/Services/Tenant/Menu/Grupos/GrupoMenuDiarioAulas.php`
- `D` `app/Services/Tenant/Menu/Grupos/GrupoMenuGestaoColegios.php`
- `D` `app/Services/Tenant/Menu/Grupos/GrupoMenuGestaoUtilizadores.php`
- `D` `app/Services/Tenant/Menu/Grupos/GrupoMenuMatriculas.php`
- `D` `app/Services/Tenant/Menu/Grupos/GrupoMenuPagamentos.php`
- `D` `app/Services/Tenant/Menu/Grupos/GrupoMenuPlataforma.php`
- `D` `app/Services/Tenant/Menu/Grupos/GrupoMenuRelatorios.php`
- `M` [ServicoMenuLateral.php](../app/Services/Tenant/Menu/ServicoMenuLateral.php)
- `M` [ServicoMenuLateralTest.php](../tests/Unit/Tenant/Menu/ServicoMenuLateralTest.php)
- `??` [GrupoMenuAcademico.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuAcademico.php)
- `??` [GrupoMenuDocumentosFinancas.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuDocumentosFinancas.php)
- `??` [GrupoMenuInicio.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuInicio.php)
- `??` [GrupoMenuInstituicao.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuInstituicao.php)
- `??` [GrupoMenuPap.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuPap.php)
- `??` [GrupoMenuPessoas.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuPessoas.php)

## D_filas_pap — 20 ficheiros

Critério aplicado: ficheiros alterados em `app/` ou `routes/` cujo nome ou conteúdo contém `Fila` ou `pap`, sem distinguir maiúsculas de minúsculas.

- `M` [README.md](../app/Services/Central/Menu/README.md)
- `M` [GrupoPapNavigationService.php](../app/Services/Tenant/GrupoPap/GrupoPapNavigationService.php)
- `M` [CatalogoMenuInstituicao.php](../app/Services/Tenant/Menu/CatalogoMenuInstituicao.php)
- `M` [AtribuidorPrioridadesMenuMovel.php](../app/Services/Tenant/Menu/Filtros/AtribuidorPrioridadesMenuMovel.php)
- `M` [FiltroSecretarioCurso.php](../app/Services/Tenant/Menu/Filtros/FiltroSecretarioCurso.php)
- `M` [GrupoMenuAvaliacao.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuAvaliacao.php)
- `M` [GrupoMenuComunicacao.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuComunicacao.php)
- `D` `app/Services/Tenant/Menu/Grupos/GrupoMenuDiarioAulas.php`
- `D` `app/Services/Tenant/Menu/Grupos/GrupoMenuGestaoColegios.php`
- `D` `app/Services/Tenant/Menu/Grupos/GrupoMenuGestaoUtilizadores.php`
- `D` `app/Services/Tenant/Menu/Grupos/GrupoMenuMatriculas.php`
- `D` `app/Services/Tenant/Menu/Grupos/GrupoMenuPagamentos.php`
- `D` `app/Services/Tenant/Menu/Grupos/GrupoMenuPlataforma.php`
- `D` `app/Services/Tenant/Menu/Grupos/GrupoMenuRelatorios.php`
- `M` [ServicoMenuLateral.php](../app/Services/Tenant/Menu/ServicoMenuLateral.php)
- `M` [ListarGruposPapService.php](../app/Services/Tenant/Pap/Consultas/ListarGruposPapService.php)
- `M` [tenant.php](../routes/tenant.php)
- `??` [FilaPapController.php](../app/Http/Controllers/Tenant/Pap/FilaPapController.php)
- `??` [GrupoMenuPap.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuPap.php)
- `??` [ListarItensFilaPapService.php](../app/Services/Tenant/Pap/Consultas/ListarItensFilaPapService.php)

## E_data_grid — 34 ficheiros

- `M` [package-lock.json](../package-lock.json)
- `M` [package.json](../package.json)
- `M` [checkbox.tsx](../resources/js/components/ui/checkbox.tsx)
- `M` [dropdown-menu.tsx](../resources/js/components/ui/dropdown-menu.tsx)
- `M` [popover.tsx](../resources/js/components/ui/popover.tsx)
- `M` [select.tsx](../resources/js/components/ui/select.tsx)
- `M` [separator.tsx](../resources/js/components/ui/separator.tsx)
- `M` [skeleton.tsx](../resources/js/components/ui/skeleton.tsx)
- `M` [spinner.tsx](../resources/js/components/ui/spinner.tsx)
- `??` [MANIFESTO.txt](../backup/antes-data-grid/MANIFESTO.txt)
- `??` [backup package-lock.json](../backup/antes-data-grid/package-lock.json)
- `??` [backup package.json](../backup/antes-data-grid/package.json)
- `??` [backup app.css](../backup/antes-data-grid/resources/css/app.css)
- `??` [backup checkbox.tsx](../backup/antes-data-grid/resources/js/components/ui/checkbox.tsx)
- `??` [backup dropdown-menu.tsx](../backup/antes-data-grid/resources/js/components/ui/dropdown-menu.tsx)
- `??` [backup popover.tsx](../backup/antes-data-grid/resources/js/components/ui/popover.tsx)
- `??` [backup select.tsx](../backup/antes-data-grid/resources/js/components/ui/select.tsx)
- `??` [backup separator.tsx](../backup/antes-data-grid/resources/js/components/ui/separator.tsx)
- `??` [backup skeleton.tsx](../backup/antes-data-grid/resources/js/components/ui/skeleton.tsx)
- `??` [backup spinner.tsx](../backup/antes-data-grid/resources/js/components/ui/spinner.tsx)
- `??` [status-antes.txt](../backup/antes-data-grid/status-antes.txt)
- `??` [badge.tsx](../resources/js/components/reui/badge.tsx)
- `??` [data-grid-cell-selection.tsx](../resources/js/components/reui/data-grid/data-grid-cell-selection.tsx)
- `??` [data-grid-column-filter.tsx](../resources/js/components/reui/data-grid/data-grid-column-filter.tsx)
- `??` [data-grid-column-header.tsx](../resources/js/components/reui/data-grid/data-grid-column-header.tsx)
- `??` [data-grid-column-visibility.tsx](../resources/js/components/reui/data-grid/data-grid-column-visibility.tsx)
- `??` [data-grid-i18n.tsx](../resources/js/components/reui/data-grid/data-grid-i18n.tsx)
- `??` [data-grid-pagination.tsx](../resources/js/components/reui/data-grid/data-grid-pagination.tsx)
- `??` [data-grid-scroll-area.tsx](../resources/js/components/reui/data-grid/data-grid-scroll-area.tsx)
- `??` [data-grid-table-dnd-rows.tsx](../resources/js/components/reui/data-grid/data-grid-table-dnd-rows.tsx)
- `??` [data-grid-table-dnd.tsx](../resources/js/components/reui/data-grid/data-grid-table-dnd.tsx)
- `??` [data-grid-table-virtual.tsx](../resources/js/components/reui/data-grid/data-grid-table-virtual.tsx)
- `??` [data-grid-table.tsx](../resources/js/components/reui/data-grid/data-grid-table.tsx)
- `??` [data-grid.tsx](../resources/js/components/reui/data-grid/data-grid.tsx)

## F_experimento_cor — 4 ficheiros

- `M` [app.css](../resources/css/app.css)
- `M` [breadcrumb.tsx](../resources/js/components/ui/breadcrumb.tsx)
- `M` [sidebar.tsx](../resources/js/components/ui/sidebar.tsx)
- `M` [tooltip.tsx](../resources/js/components/ui/tooltip.tsx)

## G_sem_atribuicao — 41 ficheiros

- `M` [.env.example](../.env.example)
- `M` [CreateCalendarioProva.php](../app/Actions/Tenant/CalendarioProva/CreateCalendarioProva.php)
- `M` [CalendarioProvaController.php](../app/Http/Controllers/Tenant/CalendarioProvaController.php)
- `M` [NotasTwoFactorController.php](../app/Http/Controllers/Tenant/NotasTwoFactorController.php)
- `M` [CalendarioProvaRequest.php](../app/Http/Requests/Tenant/CalendarioProva/CalendarioProvaRequest.php)
- `M` [StoreCalendarioProvaRequest.php](../app/Http/Requests/Tenant/CalendarioProva/StoreCalendarioProvaRequest.php)
- `M` [UpdateCalendarioProvaRequest.php](../app/Http/Requests/Tenant/CalendarioProva/UpdateCalendarioProvaRequest.php)
- `M` [breadcrumbs.tsx](../resources/js/components/breadcrumbs.tsx)
- `M` [prazos-alerta-professor.jsx](../resources/js/components/prazos-alerta-professor.jsx)
- `M` [app/index.tsx](../resources/js/layouts/app/index.tsx)
- `M` [icon-registry.ts](../resources/js/lib/icon-registry.ts)
- `M` [create.jsx](../resources/js/pages/central/tenants/create.jsx)
- `M` [calendario-provas/create.jsx](../resources/js/pages/tenant/calendario-provas/create.jsx)
- `M` [calendario-provas/edit.jsx](../resources/js/pages/tenant/calendario-provas/edit.jsx)
- `M` [calendario-provas/index.jsx](../resources/js/pages/tenant/calendario-provas/index.jsx)
- `M` [calendario-provas/show.jsx](../resources/js/pages/tenant/calendario-provas/show.jsx)
- `M` [calendarios-anuais/index.jsx](../resources/js/pages/tenant/calendarios-anuais/index.jsx)
- `M` [colegio/index.jsx](../resources/js/pages/tenant/colegio/index.jsx)
- `M` [cursos-tutelados/classes/show.jsx](../resources/js/pages/tenant/cursos-tutelados/classes/show.jsx)
- `M` [cursos-tutelados/classes/turnos/turmas/show.jsx](../resources/js/pages/tenant/cursos-tutelados/classes/turnos/turmas/show.jsx)
- `M` [cursos-tutelados/index.jsx](../resources/js/pages/tenant/cursos-tutelados/index.jsx)
- `M` [cursos-tutelados/show.jsx](../resources/js/pages/tenant/cursos-tutelados/show.jsx)
- `M` [dashboards/professor/index.jsx](../resources/js/pages/tenant/dashboards/professor/index.jsx)
- `M` [diretor/prazos/index.jsx](../resources/js/pages/tenant/diretor/prazos/index.jsx)
- `M` [documentos/index.jsx](../resources/js/pages/tenant/documentos/index.jsx)
- `M` [inscricoes/index.jsx](../resources/js/pages/tenant/inscricoes/index.jsx)
- `M` [itens-pagaveis/index.jsx](../resources/js/pages/tenant/itens-pagaveis/index.jsx)
- `M` [pap/index.jsx](../resources/js/pages/tenant/pap/index.jsx)
- `M` [roles/index.jsx](../resources/js/pages/tenant/roles/index.jsx)
- `M` [mobile-header.ts](../resources/js/utils/mobile-header.ts)
- `M` [vite.config.ts](../vite.config.ts)
- `??` [analise-importacao-historico-backend.md](../docs/analise-importacao-historico-backend.md)
- `??` [analise-preenchimento-historico-alunos.md](../docs/analise-preenchimento-historico-alunos.md)
- `??` [diagnostico-sidebar.md](../docs/diagnostico-sidebar.md)
- `??` [inventario-paginas-tenant.md](../docs/inventario-paginas-tenant.md)
- `??` [movimentacao-verificacao-data-grid.md](../docs/movimentacao-verificacao-data-grid.md)
- `??` [use-command-palette-shortcut.ts](../resources/js/hooks/use-command-palette-shortcut.ts)
- `??` [filas/index.jsx](../resources/js/pages/tenant/pap/filas/index.jsx)
- `??` [command-palette/index.ts](../resources/js/types/command-palette/index.ts)
- `??` [FilaPapControllerTest.php](../tests/Feature/Tenant/Pap/FilaPapControllerTest.php)
- `??` [vite.config.ts.bak](../vite.config.ts.bak)

## Cobertura e sobreposições

- `git status --porcelain` padrão: **107 linhas**. O Git agrega diretórios não rastreados numa linha.
- Com `--untracked-files=all`, o inventário contém **141 ficheiros**. A união dos grupos cobre esses 141 ficheiros.
- A soma das contagens dos grupos é **156**, não 141, devido a **15 ficheiros presentes em C e D**. Portanto, a soma não coincide com o total; a cobertura sem duplicados coincide com o inventário expandido.
- Sobreposições C/D:
  - [README.md](../app/Services/Central/Menu/README.md)
  - [CatalogoMenuInstituicao.php](../app/Services/Tenant/Menu/CatalogoMenuInstituicao.php)
  - [AtribuidorPrioridadesMenuMovel.php](../app/Services/Tenant/Menu/Filtros/AtribuidorPrioridadesMenuMovel.php)
  - [FiltroSecretarioCurso.php](../app/Services/Tenant/Menu/Filtros/FiltroSecretarioCurso.php)
  - [GrupoMenuAvaliacao.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuAvaliacao.php)
  - [GrupoMenuComunicacao.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuComunicacao.php)
  - `app/Services/Tenant/Menu/Grupos/GrupoMenuDiarioAulas.php`
  - `app/Services/Tenant/Menu/Grupos/GrupoMenuGestaoColegios.php`
  - `app/Services/Tenant/Menu/Grupos/GrupoMenuGestaoUtilizadores.php`
  - `app/Services/Tenant/Menu/Grupos/GrupoMenuMatriculas.php`
  - `app/Services/Tenant/Menu/Grupos/GrupoMenuPagamentos.php`
  - [GrupoMenuPap.php](../app/Services/Tenant/Menu/Grupos/GrupoMenuPap.php)
  - `app/Services/Tenant/Menu/Grupos/GrupoMenuPlataforma.php`
  - `app/Services/Tenant/Menu/Grupos/GrupoMenuRelatorios.php`
  - [ServicoMenuLateral.php](../app/Services/Tenant/Menu/ServicoMenuLateral.php)

Não foi feito commit. A classificação e as sobreposições ficam para confirmação do utilizador.
