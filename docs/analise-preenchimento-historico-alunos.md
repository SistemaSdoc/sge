# Análise do preenchimento do histórico académico

## Objectivo

Avaliar como o SGE trata a entrada de notas anteriores para alunos matriculados numa
classe superior à inicial, por exemplo alunos que entram na 11.ª, 12.ª ou 13.ª
classe e precisam do histórico das classes anteriores.

A análise considera o fluxo actual, os custos operacionais e as alternativas
adequadas à realidade de uma instituição angolana.

## Como funciona actualmente

### Deteção das classes em falta

Quando o utilizador autorizado abre o perfil de um aluno, o
`PreencherHistoricoService` determina a classe actual e identifica as classes
anteriores dentro do mesmo curso tutelado.

O serviço:

- compara pela ordem da classe, procurando classes com ordem inferior à actual;
- tenta obter a sequência a partir das associações curso/classe do curso tutelado;
- usa como fallback classes já presentes em vínculos anteriores do aluno;
- usa um segundo fallback baseado na instituição, para certos cenários de colégio;
- devolve cada classe pendente como:
  - sem vínculo histórico;
  - em curso;
  - completa e finalizada.

Esta lógica está em
`app/Services/Tenant/PreencherHistoricoService.php` e é apresentada no perfil do
aluno por `app/Actions/Tenant/Aluno/PrepareAlunoShow.php`.

### Associação da turma histórica

Para uma classe sem vínculo histórico, o utilizador precisa seleccionar:

1. ano lectivo;
2. classe;
3. turno;
4. turma existente.

O modal `resources/js/pages/tenant/preencher-historico/components/preencher-modal.jsx`
implementa esta sequência. Ao confirmar,
`PreencherHistoricoController::confirmar()` cria um novo `TurmaAluno` associado
à turma escolhida, com `is_historico = true`, em vez de reutilizar a matrícula
regular.

O serviço impede normalmente a recriação quando já existem notas, mas reutiliza
um vínculo histórico vazio.

Esta separação protege o cálculo actual contra a mistura entre matrículas
normais e notas históricas. Também existe uma cobertura de regressão em
`tests/Feature/PreencherHistoricoServiceTest.php`.

### Lançamento das notas

A página de lançamento em
`resources/js/pages/tenant/preencher-historico/create.jsx` usa uma matriz de
disciplinas x campos académicos:

- MAC;
- NPP;
- NPT;
- faltas;
- MT calculada no lado do serviço.

O utilizador selecciona um trimestre de 1 a 3 e repete o preenchimento para cada
disciplina. O botão permite guardar como rascunho ou finalizar o trimestre.

`NotaService::lancarNotas()` grava uma linha em `notas` para cada combinação:

- vínculo turma/aluno;
- disciplina/professor;
- período.

O cálculo actual faz:

- média trimestral = `(MAC + NPP + NPT) / 3`;
- situação trimestral por média e faltas;
- média anual depois dos três trimestres;
- situação anual APTO, N/APTO ou EEF.

### Autorizações

`AlunoPolicy::manageHistorico()` autoriza:

- SuperAdmin;
- Director, Subdirector ou Secretaria, mediante `alunos.update`;
- utilizadores com `historico.manage`, como secretários/coordenadores do curso,
  respeitando o curso tutelado do aluno.

Portanto o fluxo não está disponível a qualquer utilizador nem a professores
fora do curso atribuído.

## Dimensionamento do problema

O custo não cresce apenas com a quantidade de alunos. Para um aluno que entra na:

- 11.ª classe, há 1 classe anterior;
- 12.ª classe, há 2 classes anteriores;
- 13.ª classe, há 3 classes anteriores.

Para cada classe existem normalmente 3 trimestres e todas as disciplinas da
turma histórica.

Uma matrícula na 13.ª classe pode exigir, portanto, cerca de:

- 3 classes históricas;
- até 3 trimestres por classe;
- todas as disciplinas de cada classe;
- MAC, NPP, NPT e faltas por nota trimestral.

