# Varredura do backend: importação de notas históricas

**Âmbito:** leitura do código Laravel, migrations, rotas e ecrãs relacionados com o
preenchimento do histórico académico. Não foram alterados ficheiros de aplicação
nem consultados registos de uma base de dados tenant em execução.

As referências abaixo são caminhos relativos à raiz do repositório, acompanhados
das linhas relevantes.

## 1. Mapeamento das colunas

O ficheiro proposto não corresponde ao payload actual do endpoint. A aplicação
recebe `turma_aluno_id`, `periodo`, um mapa de notas indexado por `tdp_id` e uma
acção (`guardar`/`finalizar`); o endpoint de confirmação recebe `turma_id`.
Não existe actualmente um endpoint de importação que aceite as dez colunas do
Excel. (`app/Http/Controllers/Tenant/PreencherHistoricoController.php:110-122`,
`app/Http/Controllers/Tenant/PreencherHistoricoController.php:197-202`,
`routes/modules/historico-aluno.php:16-22`)

Na tabela, “obrigatória para o ficheiro” é uma recomendação para o formato
pretendido. “Validação actual” descreve apenas as regras que já existem no
fluxo web.

| Coluna Excel | Destino e valor persistido | Valor que o utilizador conhece | Obrigatória no ficheiro? | Validação actual no backend |
|---|---|---|---|---|
| `aluno` | Não é uma coluna de `notas`. Resolve `alunos.id`, usado em `turma_aluno.aluno_id`; a nota aponta para o vínculo `turma_aluno_id`. | Usar preferencialmente matrícula ou número de processo; BI pode ajudar a desambiguar. Nome sozinho não é chave segura. O perfil expõe nome, BI, matrícula e número de processo. (`app/Actions/Tenant/Aluno/PrepareAlunoShow.php:142-146`) | **Sim.** Recomenda-se um identificador único, não apenas nome. | O `store` não recebe `aluno`: o aluno vem da rota e o vínculo é conferido contra esse aluno; exige `turma_aluno_id` UUID existente. `confirmar` também autoriza o aluno da rota. Não existe regra para resolver matrícula/BI/nome a partir do Excel. (`app/Http/Controllers/Tenant/PreencherHistoricoController.php:110-135`, `app/Http/Controllers/Tenant/PreencherHistoricoController.php:197-202`) |
| `classe` | Não fica directamente em `notas`. Resolve `curso_classe.classe_id`, contextualizado pelo curso tutelado; também identifica as disciplinas e a turma compatíveis. | Nome da classe, como “11.ª Classe”. O perfil mostra as classes históricas em falta. (`app/Services/Tenant/PreencherHistoricoService.php:24-31`, `app/Services/Tenant/PreencherHistoricoService.php:108-112`) | **Sim.** | Não é um campo recebido em `store`. A classe escolhida em `confirmar` é validada indirectamente: o `turma_id` deve pertencer ao curso e a uma classe pendente. (`app/Http/Controllers/Tenant/PreencherHistoricoController.php:201-228`) |
| `ano_lectivo` | Resolve o registo central `ano_lectivos.id`; a turma guarda `turmas.ano_lectivo_id` e o vínculo histórico guarda `turma_aluno.ano_lectivo_id`. A tabela `notas` não tem ano lectivo próprio. | Nome visível, por exemplo `2024/2025`. O modelo central constrói o nome a partir de `ano_inicio`; o modal mostra anos inactivos disponíveis. (`app/Models/Central/AnoLectivo.php:12-39`, `app/Actions/Tenant/Aluno/PrepareAlunoShow.php:89-96`) | **Sim.** | Não é enviado ao `store` nem directamente a `confirmar`; a turma seleccionada fornece o ano. A lista do modal é filtrada para `activo = false` e limitada aos cinco anos mais recentes por `data_fim`. (`app/Actions/Tenant/Aluno/PrepareAlunoShow.php:89-96`, `app/Http/Controllers/Tenant/PreencherHistoricoController.php:201-228`) |
| `turno` | Resolve `turnos.id` via `curso_classe_turno.turno_id`. Não é coluna de `notas`. | Nome de turno, como “Manhã” ou “Tarde”. O modal apresenta o nome. (`app/Http/Controllers/Tenant/PreencherHistoricoController.php:35-56`; `resources/js/pages/tenant/preencher-historico/components/preencher-modal.jsx:163-188`) | **Sim**, para restringir a turma e o currículo. | Não é recebido por `store`. O fluxo web filtra opções de turno pela classe e a turma pelo ano/turno; no `confirmar`, a validade é comprovada através do `turma_id` e do curso/classe, não por uma regra sobre o texto do turno. (`app/Actions/Tenant/Aluno/PrepareAlunoShow.php:99-134`, `app/Http/Controllers/Tenant/PreencherHistoricoController.php:201-228`) |
| `trimestre` | `notas.periodo` (inteiro/tinyint). | Número ou rótulo “1.º”, “2.º”, “3.º Trimestre”. | **Sim.** Aceitar apenas 1, 2 ou 3 para este fluxo. | `required|integer|in:1,2,3`. A coluna da migration é `tinyInteger`; não há CHECK de intervalo no schema. O serviço de notas também tem período 4 para recurso, mas o controlador de histórico não o aceita. (`app/Http/Controllers/Tenant/PreencherHistoricoController.php:114-122`; `database/migrations/tenant/2026_06_01_125810_create_notas_table.php:20`) |
| `disciplina` | Resolve `disciplinas.id`, ligado a `classe_turno_disciplina.disciplina_id`; a nota guarda `turma_disciplina_professor_id`, não `disciplina_id`. O TDP identifica a turma, a disciplina curricular e o professor. | Nome e, idealmente, sigla da disciplina; a grelha actual mostra ambos. (`resources/js/pages/tenant/preencher-historico/components/lancamentos-table.jsx:255-260`) | **Sim.** Deve ser resolvida dentro do curso, classe, turno, ano e turma seleccionados, nunca apenas pelo texto. | O endpoint recebe o `tdp_id` como chave interna do mapa `notas`. Confere que os TDPs enviados pertencem à turma, mas não aceita ou resolve nome de disciplina. (`app/Http/Controllers/Tenant/PreencherHistoricoController.php:107-108`, `app/Http/Controllers/Tenant/PreencherHistoricoController.php:135-141`) |
| `mac` | `notas.mac` (decimal, anulável). | Nota numérica. | **Obrigatória para uma nota completa**; hoje pode ficar vazia. | `nullable|numeric|min:0|max:20`. O schema permite `NULL` e não impõe intervalo. (`app/Http/Controllers/Tenant/PreencherHistoricoController.php:118`, `database/migrations/tenant/2026_06_01_125810_create_notas_table.php:30`) |
| `npp` | `notas.nota_prova_professor` (decimal, anulável). | Nota numérica. | **Obrigatória para uma nota completa**; hoje pode ficar vazia. | `nullable|numeric|min:0|max:20`; coluna anulável, sem CHECK. (`app/Http/Controllers/Tenant/PreencherHistoricoController.php:119`, `database/migrations/tenant/2026_06_01_125810_create_notas_table.php:31`) |
| `npt` | `notas.nota_prova_trimestral` (decimal, anulável). | Nota numérica. | **Obrigatória para uma nota completa**; hoje pode ficar vazia. | `nullable|numeric|min:0|max:20`; coluna anulável, sem CHECK. (`app/Http/Controllers/Tenant/PreencherHistoricoController.php:120`, `database/migrations/tenant/2026_06_01_125810_create_notas_table.php:32`) |
| `faltas` | `notas.faltas` (integer, default 0). | Número inteiro de faltas. | **Sim**, mesmo quando o valor é zero; deixar vazio não equivale necessariamente a zero. | `nullable|integer|min:0`; sem máximo na validação. A migration define `integer()->default(0)`. (`app/Http/Controllers/Tenant/PreencherHistoricoController.php:121`, `database/migrations/tenant/2026_06_01_125810_create_notas_table.php:21`) |

