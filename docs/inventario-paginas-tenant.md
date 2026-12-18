# Inventário estático das páginas tenant

## Âmbito e método

Este inventário é uma leitura estática do estado atual do repositório. Foram cruzados os nomes literais de `Inertia::render()` em `app/` e `routes/` com os módulos existentes em `resources/js/pages/tenant/`; para filtros, ações e estados vazios, também foram lidos imports locais da página (sem `components/ui/`). Não foram alterados ficheiros de aplicação, nem corridos servidor, build ou lint.

Foram localizados **147 módulos correspondentes** a **153 nomes Inertia distintos**. Há ainda **6 destinos sem correspondência exata** e **24 módulos page-like sem referência estática** (listados abaixo). O diretório contém 404 ficheiros JSX/TSX; esse total inclui componentes, hooks e widgets, não 404 páginas.

A variante tenant de [`AppContent`](../resources/js/components/app-content.tsx) não impõe `max-w-*`; o contentor efetivo vem das páginas ou dos componentes que elas compõem. O cabeçalho [`AppSidebarHeader`](../resources/js/components/navigation/desktop/app-sidebar-header/index.tsx) usa `mobileHeader.title` ou `props.title`. `Head title` é o título do documento e não prova, por si só, o texto do cabeçalho.

### Como ler a tabela

- `Largura`: classes `max-w-*`/`container` encontradas no módulo e na cadeia de imports locais; várias classes podem pertencer a contentores internos (formulários, cartões ou diálogos), não necessariamente ao contentor exterior.
- `Header` e `Head`: expressões locais de `setMobileHeader({ title })` e `<Head title>`; `—` significa que não foi declarado nesse módulo.
- `Descrição`, `Filtros`, `Ações`, `Ações/ícones` e `Vazio`: sinais estáticos encontrados no módulo e imports locais. Ícones `trash`/`delete` indicam ação destrutiva disponível na árvore, mas não garantem que seja ação por linha. A posição exata dos filtros e das ações depende da composição JSX do componente filho e não é inferida só pela presença do componente.

## Tabela página a página