Na prática, isto produz muitas repetições de quatro campos e várias alterações
de período. Uma turma completa transforma uma operação individual numa carga
administrativa elevada.

## Pontos positivos da solução actual

1. Separa historicamente os vínculos normais dos históricos.
2. Reutiliza vínculos vazios em vez de duplicar matrículas históricas.
3. Calcula médias e situações em vez de depender de cálculos manuais.
4. Guarda rascunhos antes da finalização.
5. Existe autorização por curso e instituição.
6. Impede recriar um histórico que já tem notas.
7. Existem testes para a separação entre matrícula regular e vínculo histórico.

## Problemas e limitações

### 1. Entrada excessivamente manual

Cada disciplina e trimestre são preenchidos em sessões separadas. Não existe
importação em lote nem uma grelha única de toda a classe histórica.

### 2. Dependência de turma e TDP existentes

O utilizador deve encontrar ou seleccionar uma turma anterior já configurada.
Se essa turma não existir ou não tiver as disciplinas/professores esperados,
não é possível iniciar o histórico. A solução actual não cria uma estrutura
histórica mínima separada da operação lectiva.

### 3. Finalização pode aceitar dados incompletos

A validação de `finalizar` exige apenas que exista pelo menos uma nota, MAC,
NPP, NPT ou faltas em alguma disciplina.

O `PreencherHistoricoService` considera completo quando existe pelo menos uma
linha de nota por disciplina em todos os trimestres. Uma linha pode existir com
valores vazios, porque o lançamento envia todas as disciplinas e cria a nota
mesmo sem todas as componentes.

Isto permite uma definição de “completo” que não é equivalente a “todas as
notas necessárias preenchidas”.

### 4. Modelo histórico com semântica misturada

O mesmo modelo `Nota` representa notas normais e históricas. A distinção é feita
por `TurmaAluno.is_historico`, mas vários comportamentos dependem de
`PautaStatus`.

As pautas normais são finalizadas em `PautaStatus`, enquanto o fluxo histórico
marca `Nota.is_rascunho = false` e não cria `PautaStatus`. Isto pode produzir
comportamentos inconsistentes em funcionalidades que filtram a visibilidade por
estado da pauta, como `NotaAlunoService::notaVisivelParaAluno()`.

### 5. Sem importação e sem proveniência

Não existe actualmente:

- importação Excel/CSV;
- anexo da pauta/documento de origem;
- histórico de alterações;
- identificação de quem entrou ou confirmou os dados;
- motivo ou classificação de dados herdados.

Para dados históricos sensíveis, só “nota válida” não é suficiente. É útil saber
que o valor veio de uma pauta, certificado, sistema anterior ou lançamento
manual.

### 6. Possível ambiguidade entre históricos e dados actuais

Quando existe uma turma anterior real, o sistema cria uma segunda ligação
histórica para o mesmo aluno e turma. Isso evita mistura, mas pode dificultar
consultas que assumem uma única linha `turma_aluno` por aluno/turma.

### 7. Recuperação e períodos não são cobertos pelo formulário histórico

O formulário histórico suporta apenas os períodos 1, 2 e 3. O período 4/recurso
existe em `NotaService`, mas não está integrado na página histórica.

## Abordagens possíveis

## Opção A — Importação Excel/CSV por aluno ou turma

O utilizador descarrega um modelo com:

- matrícula ou BI;
- nome;
- classe;
- ano lectivo;
- turno;
- trimestre;
- disciplina;
- MAC;
- NPP;
- NPT;
- faltas;
- situação opcional.

A importação é validada antes de gravar:

- aluno pertence à instituição;
- curso/classe/ano correspondem;
- disciplina existe no plano histórico;
- todas as notas estão entre 0 e 20;
- faltas são não negativas;
- não existem duplicados;
- não há intenção de substituir dados já finalizados.

**Vantagens**