O `store` exige também `notas` como array e `accao` como `guardar` ou
`finalizar`. A finalização actual apenas exige que haja pelo menos um valor
preenchido no conjunto enviado, não que todas as componentes de todas as
disciplinas estejam preenchidas. (`app/Http/Controllers/Tenant/PreencherHistoricoController.php:114-154`)

Não foi localizado um Form Request específico para este fluxo: a validação é
inline no controlador. Não há validação actual para os nomes/textos das colunas
Excel porque esse importador ainda não existe.

## 2. Resolução de dependências

```text
Instituição
└── InstituicaoCurso ── Curso (catálogo central)
    └── CursoTutelado
        └── CursoClasse ── Classe
            └── CursoClasseTurno ── Turno
                ├── ClasseTurnoDisciplina ── Disciplina (catálogo central)
                │   └── TurmaDisciplinaProfessor ── Professor (pode ser nulo)
                │       └── Nota
                └── Turma ── AnoLectivo (catálogo central)
                    └── TurmaAluno ── Aluno
                        └── Nota

Aluno
└── Inscricao ── Candidato
    ├── CursoClasseTurno
    └── AnoLectivo
```

As ligações de catálogo e currículo são criadas/configuradas previamente pela
instituição; não são geradas pelo lançamento de histórico. As migrations mostram
as ligações entre instituição, curso tutelado, classe, turno e disciplinas
(`database/migrations/tenant/0002_06_01_122213_create_instituicoes_table.php:50-103`).
A turma precisa existir para a combinação turno/classe e ano
(`database/migrations/tenant/2026_06_01_125641_create_professores_alunos_table.php:23-33`).
A atribuição TDP associa turma, disciplina curricular e professor
(`database/migrations/tenant/2026_06_01_125641_create_professores_alunos_table.php:36-44`).