| Página Inertia | Largura observada | Header | Head | Descrição | Filtros | Ações textuais detectadas | Sinais de ação | Estado vazio |
|---|---|---|---|---|---|---|---|---|
| `tenant/access-denied.jsx` | sem max-w/container explícito no grafo | 'Acesso Negado' | Acesso Negado | não detectada | — | — | sem ícone/menu de ação detectado | Empty, EmptyHeader, EmptyMedia, EmptyTitle, EmptyDescription, EmptyContent |
| `tenant/alunos/aulas/index.tsx` | max-w-5xl, max-w-xs, max-w-none | 'Sumários' | Sumários | sim | Search | Anterior; Hoje; Próxima | eye | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/alunos/edit.jsx` | max-w-sm, max-w-md, max-w-195 | 'Editar alunos' | — | sim | — | Voltar a lista de alunos | edit | não detectado |
| `tenant/alunos/index.jsx` | max-w-7xl, max-w-sm, max-w-none, max-w-xs | 'Alunos' | — | sim | TableSearch, Search | — | dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/alunos/show.jsx` | max-w-6xl | aluno?.nome ?? 'Aluno' | — | não detectada | — | —; Iniciar lançamento; Cancelar; Confirmar | pencil, dropdownmenu | texto simples |
| `tenant/anos-lectivos/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Anos Lectivos' | Anos Lectivos | sim | TableSearch, Search | — | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/aulas/index.tsx` | max-w-7xl, max-w-xs, max-w-none | 'Aulas & Sumários' | Aulas & Sumários | sim | Search | — | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/aulas/show.tsx` | max-w-5xl | aula.titulo ?? 'Aula' | aula.titulo ?? 'Aula' | sim | — | — | sem ícone/menu de ação detectado | não detectado |
| `tenant/auth/forgot-password.jsx` | sem max-w/container explícito no grafo | — | Recuperar palavra-passe | não detectada | — | Enviar link de redefinição da palavra-passe | sem ícone/menu de ação detectado | não detectado |
| `tenant/auth/login.jsx` | sem max-w/container explícito no grafo | — | Iniciar sessão | não detectada | — | Iniciar sessão; Continuar com Google | eye | não detectado |
| `tenant/auth/notes-two-factor-challenge.jsx` | sem max-w/container explícito no grafo | — | — | não detectada | — | — | sem ícone/menu de ação detectado | não detectado |
| `tenant/auth/reset-password.jsx` | sem max-w/container explícito no grafo | — | Redefinir senha | não detectada | — | Redefinir senha | eye | não detectado |
| `tenant/avisos/create.jsx` | max-w-2xl | 'Adicionar aviso' | — | não detectada | — | — | sem ícone/menu de ação detectado | não detectado |
| `tenant/avisos/edit.jsx` | max-w-2xl | 'Editar aviso' | — | não detectada | — | — | edit | não detectado |
| `tenant/avisos/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Avisos' | Avisos | sim | TableSearch, Search | — | dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/calendario-provas/create.jsx` | max-w-3xl | — | titulo | não detectada | — | Adicionar disciplina | trash2 | texto simples |
| `tenant/calendario-provas/edit.jsx` | max-w-3xl | — | — | não detectada | — | Adicionar disciplina | trash2 | texto simples |
| `tenant/calendario-provas/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Calendários de Provas' | Calendários de Provas | sim | — | — | dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/calendario-provas/show.jsx` | max-w-7xl | — | `${curso} — ${classe}` | sim | — | — | pencil, trash2, eye | texto simples |
| `tenant/calendarios-anuais/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Calendários' | Calendários | sim | TableSearch, Search | — | eye, trash2 | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/certificado/show.jsx` | max-w-5xl, max-w-xl, max-w-2xl, max-w-md | — | Verificação de Certificado | não detectada | — | — | sem ícone/menu de ação detectado | não detectado |
| `tenant/classes/create.jsx` | max-w-sm, max-w-md, max-w-2xl | 'Adicionar classe' | — | não detectada | — | — | sem ícone/menu de ação detectado | não detectado |
| `tenant/classes/edit.jsx` | max-w-sm, max-w-md, max-w-2xl | 'Editar classe' | — | não detectada | — | — | edit | não detectado |
| `tenant/classes/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Classes' | Classes | sim | TableSearch, Search | — | dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/classes/show.jsx` | max-w-sm, max-w-md, max-w-2xl | classe?.nome ?? 'Classe' | — | sim | — | — | sem ícone/menu de ação detectado | não detectado |
| `tenant/colegio/cursos-tutelados/classes/show.jsx` | max-w-6xl, max-w-xs, max-w-none | cursoClasse?.nome ?? 'Classe' | — | sim | — | — | dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/colegio/cursos-tutelados/classes/turnos/turmas/disciplinas/notas/index.jsx` | max-w-6xl, max-w-xs, max-w-none | 'Notas da disciplina' | — | sim | — | — | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/colegio/cursos-tutelados/classes/turnos/turmas/show.jsx` | max-w-6xl, max-w-xs, max-w-none | turma?.data?.nome ?? turma?.nome ?? 'Turma' | — | sim | — | — | dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/colegio/cursos-tutelados/show.jsx` | max-w-6xl | colegio?.nome ?? 'Colégio' | — | não detectada | — | — | dropdownmenu | não detectado |
| `tenant/colegio/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Colégios Tutelados' | Colégios Tutelados | sim | TableSearch, Search | — | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/colegio/show.jsx` | max-w-7xl | colegio?.nome ?? 'Colégio' | — | sim | — | — | sem ícone/menu de ação detectado | texto simples |
| `tenant/cursos-tutelados/classes/create.jsx` | max-w-sm, max-w-md, max-w-195 | 'Adicionar classe' | — | sim | — | Definir Turnos; Voltar a classe | sem ícone/menu de ação detectado | texto simples |
| `tenant/cursos-tutelados/classes/edit-turno.jsx` | max-w-sm, max-w-md, max-w-195 | 'Editar turnos' | — | sim | — | Guardar alterações; Voltar à classe | sem ícone/menu de ação detectado | texto simples |
| `tenant/cursos-tutelados/classes/show.jsx` | max-w-6xl, max-w-xs, max-w-none | tituloClasse | — | sim | — | Remover; Editar; Voltar ao curso; Editar turnos da classe | trash2 | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/cursos-tutelados/classes/turnos/disciplinas/create.jsx` | max-w-sm, max-w-md, max-w-195 | 'Adicionar disciplina' | — | sim | — | Adicionar Disciplinas; Voltar | sem ícone/menu de ação detectado | texto simples |
| `tenant/cursos-tutelados/classes/turnos/disciplinas/edit.jsx` | max-w-sm, max-w-md, max-w-195 | 'Editar disciplina' | — | sim | — | Adicionar Disciplinas; Voltar | edit | texto simples |
| `tenant/cursos-tutelados/classes/turnos/turmas/confirmacao-matriculas/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Confirmação de matrículas' | — | sim | TableSearch, Search | Cancelar; Confirmar Matrícula | dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/cursos-tutelados/classes/turnos/turmas/create.jsx` | max-w-sm, max-w-md, max-w-195 | 'Adicionar turma' | — | sim | — | Adicionar Turma; Voltar | sem ícone/menu de ação detectado | não detectado |
| `tenant/cursos-tutelados/classes/turnos/turmas/disciplinas/notas-recurso/create.jsx` | max-w-6xl, max-w-xs, max-w-none | 'Lançar nota de recurso' | — | sim | — | Lançar Recurso; Voltar a turma | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/cursos-tutelados/classes/turnos/turmas/disciplinas/notas/create.jsx` | max-w-6xl, max-w-xs, max-w-none | 'Lançar notas' | — | sim | — | Cancelar; Enviar pedido; Guardar rascunho; Finalizar lançamento | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/cursos-tutelados/classes/turnos/turmas/disciplinas/notas/index.jsx` | max-w-6xl, max-w-xs, max-w-none | 'Notas da disciplina' | — | sim | — | Lançar Notas | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/cursos-tutelados/classes/turnos/turmas/disciplinas/professores/create.jsx` | max-w-sm, max-w-md, max-w-195 | 'Atribuir professor' | — | não detectada | texto de filtro/pesquisa | — | sem ícone/menu de ação detectado | ComboboxEmpty |
| `tenant/cursos-tutelados/classes/turnos/turmas/edit.jsx` | max-w-sm, max-w-md, max-w-195 | 'Editar turma' | — | sim | — | Salvar Alterações; Voltar | edit | não detectado |
| `tenant/cursos-tutelados/classes/turnos/turmas/pap/banca/create.jsx` | max-w-sm, max-w-md, max-w-195, max-w-7xl | 'Adicionar banca' | — | sim | — | Adicionar; A adicionar... | sem ícone/menu de ação detectado | não detectado |
| `tenant/cursos-tutelados/classes/turnos/turmas/pap/banca/edit.jsx` | max-w-sm, max-w-md, max-w-195, max-w-7xl | 'Editar banca' | — | sim | — | Salvar alterações; A salvar alterações... | edit | não detectado |
| `tenant/cursos-tutelados/classes/turnos/turmas/pap/banca/index.jsx` | max-w-6xl, max-w-7xl, max-w-xs, max-w-none | 'Banca' | — | sim | — | Adicionar; Cancelar | dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/cursos-tutelados/classes/turnos/turmas/pap/create.jsx` | max-w-sm, max-w-md, max-w-195 | 'Criar grupo PAP' | — | sim | — | — | sem ícone/menu de ação detectado | texto simples |
| `tenant/cursos-tutelados/classes/turnos/turmas/pap/documentos/index.jsx` | max-w-6xl, max-w-7xl, max-w-xs, max-w-none | 'Documentos' | — | sim | — | — | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/cursos-tutelados/classes/turnos/turmas/pap/edit.jsx` | max-w-sm, max-w-md, max-w-195, max-w-7xl | 'Editar grupo PAP' | — | sim | — | Salvar alterações; A salvar alterações... | edit | texto simples |
| `tenant/cursos-tutelados/classes/turnos/turmas/pap/elementos/create.jsx` | max-w-sm, max-w-md, max-w-195, max-w-7xl | 'Adicionar elementos' | — | sim | — | — | sem ícone/menu de ação detectado | texto simples |
| `tenant/cursos-tutelados/classes/turnos/turmas/pap/elementos/index.jsx` | max-w-6xl, max-w-7xl, max-w-xs, max-w-none | 'Elementos' | — | sim | — | Salvar | dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/cursos-tutelados/classes/turnos/turmas/pap/historico/index.jsx` | max-w-6xl, max-w-7xl, max-w-xs, max-w-none | 'Histórico' | — | sim | — | — | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/cursos-tutelados/classes/turnos/turmas/pap/show.jsx` | max-w-6xl, max-w-7xl | 'Visão Geral' | — | sim | — | Definir tema; Cancelar; Definir banca de defesa | trash2 | texto simples |
| `tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/create.jsx` | max-w-sm, max-w-md, max-w-195 | 'Adicionar tema' | — | sim | — | Escolher tema sugerido; Propor tema do grupo | sem ícone/menu de ação detectado | não detectado |
| `tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/decisoes/coordenacao/aprovar.jsx` | max-w-7xl, max-w-3xl | 'Aprovar tema do PAP' | — | sim | — | — | sem ícone/menu de ação detectado | não detectado |
| `tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/decisoes/coordenacao/reprovar.jsx` | max-w-7xl, max-w-3xl | 'Reprovar tema do PAP' | — | sim | — | — | sem ícone/menu de ação detectado | não detectado |
| `tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/decisoes/tutor/enviar-para-coordenacao.jsx` | max-w-7xl, max-w-3xl | 'Enviar tema para coordenação' | — | sim | — | — | sem ícone/menu de ação detectado | não detectado |
| `tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/decisoes/tutor/solicitar-melhoria.jsx` | max-w-7xl, max-w-3xl | 'Solicitar correções do tema' | — | sim | — | — | sem ícone/menu de ação detectado | não detectado |
| `tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/edit.jsx` | max-w-sm, max-w-md, max-w-195, max-w-7xl | 'Editar tema' | — | sim | — | Escolher tema sugerido; Propor tema do grupo | edit | não detectado |
| `tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/index.jsx` | max-w-none, max-w-7xl, max-w-6xl | 'Tema' | — | sim | — | Submeter à coordenação; Cancelar; Reprovar Tema; Aprovar Tema | sem ícone/menu de ação detectado | texto simples |
| `tenant/cursos-tutelados/classes/turnos/turmas/show.jsx` | max-w-6xl, max-w-xs, max-w-none | tituloTurma // 'Turma' | — | sim | TableSearch, Search | Ver detalhes; Exportar; Voltar a classe; Editar Turma | dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/cursos-tutelados/create.jsx` | max-w-5xl, max-w-sm, max-w-md, max-w-195 | 'Adicionar curso tutelado' | — | sim | — | Adicionar Curso; Voltar a lista de cursos | sem ícone/menu de ação detectado | texto simples |
| `tenant/cursos-tutelados/edit.jsx` | max-w-5xl, max-w-sm, max-w-md, max-w-195 | 'Editar curso tutelado' | — | não detectada | — | Guardar | edit | texto simples |
| `tenant/cursos-tutelados/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Cursos Tutelados' | Cursos Tutelados | sim | TableSearch, Search | Editar | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/cursos-tutelados/professores/create.jsx` | max-w-sm, max-w-md, max-w-195 | 'Adicionar professor' | — | não detectada | texto de filtro/pesquisa | — | sem ícone/menu de ação detectado | ComboboxEmpty |
| `tenant/cursos-tutelados/professores/edit.jsx` | max-w-sm, max-w-md, max-w-195 | 'Editar professor' | — | não detectada | texto de filtro/pesquisa | — | edit | ComboboxEmpty |
| `tenant/cursos-tutelados/show.jsx` | max-w-6xl, max-w-md, max-w-lg, max-w-xs, max-w-none | cursoTutelado?.curso?.nome ?? 'Curso tutelado' | — | sim | TableSearch, Search | Ver turma; Editar; Remover; Adicionar Secretário | trash2, dropdownmenu | EmptyState, EmptyCell, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/dashboards/aluno/index.jsx` | max-w-xs, max-w-none | 'Dashboard' | — | sim | — | — | sem ícone/menu de ação detectado | StateEmpty, EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/dashboards/director/index.jsx` | sem max-w/container explícito no grafo | 'Dashboard' | — | sim | — | — | sem ícone/menu de ação detectado | texto simples |
| `tenant/dashboards/professor/index.jsx` | max-w-xs, max-w-none | 'Dashboard' | — | sim | — | — | sem ícone/menu de ação detectado | StateEmpty, EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/desempenho.jsx` | max-w-7xl | 'Meu Desempenho' | Meu Desempenho | não detectada | — | — | sem ícone/menu de ação detectado | texto simples |
| `tenant/diretor/prazos/create.jsx` | max-w-3xl | 'Novo Prazo de Provas' | Novo Prazo de Provas | sim | — | — | sem ícone/menu de ação detectado | texto simples |
| `tenant/diretor/prazos/edit.jsx` | max-w-4xl | `Editar: ${prazo.titulo}` | `Editar: ${prazo.titulo}` | sim | — | — | edit | não detectado |
| `tenant/diretor/prazos/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Propostas de Provas' | Propostas de Provas | sim | — | Novo Prazo | dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/diretor/prazos/show.jsx` | max-w-7xl, max-w-xs, max-w-none | `Prazo: ${prazo.titulo}` | `Prazo: ${prazo.titulo}` | sim | — | Cancelar; Rejeitar | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/diretor/prazos/status.jsx` | max-w-7xl, max-w-xs, max-w-none | `Status: ${prazo.titulo}` | `Status: ${prazo.titulo}` | sim | — | Rejeitar; Recusar; Cancelar; Aceitar e conceder dias | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/documentos/index.jsx` | max-w-7xl, max-w-xs, max-w-none, max-w-md | 'Documentos Escolares' | Documentos Escolares | sim | TableSearch, Search | Emitir; Cancelar; Exportar PDF | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription, CommandEmpty |
| `tenant/gestao-acessos/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Gerir Acessos' | Gerir Acessos | sim | TableSearch, Search | — | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/grelha-curricular/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Grelha curricular' | — | sim | — | — | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/horarios/create.jsx` | max-w-2xl | titulo | titulo | sim | — | Adicionar tempo | trash2 | não detectado |
| `tenant/horarios/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Horários' | Horários | sim | — | — | pencil, dropdownmenu | Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription, ComboboxEmpty, EmptyState |
| `tenant/inscricoes/create.jsx` | max-w-sm, max-w-md, max-w-195 | 'Nova inscrição' | — | sim | — | Matricular | sem ícone/menu de ação detectado | texto simples |
| `tenant/inscricoes/index.jsx` | max-w-7xl, max-w-sm, max-w-xs, max-w-none | 'Matrículas' | — | sim | TableSearch, Search | Guardar | dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/inscricoes/show.jsx` | max-w-6xl | 'Inscrição' | — | não detectada | — | Ficha de Matrícula (PDF) | sem ícone/menu de ação detectado | não detectado |
| `tenant/instituicoes/create.jsx` | max-w-sm, max-w-md, max-w-195 | 'Adicionar instituição' | — | não detectada | — | Adicionar | sem ícone/menu de ação detectado | não detectado |
| `tenant/instituicoes/edit.jsx` | max-w-sm, max-w-md, max-w-195 | 'Editar instituição' | — | não detectada | — | Actualizar | edit | não detectado |
| `tenant/instituicoes/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Instituições' | Instituições | sim | TableSearch, Search | — | dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/instituicoes/show.jsx` | max-w-6xl, max-w-7xl, max-w-xs, max-w-none | instituicao?.nome ?? 'Instituição' | — | sim | — | — | dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/itens-pagaveis/create.jsx` | max-w-2xl | 'Adicionar item pagável' | — | não detectada | — | Criar emolumento | sem ícone/menu de ação detectado | não detectado |
| `tenant/itens-pagaveis/edit.jsx` | max-w-2xl | 'Editar item pagável' | — | não detectada | — | Actualizar item | edit | não detectado |
| `tenant/itens-pagaveis/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Elementos Pagáveis' | Elementos Pagáveis | sim | TableSearch, Search | — | dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/minhas-notas/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Minhas notas' | — | sim | — | — | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/notificacoes/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Notificações' | Notificações | sim | — | Marcar todas como lidas; Marcar como lida | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/notificacoes/show.jsx` | max-w-3xl | notificacao.titulo ?? 'Notificação' | notificacao.titulo ?? 'Notificação' | sim | — | — | sem ícone/menu de ação detectado | não detectado |
| `tenant/pagamentos/create.jsx` | max-w-7xl | 'Novo Pagamento' | Novo Pagamento | sim | texto de filtro/pesquisa | — | sem ícone/menu de ação detectado | ComboboxEmpty, Empty, EmptyHeader, EmptyMedia, EmptyTitle, EmptyDescription |
| `tenant/pagamentos/edit.jsx` | max-w-7xl | 'Editar pagamento' | — | sim | texto de filtro/pesquisa | Actualizar pagamento | edit | ComboboxEmpty, Empty, EmptyHeader, EmptyMedia, EmptyTitle, EmptyDescription |
| `tenant/pagamentos/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Pagamentos' | Pagamentos | sim | TableSearch, Search | Ver relatório; Baixar PDF | dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/pagamentos/show.jsx` | max-w-7xl | `Pagamento de ${pagamento.aluno}` | `Pagamento de ${pagamento.aluno}` | sim | — | — | sem ícone/menu de ação detectado | texto simples |
| `tenant/pap/create.jsx` | container | 'Novo grupo PAP' | — | não detectada | — | Cancelar | sem ícone/menu de ação detectado | texto simples |
| `tenant/pap/filas/index.jsx` | max-w-7xl, max-w-72, max-w-xs, max-w-none | titulo | titulo | sim | Search | Pesquisar | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/pap/index.jsx` | max-w-7xl, container, max-w-xs, max-w-none | 'Grupos para a PAP' | Grupos para a PAP | sim | TableSearch, Search | Cancelar; Adicionar grupo; Exportar | dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/pautas/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Pautas' | Pautas | sim | TableSearch, Search | — | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/pautas/prazos-lancamento-notas/edit.jsx` | max-w-4xl | 'Prazos de lançamento de notas' | Prazos de lançamento de notas | sim | — | — | edit | não detectado |
| `tenant/pautas/show.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Pauta' | — | sim | — | — | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/pautas/solicitacoes/index.jsx` | max-w-4xl | 'Solicitações de pauta' | — | não detectada | — | Aprovar; Rejeitar | sem ícone/menu de ação detectado | texto simples |
| `tenant/pautas/turmas/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Turmas da pauta' | — | sim | — | — | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/planificacoes/create.jsx` | max-w-3xl | 'Nova planificação' | Nova planificação | sim | — | — | sem ícone/menu de ação detectado | não detectado |
| `tenant/planificacoes/disciplina.jsx` | max-w-7xl, max-w-xs, max-w-none | `Planificações — ${disciplina.nome}` | `Planificações — ${disciplina.nome}` | sim | — | — | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/planificacoes/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Planificações' | Planificações | sim | Filter, Search | — | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/planificacoes/show.jsx` | max-w-5xl, max-w-4xl | planificacao.titulo ?? 'Planificação' | planificacao.titulo ?? 'Planificação' | sim | — | Remover; Pré-visualizar; Fechar; Cancelar | sem ícone/menu de ação detectado | não detectado |
| `tenant/preencher-historico/create.jsx` | max-w-7xl | 'Preencher histórico escolar' | — | sim | — | Voltar; Guardar rascunho; Finalizar trimestre | sem ícone/menu de ação detectado | não detectado |
| `tenant/professor/desempenho.jsx` | max-w-7xl, max-w-xs | 'Meu Desempenho' | Meu Desempenho | não detectada | texto de filtro/pesquisa | Limpar filtros | sem ícone/menu de ação detectado | texto simples |
| `tenant/professores/aulas/form.tsx` | max-w-3xl | editando ? 'Editar aula' : 'Nova aula' | editando ? 'Editar aula' : 'Nova aula' | sim | — | Cancelar aula; Voltar | sem ícone/menu de ação detectado | não detectado |
| `tenant/professores/aulas/index.tsx` | max-w-6xl, max-w-xs, max-w-none | 'As minhas aulas' | As minhas aulas | sim | Search | Hoje; Bloqueado | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/professores/create.jsx` | max-w-sm, max-w-md, max-w-2xl | 'Adicionar professor' | — | não detectada | — | — | sem ícone/menu de ação detectado | não detectado |
| `tenant/professores/edit.jsx` | max-w-sm, max-w-md, max-w-2xl | 'Editar professor' | — | não detectada | — | — | edit | não detectado |
| `tenant/professores/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Professores' | — | sim | TableSearch, Search | Editar; Remover | dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/professores/justificativas/create.jsx` | max-w-3xl | 'Justificar não submissão' | Justificar não submissão | sim | — | Cancelar | sem ícone/menu de ação detectado | não detectado |
| `tenant/professores/justificativas/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Minhas Justificativas' | Minhas Justificativas | sim | — | — | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/professores/provas/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Submissão de Provas' | Submissão de Provas | sim | — | — | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/professores/provas/submeter.jsx` | max-w-3xl | `Submeter: ${prazo.titulo}` | `Submeter: ${prazo.titulo}` | sim | — | — | sem ícone/menu de ação detectado | texto simples |
| `tenant/professores/show.jsx` | max-w-7xl, max-w-xs, max-w-none | professor?.user?.nome ?? 'Professor' | — | sim | — | — | dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/propinas/bloqueio.jsx` | max-w-xs, max-w-md | 'Acesso Bloqueado' | Acesso Bloqueado | não detectada | — | — | sem ícone/menu de ação detectado | não detectado |
| `tenant/regras-avaliacao/create.jsx` | max-w-sm, max-w-md, max-w-3xl | 'Nova Regra de Avaliação' | Nova Regra de Avaliação | não detectada | — | Criar Regra | sem ícone/menu de ação detectado | texto simples |
| `tenant/regras-avaliacao/edit.jsx` | max-w-sm, max-w-md, max-w-3xl | 'Editar Regra de Avaliação' | Editar Regra de Avaliação | não detectada | — | Atualizar Regra | edit | texto simples |
| `tenant/regras-avaliacao/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Regras de Avaliação' | Regras de Avaliação | sim | TableSearch, Search | — | dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/regras-avaliacao/show.jsx` | sem max-w/container explícito no grafo | — | — | não detectada | — | — | sem ícone/menu de ação detectado | não detectado |
| `tenant/relatorio/index.jsx` | sem max-w/container explícito no grafo | 'Relatórios' | Relatórios | sim | texto de filtro/pesquisa | — | sem ícone/menu de ação detectado | texto simples |
| `tenant/relatorios/propinas-turma.jsx` | max-w-5xl, max-w-xs, max-w-none | `Situação de propinas — ${turma.nome}` | `Situação de propinas — ${turma.nome}` | sim | — | — | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/roles/create.jsx` | max-w-sm, max-w-md, max-w-3xl | 'Nova função' | Nova função | sim | Search | Adicionar função; Adicionando função | sem ícone/menu de ação detectado | texto simples |
| `tenant/roles/edit.jsx` | max-w-sm, max-w-md, max-w-3xl | 'Editar função' | Editar função | sim | Search | Salvar alterações; Salvando alterações | edit | texto simples |
| `tenant/roles/index.jsx` | max-w-7xl, max-w-xl, max-w-xs, max-w-none | 'Funções e Permissões' | Funções e Permissões | sim | TableSearch, Search | — | pencil, trash2, dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/settings/profile.jsx` | sem max-w/container explícito no grafo | 'Configurações do perfil' | Configurações do perfil | sim | — | Salvar alterações; Excluir conta; Cancelar | eye | não detectado |
| `tenant/settings/security.jsx` | max-w-md | 'Configurações de segurança' | Configurações de segurança | sim | — | Salvar; Disable 2FA; Continuar configuração; Ativar autenticação de dois fatores | eye, trash2 | EmptyState |
| `tenant/turmas/index.jsx` | max-w-7xl, container, max-w-sm, max-w-none, max-w-xs | 'Turmas' | Turmas | sim | TableSearch, Search | Cancelar; Adicionar Turma; Ver detalhes; Remover | dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/turnos/create.jsx` | max-w-sm, max-w-md, max-w-2xl | 'Adicionar turno' | — | não detectada | — | — | sem ícone/menu de ação detectado | não detectado |
| `tenant/turnos/edit.jsx` | max-w-sm, max-w-md, max-w-2xl | 'Editar turno' | — | não detectada | — | — | edit | não detectado |
| `tenant/turnos/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Turnos' | Turnos | sim | TableSearch, Search | — | dropdownmenu | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/users/create.jsx` | max-w-sm, max-w-md, max-w-2xl, max-w-xs | 'Novo usuário' | Novo usuário | sim | — | Adicionar usuário; Adicionando usuário | eye | texto simples |
| `tenant/users/edit.jsx` | max-w-sm, max-w-md, max-w-2xl, max-w-xs | 'Editar usuário' | Editar usuário | sim | — | Salvar alterações; Salvando alterações | edit, eye | texto simples |
| `tenant/users/index.jsx` | max-w-7xl, max-w-xs, max-w-none | 'Usuários' | Usuários | sim | TableSearch, Search | Remover | sem ícone/menu de ação detectado | EmptyState, Empty, EmptyHeader, EmptyMedia, EmptyContent, EmptyTitle, EmptyDescription |
| `tenant/users/permissions.jsx` | max-w-sm, max-w-md, max-w-3xl | 'Gerir permissões' | Gerir permissões | sim | Search | Salvar permissões; Salvando permissões | sem ícone/menu de ação detectado | texto simples |
| `tenant/users/profile/academic.jsx` | max-w-5xl | 'Dados académicos' | Dados académicos | não detectada | — | — | sem ícone/menu de ação detectado | não detectado |
| `tenant/users/profile/completar/index.jsx` | max-w-5xl, max-w-2xl, max-w-6xl | — | Dados do aluno; Completar perfil | sim | — | Terminar sessão | sem ícone/menu de ação detectado | não detectado |
| `tenant/users/profile/security.jsx` | max-w-5xl | 'Segurança' | Segurança | sim | — | Salvar | eye | não detectado |
| `tenant/users/profile/show.jsx` | max-w-5xl | 'Meu Perfil' | Meu Perfil | não detectada | — | Editar as minhas informações; Cancelar | sem ícone/menu de ação detectado | não detectado |
| `tenant/users/show.jsx` | sem max-w/container explícito no grafo | — | — | não detectada | — | — | sem ícone/menu de ação detectado | não detectado |

