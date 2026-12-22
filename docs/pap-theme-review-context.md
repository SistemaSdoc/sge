# Contexto do fluxo de revisão do tema PAP

Este documento é a memória de continuidade para alterações no fluxo de revisão,
correção e aprovação do tema PAP.

## Preferências e convenções do utilizador

- Não executar `npm run build` nem outro build frontend sem pedido explícito.
- Manter cada componente React num ficheiro próprio.
- Documentar variáveis e funções internas com notas curtas e claras em português de Portugal; evitar blocos extensos de documentação nos componentes.
- Preservar alterações já existentes no worktree que não façam parte da tarefa actual.

## Trabalho já realizado

- A página do tema passou a usar acordeões por secção; quando há correções, abre apenas as secções assinaladas.
- O conteúdo dos acordeões deixou de ter altura fixa, permitindo mostrar erros de validação por campo.
- A edição do tema usa o layout do grupo PAP. O painel de acções adapta-se ao mobile e fica sticky em ecrãs maiores.
- Na página do grupo, os alertas de revisão foram simplificados e o alerta “Tema aguarda aprovação do tutor” foi removido a pedido do utilizador.
- No dashboard mobile do aluno, o acesso ao horário e os dados de cada aula foram reorganizados para ficarem legíveis.
- O envio do tema à coordenação pelo tutor passou a usar um diálogo na própria página, com comentário opcional. O endpoint e a página antiga continuam no projecto.
- O estado actual do tema é apresentado no cabeçalho do grupo e na página editorial em todas as etapas, incluindo para a coordenação e para o aluno. Em caso de reprovação, a acção chama-se “Definir novo tema” e abre a página de edição.
- A lógica de correções por campo do tutor está separada em componentes:
  - `tema-documento.jsx` coordena o conteúdo dos acordeões.
  - `secao-correcao-tema.jsx` combina o histórico e o campo de entrada de uma secção.
  - `campo-correcao-tema.jsx` apresenta a caixa de texto e o erro de validação.
  - `historico-correcao-tema.jsx` apresenta as correções daquela secção.
  - `tema-correcoes.js` contém os campos partilhados e os helpers.
- A refatoração foi formatada com Prettier; o build não foi executado.

## Funcionamento actual das correções do tutor

Os campos permitidos são `tema_grupo`, `estudo_caso`, `problema`,
`objectivo_geral` e `objectivos_especificos`. A configuração em
`resources/js/pages/tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/components/tema-correcoes.js`
associa cada campo ao respectivo acordeão.

`TemaEditorial` usa `useForm` e submete as correções para o controller do tutor.
O `SolicitarCorrecoesTemaPapRequest` aceita um mapa `correcoes`, valida textos
com 10 a 2000 caracteres e exige pelo menos uma correção não vazia.
`DecisaoTemaTutorService::solicitarCorrecoes` cria uma revisão e os respectivos
registos por campo em `revisoes_tema_pap` e `correcoes_tema_pap`, actualiza o
estado e o histórico de aprovação e envia a notificação.

`TemaPapController` partilha a revisão activa com o tutor/aluno autorizado.
`TemaPapRevisaoResource` serializa o número da revisão e as entradas
`campo`/`comentario`. O estado usado para a revisão que aguarda os alunos é
`aguarda_correcao`.

## Estado actual da coordenação

A coordenação escreve as correções nos mesmos acordeões do tema, abaixo do
conteúdo de cada secção. A página editorial usa `TemaDocumento`; no detalhe de
grupo do colégio, o mesmo componente fica incorporado no separador de aprovação.
Os botões de aprovação e reprovação também usam confirmações na página actual,
partilhadas entre a página editorial da instituição e o separador do colégio.
A aprovação aceita um comentário opcional; a reprovação exige um motivo com
pelo menos 10 caracteres. As rotas GET dos antigos formulários continuam
disponíveis, mas os botões já não encaminham para elas.

As submissões usam os mesmos campos e validações do tutor, com endpoints
específicos para instituição e colégio. A recomendação geral deixou de ser
obrigatória: quando não é enviada, o serviço constrói o comentário do histórico
a partir das correções por campo. A revisão guarda `origem` (`tutor` ou
`coordenacao`), e o resource apresenta essa origem aos alunos. A coordenação
também recebe a revisão que aguarda validação quando abre o tema.

A migração
`database/migrations/tenant/2026_12_03_172842_add_origem_to_revisoes_tema_pap_table.php`
foi aplicada e verificada no tenant `itcl`. Antes de disponibilizar o código nos
outros tenants, executar a migração de tenant nesses ambientes.

Os testes direccionados foram actualizados, mas a execução de
`tests/Feature/GrupoPapTutorDecisionPagesTest.php` continua bloqueada pela
configuração existente: `RefreshDatabase` usa SQLite em memória sem carregar as
migrações tenant, falhando na criação da tabela `instituicoes` antes das
asserções. Pint e Prettier passaram; o build frontend não foi executado.
O `npm run types:check` também falha na configuração existente (`ignoreDeprecations:
6.0` não é aceite pelo TypeScript instalado); ao substituir esse valor na linha
de comando, surgem erros TypeScript noutros ficheiros, sem erros reportados nos
ficheiros desta alteração.

## Próximos passos

1. Corrigir ou adaptar o setup de testes para carregar o schema tenant e voltar
   a executar os testes direccionados.
2. Fazer verificação manual no tenant `itcl`: coordenação insere correções nos
   acordeões, aluno vê a origem e os comentários, e o reenvio mantém o ciclo de
   validação.
3. Executar as migrações tenant nos restantes ambientes antes da disponibilização.
   Não executar build sem autorização.

## Ficheiros de referência

- `resources/js/pages/tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/components/aprovacao-acoes.jsx`
- `resources/js/pages/tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/components/decisao-tema-acoes.jsx`
- `resources/js/pages/tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/components/tema-editorial.jsx`
- `resources/js/pages/tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/components/tema-documento.jsx`
- `resources/js/pages/tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/components/secao-correcao-tema.jsx`
- `resources/js/pages/tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/components/tema-correcoes.js`
- `app/Services/Tenant/Pap/Aprovacao/DecisaoTemaTutorService.php`
- `app/Services/Tenant/Pap/Aprovacao/DecisaoTemaCoordenacaoService.php`
- `app/Http/Controllers/Tenant/Pap/TemaPapController.php`
- `app/Http/Resources/Tenant/Pap/Tema/TemaPapRevisaoResource.php`