Do lado do aluno, a inscrição liga candidato, ano e curso/classe/turno; o aluno
liga-se a uma inscrição e instituição. (`database/migrations/tenant/2026_06_01_125720_create_inscricoes_table.php:14-49`)

Os modelos declaram estas mesmas relações: `Instituicao` relaciona-se com cursos
e cursos tutelados; `Turma` com currículo, TDPs, vínculos e ano; `TurmaAluno`
com aluno, turma, notas e ano; `Nota` pertence ao vínculo e ao TDP; e `PautaStatus`
pertence ao TDP. `Classe`, `Turno`, `Professor` e `TurmaDisciplinaProfessor`
expõem as relações curriculares correspondentes. (`app/Models/Tenant/Instituicao.php:60-77`,
`app/Models/Tenant/Classe.php:17-26`, `app/Models/Tenant/Turno.php:18-25`,
`app/Models/Tenant/Turma.php:36-89`, `app/Models/Tenant/TurmaAluno.php:36-51`,
`app/Models/Tenant/Nota.php:26-55`, `app/Models/Tenant/PautaStatus.php:8-32`,
`app/Models/Tenant/Professor.php:51-91`,
`app/Models/Tenant/TurmaDisciplinaProfessor.php:19-40`,
`app/Models/Central/Curso.php:20-24`,
`app/Models/Central/Disciplina.php:21-25`,
`app/Models/Central/AnoLectivo.php:13-17`)

**O que o fluxo cria automaticamente:**

1. Ao confirmar uma turma preexistente, `criarTurmaAlunoHistorico()` cria um
   vínculo `turma_aluno` com `is_historico = true`, `activo = true`,
   `situacao = concluido` e ano herdado da turma. Reutiliza um vínculo histórico
   vazio existente. Não cria instituição, curso, classe, turno, turma, disciplina
   ou TDP. (`app/Services/Tenant/PreencherHistoricoService.php:280-324`)
2. No lançamento, `NotaService::lancarNotas()` usa `firstOrNew` pela combinação
   aluno/turma, TDP e período, cria ou actualiza a nota e calcula a média
   trimestral; após existirem os três trimestres com média, calcula a média final.
   (`app/Services/Tenant/NotaService.php:88-104`,
   `app/Services/Tenant/NotaService.php:172-185`,
   `app/Services/Tenant/NotaService.php:198-251`)

**Implicação para as colunas propostas:** não há coluna `turma`/secção no
ficheiro. Porém, a disciplina só chega à nota por um TDP pertencente a uma turma,
e podem existir várias turmas para o mesmo ano/classe/turno. Se a importação
continuar a usar o modelo actual, terá de exigir turma/secção ou rejeitar casos
em que a correspondência de turma e TDP não seja única. Uma alternativa é
conceber um modelo de histórico que não dependa de uma turma operativa. A
existência prévia de turma/TDP é confirmada pelo controlador, que lista TDPs da
turma antes do lançamento. (`app/Http/Controllers/Tenant/PreencherHistoricoController.php:50-72`)

**Autorização:** a página e o `store` usam `manageHistorico`; a policy permite
super-admin, certos papéis institucionais com `alunos.update`, ou utilizadores
com `historico.manage` e acesso ao curso como secretário atribuído/coordenador.
O controlador também autoriza a confirmação da turma pelo mesmo fluxo.
(`app/Policies/Tenant/AlunoPolicy.php:77-110`,
`app/Http/Controllers/Tenant/PreencherHistoricoController.php:31-33,114-115,197-202`)

## 3. Campos que o utilizador não consegue fornecer

Os IDs são UUID internos. O ficheiro deve conter chaves naturais e o serviço de
importação deve resolvê-las dentro do contexto institucional do utilizador.