- forte redução de trabalho;
- adequada à migração de várias pautas;
- permite reutilizar folhas já preparadas pela secretaria;
- permite pré-visualização e relatório de erros.

**Limitações**

- exige padronização do modelo;
- necessita de mapeamento de nomes de disciplinas;
- não elimina a necessidade de rever dados ambíguos;
- um ficheiro mal preparado pode introduzir muitos erros em lote.

**Adequação:** alta para migrações grandes e entrada da 12.ª/13.ª classe.

### Opção B — Grelha anual completa

Substituir a página actual por uma grelha com uma disciplina por linha e três
trimestres por coluna. Cada linha mostra os três conjuntos MAC/NPP/NPT/faltas.

**Vantagens**

- elimina a mudança constante de trimestre;
- facilita revisar todas as disciplinas;
- permite guardar toda a classe de uma vez;
- reduz o número de submissões.

**Limitações**

- interface complexa em dispositivos pequenos;
- ainda exige introdução manual, embora mais rápida;
- precisa de validação no nível de linha e classe.

**Adequação:** alta como melhoria imediata da UI.

### Opção C — Formato simplificado apenas com média e situação

Permitir introduzir a média final ou média anual já existente no documento
histórico, sem decompor MAC/NPP/NPT, quando essas componentes não forem
disponíveis.

**Vantagens**

- útil para documentação incompleta;
- acelera bastante o preenchimento;
- preserva a informação que a instituição realmente possui.

**Limitações**

- não permite reconstruir médias trimestrais;
- deve manter o facto de que o histórico é parcial;
- pode misturar documentos com graus diferentes de detalhe.

**Adequação:** média. Só deve ser usada como modo explícito e auditado, não como
substituição silenciosa da estrutura actual.

### Opção D — Criação automática do esqueleto histórico

Ao matricular o aluno numa classe superior, o sistema cria automaticamente os
vínculos históricos das classes anteriores com disciplinas, trimestres e estado
pendente.

**Vantagens**

- elimina a escolha manual de ano/turno/turma para cada classe;
- permite mostrar progresso por classe;
- permite preencher/importar em lote;
- evita que o utilizador esqueça uma classe.

**Limitações**

- depende de uma correspondência confiável entre curso e plano curricular;
- alguns alunos podem ter vindo de cursos, colégios ou anos diferentes;
- turmas históricas já existentes podem diferir do plano actual;
- precisa distinguir faltas, notas e documentos de origem.

**Adequação:** alta como evolução arquitetural, mas não como solução inicial
isolada.

### Opção E — Digitalização/documento de referência

Associar uma pauta PDF/imagem a cada classe histórica e extrair/validar notas
manualmente ou por OCR.

**Vantagens**

- mantém a origem documentada;
- reduz a possibilidade de disputa sobre valores;
- facilita auditoria.

**Limitações**

- OCR pode errar em documentos antigos;
- exige revisão humana;
- é uma funcionalidade muito mais complexa;
- não substitui um modelo de dados normalizado.

**Adequação:** complementar, não prioritária.

## Abordagens recomendadas

### Recomendação principal

Executar a melhoria em duas fases:

1. **Curto prazo:** importar/colar notas em lote e melhorar a grelha de entrada;
2. **Médio prazo:** criar um modelo explícito de lote histórico e geração
   automática de pendências.

A prioridade deve ser a importação por lote, seguida da grelha completa por
classe. Isto resolve directamente a carga administrativa sem esperar pela
automatização curricular completa.

### Modelo mínimo recomendado

Criar uma entidade ou fluxo `HistoricoAcademicoLote` com:

- aluno;
- instituição;
- curso;
- classe;
- ano lectivo;
- turno;
- estado: rascunho, validado, confirmado, rejeitado;
- utilizador criador;
- utilizador validador;
- origem: manual, Excel/CSV, documento ou sistema anterior;
- observação;
- timestamps.

Cada linha do lote deve referir:

- disciplina;
- período;
- MAC, NPP, NPT, faltas;
- média calculada;
- situação calculada;
- erro de validação;
- estado da linha.