## Contagens e padrões observáveis

- **Largura:** 12 tokens `max-w-195`, `max-w-2xl`, `max-w-3xl`, `max-w-4xl`, `max-w-5xl`, `max-w-6xl`, `max-w-72`, `max-w-7xl`, `max-w-md`, `max-w-none`, `max-w-sm`, `max-w-xs`, mais páginas sem classe de largura explícita no próprio módulo. Esses tokens são classes observadas, não necessariamente padrões únicos de contentor exterior.
- **Título:** 136 dos 147 módulos chamam `setMobileHeader`; 71 declaram `<Head>`; 37 têm heading local detetável (`h1`, `PageTitle` ou `CardTitle`). As categorias sobrepõem-se; o header pode também receber `props.title` do backend.
- **Filtros:** foram detetados nomes como `TableSearch`, `Search` e `Filter` nos componentes locais. Não atribuo uma contagem de posições (cartão, acima/ao lado da tabela) porque a posição é definida pela árvore JSX dos componentes e não é dedutível com segurança pelo nome do controlo.
- **Ações por linha:** os sinais encontrados incluem botões/ícones inline e menus `DropdownMenu`; `trash`/`delete` é reportado como destrutivo quando aparece. A contagem exata de ações por linha não é conclusiva sem distinguir ações de página, linha e formulário em cada componente filho.
- **Estado vazio:** surgem componentes `EmptyState`/`Empty` e também textos simples. `não detectado` significa apenas que não foi encontrado um marcador estático no grafo local, não que a página necessariamente não tenha estado vazio.