| Campo interno | Como deve ser resolvido no servidor |
|---|---|
| `instituicao_id` | Usar a instituição/tenant autorizada no contexto da sessão, e confirmar que o curso/aluno lhe pertence; não aceitar instituição arbitrária enviada no Excel. |
| `aluno_id` / `inscricao_id` / `candidato_id` | Resolver por matrícula, número de processo ou BI; verificar a inscrição associada e o curso. Nome pode ser apresentado como confirmação, mas não deve ser identificador primário. O aluno tem relação `inscricao`; a inscrição tem candidato. (`app/Models/Tenant/Aluno.php:248`, `app/Models/Tenant/Inscricao.php:33-49`) |
| `curso_id`, `instituicao_curso_id`, `curso_tutelado_id` | Obter pelas relações existentes do aluno/inscrição e validar o âmbito; não pedir IDs. (`app/Actions/Tenant/Aluno/PrepareAlunoShow.php:154-156`; `app/Models/Tenant/CursoTutelado.php:29-35`) |
| `classe_id`, `curso_classe_id` | Resolver `classe` no curso tutelado do aluno e validar que é uma classe anterior permitida. `classe.nome` sozinho pode não identificar o registo curricular do aluno. |
| `turno_id`, `curso_classe_turno_id` | Resolver o turno dentro do `curso_classe` escolhido; depois confirmar que a turma se liga a essa combinação. |
| `ano_lectivo_id` | Resolver o nome normalizado do ano no catálogo central; confirmar que existe e que pode ser usado. Não assumir que um UUID do Excel seja válido. |
| `turma_id` | Resolver por curso/classe/turno/ano e, se necessário, pelo nome da turma/secção. Como a coluna `turma` não foi proposta, esta resolução pode não ser única. |
| `disciplina_id`, `classe_turno_disciplina_id` | Resolver o nome/sigla no plano curricular da classe/turno/ano seleccionados; verificar que pertence à turma. O catálogo de disciplinas é central. (`app/Models/Central/Disciplina.php:18-25`; `app/Models/Tenant/ClasseTurnoDisciplina.php:28-40`) |
| `professor_id`, `turma_disciplina_professor_id` (`tdp_id`) | Procurar o TDP da turma e da disciplina curricular resolvidas. O professor não é uma coluna do ficheiro; o TDP pode ter professor nulo após a migration de alteração de nulabilidade. (`app/Models/Tenant/TurmaDisciplinaProfessor.php:25-40`; `database/migrations/tenant/2026_09_18_133553_make_professor_id_nullable_in_turma_disciplina_professor.php:12-22`) |
| `turma_aluno_id` | Resolver ou criar o vínculo histórico do aluno com a turma; no fluxo actual o sistema cria-o ao confirmar a turma. |
| `nota.id` | Gerar no servidor. A unicidade é definida pela combinação vínculo/TDP/período. |
| `media_trimestral`, `media_final`, `situacao_trimestral`, `situacao_anual` | Calcular no servidor a partir das componentes e regras académicas; não aceitar como valores independentes sem um modo explícito de importação de médias históricas. |
| `is_historico`, `is_rascunho`, `PautaStatus.status` | Controlar pelo workflow. O sistema marca o vínculo histórico e gere rascunho/finalização; não pedir estes flags no Excel. |

**Importante:** a migration inicial exige professor e a posterior torna o campo
nullable; confirme que ambas estão aplicadas no tenant em produção.
(`database/migrations/tenant/2026_06_01_125641_create_professores_alunos_table.php:36-44`,
`database/migrations/tenant/2026_09_18_133553_make_professor_id_nullable_in_turma_disciplina_professor.php:12-22`)

## 4. Onde o utilizador encontra os dados

| Coluna | Ecrã/listagem/exportação actual | Limitação |
|---|---|---|
| `aluno` | Perfil do aluno mostra nome, BI, matrícula e número de processo; a listagem mostra o nome e contexto de classe/turno. (`app/Actions/Tenant/Aluno/PrepareAlunoShow.php:142-146`; `resources/js/pages/tenant/alunos/components/show/aluno-detalhes.jsx:34-56,104`) | O nome pode repetir-se. A lista de alunos não é um modelo de importação histórica. |
| `classe` | O alerta no perfil mostra as classes em falta; o modal apresenta essas classes pelo nome. (`app/Services/Tenant/PreencherHistoricoService.php:108-112`; `resources/js/pages/tenant/preencher-historico/components/preencher-modal.jsx:133-153`) | O alerta não resolve por si só qual turma/ano de origem usar. |
| `ano_lectivo` | O modal de início do histórico mostra as opções disponíveis; o perfil também apresenta o ano da turma seleccionada. (`app/Actions/Tenant/Aluno/PrepareAlunoShow.php:89-96`; `resources/js/pages/tenant/preencher-historico/components/preencher-modal.jsx:112-125`) | O modal lista os cinco anos inactivos mais recentes por `data_fim`; não há garantia de que inclua um ano mais antigo. |
| `turno` | O modal mostra turnos possíveis para a classe. (`app/Actions/Tenant/Aluno/PrepareAlunoShow.php:99-114`; `resources/js/pages/tenant/preencher-historico/components/preencher-modal.jsx:163-188`) | É uma lista dependente do curso/classe; não é um catálogo livre. |
| `trimestre` | A página de lançamento apresenta 1.º, 2.º e 3.º trimestre. (`resources/js/pages/tenant/preencher-historico/components/lancamentos-table.jsx:192-199`) | O período 4/recurso não faz parte deste formulário. |
| `disciplina` | A grelha histórica mostra nome e sigla das disciplinas da turma seleccionada. (`app/Http/Controllers/Tenant/PreencherHistoricoController.php:50-72`; `resources/js/pages/tenant/preencher-historico/components/lancamentos-table.jsx:255-260`) | Não existe um catálogo para importação que mostre o mapeamento de nomes diferentes para a mesma disciplina. |
| `mac`, `npp`, `npt`, `faltas` | A grelha histórica permite lançar os quatro valores; “Minhas notas” apresenta notas trimestrais ao aluno quando visíveis. (`resources/js/pages/tenant/preencher-historico/components/lancamentos-table.jsx:234-238,264-341`; `app/Services/Tenant/NotaAlunoService.php:191-218`) | A consulta de “Minhas notas” filtra por `PautaStatus`; notas históricas sem estado correspondente podem não aparecer (ver secção 7). |