Esta estrutura permite pré-visualização, confirmação em lote, reenvio após
correcção e auditoria.

### Melhoramento da grelha

Para entrada manual, a página deve apresentar por cada disciplina:

- período 1;
- período 2;
- período 3;
- média anual calculada;
- situação anual;
- faltas totais;
- indicador de campos em falta.

Os utilizadores devem poder:

- guardar o estado completo da classe;
- validar todas as linhas;
- concluir apenas quando todas as disciplinas obrigatórias tiverem dados
  válidos;
- copiar uma matriz como base, sem confirmar imediatamente;
- ver uma diferença entre dados rascunho e dados finalizados.

## Ordem de implementação sugerida

### Fase 1 — Segurança e consistência

- separar a validação de “tem pelo menos uma nota” da validação de finalização;
- exigir todas as disciplinas obrigatórias ou registrar explicitamente quais são
  facultativas/inexistentes;
- definir se faltas têm valor obrigatório;
- corrigir a semântica do histórico em consultas de visibilidade;
- impedir mudanças em dados finalizados sem autorização.

### Fase 2 — Importação

- criar modelo Excel/CSV;
- validar todas as linhas antes de gravar;
- apresentar erros por linha e por disciplina;
- permitir pré-visualização;
- usar transação para confirmar ou rejeitar o lote inteiro;
- suportar upsert apenas em rascunho.

### Fase 3 — Grelha manual

- substituir o lançamento por trimestre pela visão da classe completa;
- manter rascunho por lote;
- mostrar indicadores de progressão;
- permitir filtro por disciplina e período.

### Fase 4 — Automação

- gerar pendências históricas a partir da classe actual;
- criar uma estrutura histórica por curso/classe/ano sem usar matrícula normal;
- suportar provenance e documentos;
- permitir fontes externas ou dados sem componente trimestral completa.

## Regras de validação recomendadas

Antes de confirmar uma classe histórica, validar:

- aluno pertence ao curso seleccionado;
- ano lectivo pertence ao intervalo histórico previsto;
- classe é anterior à classe actual;
- todas as disciplinas configuradas para a classe têm dados, ou foram marcadas
  como não cursadas;
- MAC, NPP e NPT estão entre 0 e 20;
- faltas são números inteiros não negativos;
- média trimestral corresponde às componentes preenchidas;
- não existem notas duplicadas;
- não existe uma nota regular para o mesmo período/disciplina;
- o utilizador tem autorização sobre o curso e a instituição.

Quando o documento histórico não permite decomposição, usar um modo separado que
armazene média anual ou média trimestral direta e marque a origem da informação
como parcial.

## Testes necessários

Adicionar testes para:

- aluno na 11.ª tem uma classe pendente;
- aluno na 12.ª tem duas classes pendentes;
- aluno na 13.ª tem três classes pendentes;
- não é possível finalizar uma classe com disciplinas obrigatórias vazias;
- importação de 10 a 300 linhas mantém todos os erros numa pré-visualização;
- importação não grava metade do lote se uma linha bloqueante falhar;
- notas históricas ficam visíveis ao aluno depois da finalização;
- não é possível trocar uma disciplina de outro curso;
- não é possível substituir dados finalizados sem autorização;
- reimportação de um lote rascunho não duplica notas;
- dados históricos parciais não são apresentados como notas detalhadas completas.

## Conclusão

A solução actual resolve o problema funcional, mas foi implementada como uma
operação manual por turma, disciplina e trimestre. À medida que a classe actual
aumenta, o trabalho cresce aproximadamente com o número de classes anteriores,
disciplinas e trimestres.

O investimento prioritário não é acrescentar mais campos ao formulário actual.
É introduzir:

1. entrada em lote;
2. validação completa antes da finalização;
3. uma visão integral por classe;
4. criação/gestão explícita das pendências históricas;
5. separação clara entre rascunho, confirmado e finalizado;
6. proveniência dos dados.
