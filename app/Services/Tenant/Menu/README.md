# Menu lateral tenant

O menu tenant é construído no servidor. As regras de autorização são avaliadas
com o `Gate` do utilizador autenticado; o frontend recebe apenas os grupos e
itens visíveis.

## Fluxo

```text
ServicoMenuLateral::build()
  → obtém o utilizador tenant e prepara ContextoMenuInstituicao
  → CatalogoMenuInstituicao constrói os grupos funcionais pela ordem definida
  → GrupoMenu::toArray() avalia as regras de visibilidade e omite grupos vazios
  → FiltroSecretarioCurso aplica a lista específica do Secretário do Curso
  → AtribuidorPrioridadesMenuMovel acrescenta prioridades conforme o perfil
  → HandleInertiaRequests partilha o resultado como "sidebar"
```

As prioridades são aplicadas depois das verificações de visibilidade e dos
filtros de perfil. Assim, itens ocultos não recebem metadados para a navegação
móvel.

## Estrutura

| Ficheiro | Responsabilidade |
| --- | --- |
| `ServicoMenuLateral.php` | Orquestra a construção e o pós-processamento do menu. |
| `ContextoMenuInstituicao.php` | Partilha o utilizador, o `Gate` e os dados de navegação PAP com os grupos. |
| `CatalogoMenuInstituicao.php` | Mantém a ordem dos grupos e coordena os seus construtores. |
| `Grupos/GrupoMenuPlataforma.php` | Dashboard, instituição, cursos e destinos académicos gerais. |
| `Grupos/GrupoMenuAvaliacao.php` | Avaliação, provas e planificações. |
| `Grupos/GrupoMenuDiarioAulas.php` | Aulas e sumários por perfil. |
| `Grupos/GrupoMenuMatriculas.php` | Matrículas. |
| `Grupos/GrupoMenuGestaoUtilizadores.php` | Utilizadores, funções, professores e alunos. |
| `Grupos/GrupoMenuGestaoColegios.php` | Colégios tutelados. |
| `Grupos/GrupoMenuPagamentos.php` | Emolumentos e pagamentos. |
| `Grupos/GrupoMenuComunicacao.php` | Notificações e avisos. |
| `Grupos/GrupoMenuRelatorios.php` | Relatórios e desempenho por perfil. |
| `Filtros/FiltroSecretarioCurso.php` | Restringe os itens permitidos ao Secretário do Curso. |
| `Filtros/AtribuidorPrioridadesMenuMovel.php` | Acrescenta prioridades móveis por perfil e aplica a precedência de roles. |
| `GrupoMenu.php` | Filtra os itens invisíveis e serializa cada grupo. |
| `ItemMenu.php` | Representa e serializa um item do menu. |

`GrupoPapNavigationService` continua responsável por resolver o destino PAP
visível para cada utilizador. O menu central também continua independente.

## Como adicionar um item

Adicione o `ItemMenu` ao construtor do grupo funcional correspondente. Use
`action([Controller::class, 'method'])` ou uma rota nomeada já utilizada no
módulo e mantenha a autorização no servidor:

```php
new ItemMenu(
    key: 'relatorios',
    title: 'Relatórios',
    href: action([RelatorioController::class, 'index']),
    icon: 'BarChart3',
    can: fn () => $contexto->gate->allows('viewAny', Relatorio::class),
)
```

O `key` deve ser único e em kebab-case; o nome do ícone deve existir no
`resources/js/lib/icon-registry.ts`. O frontend não deve duplicar regras de
permissão.

Os títulos curtos podem ser definidos no `ItemMenu` através de `shortTitle`.
As prioridades para os quatro destinos principais ficam em
`AtribuidorPrioridadesMenuMovel`; perfis sem mapa e SuperAdmin não recebem
prioridades.

## Verificação

Os testes do contrato do menu estão em
`tests/Unit/Tenant/Menu/ServicoMenuLateralTest.php`. Execute-os com:

```bash
php artisan test --compact tests/Unit/Tenant/Menu/ServicoMenuLateralTest.php
```