O SGE tem exportações Excel de pautas trimestrais e mini-pautas, mas são
exportações, não modelos de importação de histórico. As rotas de pauta expõem
exportar pauta/mini-pauta; as rotas de histórico apenas têm GET de lançamento e
POST de gravação/confirmação. (`routes/modules/pautas.php:21-29`,
`routes/modules/historico-aluno.php:16-22`)

Na pasta `app/Imports/` foi localizada uma implementação de importação de
utilizadores (`UsersImport.php`), não de notas. (`app/Imports/UsersImport.php:1-23`)

## 5. Casos problemáticos

1. **Disciplina por nome:** o catálogo central impõe nome único exacto, mas
   diferenças de grafia, abreviaturas e nomes curriculares distintos continuam
   possíveis. A associação relevante é a disciplina no plano
   curso/classe/turno/ano, não apenas `disciplinas.nome`. Há unique em
   `classe_turno_disciplina` para turno curricular + disciplina + ano, mas não
   unique composto no TDP para turma + disciplina; uma disciplina pode produzir
   mais de um TDP e tornar o `tdp_id` ambíguo.
   (`database/migrations/2026_09_16_081631_create_disciplinas_table.php:14-22`,
   `database/migrations/tenant/0002_06_01_122213_create_instituicoes_table.php:92-103`,
   `database/migrations/tenant/2026_06_01_125641_create_professores_alunos_table.php:36-44`)
2. **Turma histórica inexistente:** o fluxo não cria turmas; o modal lista turmas
   configuradas para ano/turno e instituição. Se não existir, não há como
   confirmar o vínculo histórico pelo caminho actual. (`app/Services/Tenant/PreencherHistoricoService.php:255-275`,
   `app/Services/Tenant/PreencherHistoricoService.php:280-324`)
3. **Várias turmas/secções:** turma é identificada por nome dentro da combinação
   `curso_classe_turno_id + ano_lectivo_id`; o mesmo rótulo pode repetir-se em
   outros turnos/anos, e a coluna `turma` não consta do ficheiro proposto.
   (`database/migrations/tenant/2026_06_01_125641_create_professores_alunos_table.php:23-33`)
4. **Mais de uma inscrição no ano:** a migration não cria unique por
   `candidato_id + ano_lectivo_id`; o modelo `Candidato` declara uma relação
   `hasOne` para inscrições, mas isso não impede múltiplas linhas no banco. A
   migration de `alunos` também não define `inscricao_id` como unique. Confirmar
   os dados existentes antes de resolver por nome ou BI sem matrícula.
   (`database/migrations/tenant/2026_06_01_125720_create_inscricoes_table.php:14-34`;
   `app/Models/Tenant/Candidato.php:58-68`)
5. **Matrícula, BI e âmbito de unicidade:** `alunos.matricula` tem unique simples
   dentro da base tenant; não é unique por instituição na própria constraint.
   `alunos.numero_processo` é unique composto por `instituicao_id +
   numero_processo`. `candidatos.bi` tem unique simples no tenant. O BI em
   `users` também é unique, em tabela separada. Isto não prova unicidade entre
   tenants/bases diferentes. Soft delete não remove a constraint, pelo que
   reutilizar um valor apagado pode continuar bloqueado.
   (`database/migrations/tenant/2026_06_01_125720_create_inscricoes_table.php:33-49`,
   `database/migrations/tenant/0006_01_01_000000_create_users_table.php:14-20,50-58`,
   `database/migrations/tenant/2026_10_08_090617_add_soft_deletes_to_user_tables.php:8-17`)