## Destinos sem correspondência exata

- `tenant/Propina/Create`
- `tenant/Propina/Edit`
- `tenant/Propina/Index`
- `tenant/avisos.show`
- `tenant/cursos-tutelados/classes/turnos/turmas/notas/recurso/create`
- `tenant/turnos/show`

## Módulos page-like sem referência estática

Os ficheiros seguintes não foram encontrados nos nomes literais de `Inertia::render()` analisados. Podem ser páginas antigas, resolvidas por nome dinâmico ou rotas registadas fora desse padrão; não os classifico como páginas acessíveis sem confirmação adicional.

- `tenant/auth/confirm-password.jsx`
- `tenant/auth/two-factor-challenge.jsx`
- `tenant/auth/verify-email.jsx`
- `tenant/colegio/cursos-tutelados/classes/turnos/turmas/pap/banca/create.jsx`
- `tenant/colegio/cursos-tutelados/classes/turnos/turmas/pap/banca/edit.jsx`
- `tenant/colegio/cursos-tutelados/classes/turnos/turmas/pap/elementos/create.jsx`
- `tenant/colegio/cursos-tutelados/classes/turnos/turmas/pap/elementos/edit.jsx`
- `tenant/colegio/cursos-tutelados/classes/turnos/turmas/pap/index.jsx`
- `tenant/colegio/cursos-tutelados/classes/turnos/turmas/pap/show.jsx`
- `tenant/cursos-tutelados/classes/turnos/turmas/aprovacoes/editarMelhoria.jsx`
- `tenant/cursos-tutelados/classes/turnos/turmas/aprovacoes/melhoria.jsx`
- `tenant/cursos-tutelados/classes/turnos/turmas/aprovacoes/pendentes.jsx`
- `tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/decisoes/coordenacao/solicitar-melhoria.jsx`
- `tenant/cursos-tutelados/classes/turnos/turmas/pap/trabalho/index.jsx`
- `tenant/cursos/create.jsx`
- `tenant/cursos/edit.jsx`
- `tenant/cursos/index.jsx`
- `tenant/cursos/show.jsx`
- `tenant/dashboard.jsx`
- `tenant/erros/propina-pendente.jsx`
- `tenant/itens-pagaveis/show.jsx`
- `tenant/professores/aulas/show.tsx`
- `tenant/relatorio/resumo-geral.jsx`
- `tenant/settings/appearance.jsx`

## Limites

A análise não executou as páginas no browser e não consultou `route:list`; portanto, não confirma alinhamento visual do título, comportamento responsivo, ordem renderizada dos controlos nem acessibilidade real das rotas. Páginas que recebem título apenas por props partilhadas e componentes não locais podem ter informação adicional que não aparece na linha do módulo.