6. **Ano lectivo sem registo ou muito antigo:** `ano_lectivos` é central e tem
   unique por `ano_inicio`. A tabela local antiga foi removida e as FKs locais
   para o ano central foram explicitamente eliminadas; portanto, um UUID de ano
   inválido ou inexistente pode não ser travado por FK nas tabelas tenant. O
   importador deve procurar o ano central e rejeitar ausências/ambiguidades.
   (`database/migrations/2026_09_16_000001_create_central_ano_lectivos_table.php:11-21`,
   `database/migrations/2026_09_16_000006_enforce_unique_central_ano_inicio.php:44-46`,
   `database/migrations/tenant/2026_09_16_000002_remove_local_ano_lectivo_foreign_keys.php:8-34`,
   `database/migrations/tenant/2026_09_16_000003_drop_local_ano_lectivos_table.php:7-12`)
7. **Finalizado em `Nota` versus `PautaStatus`:** o histórico marca `Nota.is_rascunho`
   como falso e retorna sem criar `PautaStatus`. A consulta de notas visíveis usa
   `PautaStatus`, não `Nota.is_rascunho`; a visibilidade pode falhar para um
   TDP/período sem status. Se existir status partilhado de uma pauta regular para
   o mesmo TDP, o resultado pode ser diferente. (`app/Http/Controllers/Tenant/PreencherHistoricoController.php:168-184`,
   `app/Services/Tenant/NotaAlunoService.php:107-133`)
8. **Linhas vazias e finalização:** os campos da nota são todos nullable e a
   finalização exige apenas algum valor em qualquer disciplina. O serviço de
   “completo” compara número de linhas não-rascunho com número de TDPs, não
   confirma que MAC/NPP/NPT estejam preenchidos. (`app/Http/Controllers/Tenant/PreencherHistoricoController.php:114-154`,
   `app/Services/Tenant/PreencherHistoricoService.php:182-205`,
   `database/migrations/tenant/2026_06_01_125810_create_notas_table.php:20-34`)
9. **Actualização de notas já finalizadas:** o serviço usa `firstOrNew` e não há,
   no caminho observado, bloqueio explícito para alterar uma nota histórica já
   finalizada. A unique da nota evita duplicação, mas não protege contra
   substituição de valores numa nova submissão. Requer decisão de negócio e
   verificação em teste. (`app/Services/Tenant/NotaService.php:172-185`,
   `app/Http/Controllers/Tenant/PreencherHistoricoController.php:159-170`)
10. **Professor/TDP:** o TDP inicial exige professor, mas uma migration posterior
    torna `professor_id` nullable. Ainda assim, a nota exige um `tdp_id`; se a
    configuração curricular/TDP estiver ausente, o importador não consegue
    gravar pela estrutura actual. (`database/migrations/tenant/2026_06_01_125641_create_professores_alunos_table.php:36-44`,
    `database/migrations/tenant/2026_09_18_133553_make_professor_id_nullable_in_turma_disciplina_professor.php:12-22`,
    `database/migrations/tenant/2026_06_01_125810_create_notas_table.php:16-19`)

## 6. Constraints e índices relevantes

As constraints abaixo são as definidas pelas migrations do repositório; as
migrations locais removem algumas FKs de ano lectivo para permitir o catálogo
central.

| Tabela(s) | Constraint/índice relevante | Soft delete? | Referência |
|---|---|---:|---|
| `instituicoes` | UUID PK. | Sim. | `database/migrations/tenant/0002_06_01_122213_create_instituicoes_table.php:14-27` |
| `cursos` (central) | UUID PK; `nome` era unique, mas a migration de soft delete remove esse unique. | Sim. | `database/migrations/2026_09_08_125645_create_cursos_table.php:14-20`; `database/migrations/2026_09_08_150000_add_soft_deletes_to_cursos_table.php:9-15` |
| `ano_lectivos` (central) | UUID PK; unique `ano_inicio` actual. | Sim. | `database/migrations/2026_09_16_000001_create_central_ano_lectivos_table.php:11-21`; `database/migrations/2026_09_16_000006_enforce_unique_central_ano_inicio.php:44-46` |
| `disciplinas` (central) | UUID PK; unique `nome`. | Sim; o unique continua a existir para nomes soft-deleted. | `database/migrations/2026_09_16_081631_create_disciplinas_table.php:14-22` |
| `classes`, `turnos` | UUID PK; não há unique em `nome` na migration consultada. | Não. | `database/migrations/tenant/0001_06_01_121708_create_classes_turnos_disciplinas_table.php:15-28` |
| `professores` | FK para `users`; sem unique funcional declarado na migration consultada. | Sim, adicionado posteriormente. | `database/migrations/tenant/2026_06_01_125641_create_professores_alunos_table.php:14-21`; `database/migrations/tenant/2026_10_08_090617_add_soft_deletes_to_user_tables.php:8-17` |
| `instituicao_curso` | FKs para `cursos` e `instituicoes`; sem unique para o par na migration consultada. | Não. | `database/migrations/tenant/0002_06_01_122213_create_instituicoes_table.php:50-57` |
| `curso_tutelado` | FK para `instituicao_curso` e instituição tutora; sem unique explícito. | Não. | `database/migrations/tenant/0002_06_01_122213_create_instituicoes_table.php:60-69` |
| `curso_classe`, `curso_classe_turno` | FKs para curso tutelado/classe/nível e turno/curso-classe; sem unique explícito. | Não. | `database/migrations/tenant/0002_06_01_122213_create_instituicoes_table.php:72-89` |
| `classe_turno_disciplina` | FK para curso-classe-turno; unique `(curso_classe_turno_id, disciplina_id, ano_lectivo_id)`. Sem FK activo para `disciplina_id` no catálogo central após migração de centralização; FKs de ano foram removidas. | Não. | `database/migrations/tenant/0002_06_01_122213_create_instituicoes_table.php:92-103`; `database/migrations/tenant/2026_09_16_081632_drop_disciplinas_table_from_tenants.php:20-59`; `database/migrations/tenant/2026_09_16_000002_remove_local_ano_lectivo_foreign_keys.php:8-34` |
| `turmas` | FKs para curso-classe-turno e ano; unique `(curso_classe_turno_id, ano_lectivo_id, nome)`. FK de ano removida pela migração de centralização. | Não. | `database/migrations/tenant/2026_06_01_125641_create_professores_alunos_table.php:23-33`; `database/migrations/tenant/2026_09_16_000002_remove_local_ano_lectivo_foreign_keys.php:8-34` |
| `turma_disciplina_professor` | FKs para `classe_turno_disciplina`, `professores` e `turmas`; sem unique para turma/disciplina/professor. `professor_id` passou a nullable. | Não. | `database/migrations/tenant/2026_06_01_125641_create_professores_alunos_table.php:36-44`; `database/migrations/tenant/2026_09_18_133553_make_professor_id_nullable_in_turma_disciplina_professor.php:12-22` |
| `inscricoes` | FKs para candidato, curso-classe-turno e ano; sem unique candidato/ano. A FK de ano foi removida depois. | Não na migration consultada. | `database/migrations/tenant/2026_06_01_125720_create_inscricoes_table.php:14-24`; `database/migrations/tenant/2026_09_16_000002_remove_local_ano_lectivo_foreign_keys.php:8-34` |
| `alunos` | FK para inscrição, user e instituição; matrícula unique simples; número de processo unique composto com instituição. | Sim, adicionado posteriormente. | `database/migrations/tenant/2026_06_01_125720_create_inscricoes_table.php:27-49`; `database/migrations/tenant/2026_10_08_090617_add_soft_deletes_to_user_tables.php:8-17` |
| `turma_aluno` | FKs para turma e aluno; `is_historico` default false; sem unique aluno/turma e sem soft delete. Campo `ano_lectivo_id` é nullable; FK removida pela migração de centralização. | Não. | `database/migrations/tenant/2026_06_01_125720_create_inscricoes_table.php:52-61`; `database/migrations/tenant/2026_08_01_072923_add_ano_lectivo_id_to_turma_aluno_table.php:14-16`; `database/migrations/tenant/2026_09_16_000002_remove_local_ano_lectivo_foreign_keys.php:8-34` |
| `notas` | FKs para `turma_aluno` e TDP; unique `(turma_aluno_id, turma_disciplina_professor_id, periodo)`. Não há CHECK de intervalo para período/notas nem soft delete. | Não. | `database/migrations/tenant/2026_06_01_125810_create_notas_table.php:14-41` |
| `pauta_status` | FK para TDP; unique `(turma_disciplina_professor_id, periodo)`; não é por aluno. Sem soft delete. | Não. | `database/migrations/tenant/2026_07_31_104241_create_pauta_status_table.php:14-25` |
| `candidatos` | BI e número de estudante foram criados unique; número de estudante tornou-se nullable, mantendo índice unique. | Sim, adicionado a candidatos e alunos pela migration de soft deletes. | `database/migrations/tenant/0006_01_01_000000_create_users_table.php:50-58`; `database/migrations/tenant/2026_09_17_151910_alter_candidatos_minimal_inscricao.php:10-15`; `database/migrations/tenant/2026_10_08_090617_add_soft_deletes_to_user_tables.php:8-17` |

Os índices únicos relevantes também funcionam como índices de procura nas
respectivas combinações. Não foi feita análise de `EXPLAIN` nem do schema
efectivamente aplicado em cada tenant; as constraints em runtime podem divergir
se as migrations ainda não tiverem sido aplicadas.

## 7. Distinção entre histórico e matrícula normal

- `turma_aluno.is_historico` distingue o vínculo histórico de um vínculo regular.
  A migration define `false` por omissão; `criarTurmaAlunoHistorico()` cria um
  novo vínculo com `true`, sem alterar a matrícula regular. O teste comprova que
  os IDs são diferentes e que o vínculo regular continua com `false`.
  (`database/migrations/tenant/2026_06_01_125720_create_inscricoes_table.php:52-61`,
  `app/Services/Tenant/PreencherHistoricoService.php:280-324`,
  `tests/Feature/PreencherHistoricoServiceTest.php:132-161`)
- `Nota.is_rascunho` é um estado por nota e começa `true`. O controlador grava
  notas através do serviço e depois marca todas as notas daquele aluno/período
  como rascunho ou finalizadas. O serviço de histórico considera completo quando
  existem notas `is_rascunho = false` para todos os TDPs e períodos 1–3.
  (`database/migrations/tenant/2026_06_01_125810_create_notas_table.php:27`,
  `app/Http/Controllers/Tenant/PreencherHistoricoController.php:159-174`,
  `app/Services/Tenant/PreencherHistoricoService.php:182-205`)
- A pauta normal tem também `PautaStatus`, que é um registo por TDP/período
  compartilhado pela pauta, não por aluno. No caminho de finalização normal, o
  controlador cria/actualiza esse estado; no caminho histórico retorna antes
  disso. (`app/Http/Controllers/Tenant/PreencherHistoricoController.php:172-184`,
  `database/migrations/tenant/2026_07_31_104241_create_pauta_status_table.php:14-25`)
- **Inconsistência a tratar:** `NotaAlunoService::notaVisivelParaAluno()` mostra
  períodos 1–3 apenas quando há um `PautaStatus` que não seja rascunho. Não
  consulta `Nota.is_rascunho`. Como o fluxo histórico não cria esse status, as
  notas históricas podem ficar escondidas na página do aluno, salvo se existir
  status correspondente por outra operação. (`app/Services/Tenant/NotaAlunoService.php:107-133`)
- O formulário histórico só aceita períodos 1–3, enquanto `NotaService` também
  conhece o período 4 como recurso; não se deve importar recurso neste fluxo sem
  uma decisão e validação próprias. (`app/Http/Controllers/Tenant/PreencherHistoricoController.php:114-122`,
  `app/Services/Tenant/NotaService.php:127-140`)

## Lacunas

1. **Sem base de dados consultada:** não confirmei se os tenants em uso têm
   turmas, disciplinas, TDPs, anos ou duplicados concretos. É necessário validar
   o tenant alvo e o estado real das migrations antes de definir os mapeamentos.
2. **Sem importador de notas existente:** o código consultado tem rotas de
   lançamento manual e exportações de pauta, mas não uma rota/importação Excel
   de notas históricas. Portanto as regras para mapear nomes do ficheiro,
   tratamento de duplicados e política de erro parcial ainda não existem.
3. **A coluna `turma` falta no formato proposto:** a estrutura actual requer um
   `TurmaAluno` e um TDP associado a turma. Deve-se decidir se se acrescenta a
   turma/secção à folha ou se se desacopla o histórico de uma turma operativa.
4. **Registos de alunos por candidato:** o schema permite várias inscrições por
   candidato/ano e o modelo declara `hasOne`; só uma consulta dos dados actuais
   pode determinar a frequência e a regra de desempate necessária.
5. **Visibilidade após finalização histórica:** a divergência `is_rascunho` /
   `PautaStatus` deve ser verificada com um teste funcional no tenant e com o
   comportamento pretendido para “Minhas notas”.
6. **Grau de detalhe da fonte:** não foi confirmado se as pautas que a secretaria
   possui têm sempre MAC, NPP, NPT e faltas por trimestre. Se algumas fontes
   contiverem apenas médias finais, será necessário definir um formato separado
   de histórico parcial, sem inventar componentes.
7. **Unicidade entre instituições/tenants:** as migrations definem constraints
   em cada base; não confirmei se os tenants correspondem um-a-um a instituições
   em todos os ambientes nem se há sincronização de matrícula/BI entre bases.
8. **Professor nulo e TDP duplicado:** foi confirmada a migration que permite
   `professor_id` nulo, mas a presença concreta de TDPs sem professor ou de
   múltiplos TDPs para a mesma turma/disciplina depende dos dados tenant.
9. **Migration de professor:** a referência funcional encontrada é
   `database/migrations/tenant/2026_09_18_133553_make_professor_id_nullable_in_turma_disciplina_professor.php`;
   recomenda-se confirmar no repositório/aplicação a linha exacta e o estado de
   aplicação dessa migration antes de usar a nulabilidade como garantia de
   runtime.
