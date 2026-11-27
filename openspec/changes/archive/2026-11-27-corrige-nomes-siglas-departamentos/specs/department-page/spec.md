# Spec Delta

## MODIFIED Requirements

### Requirement: Lista de departamentos
O sistema SHALL listar em `/departamentos` até 100 departamentos com docente de vínculo vigente, agrupados pelas grafias equivalentes de `cech-departments` (sem código conhecido, pelo valor gravado), cada um com sigla e nome oficiais, docentes vigentes e registros de produção deles (sem unificar repetições), do que tem mais docentes para o que tem menos (empate pelas produções). Cada cartão MUST levar a `/departamento/{código}` ou, sem código, a `/departamento/{nome}`.

#### Scenario: Docente com vínculo encerrado
- **WHEN** um departamento tem 10 docentes com vínculo vigente e 3 com vínculo encerrado
- **THEN** o cartão do departamento informa 10 docentes

#### Scenario: Código antigo de Ciências Sociais
- **WHEN** há docentes vigentes gravados com os códigos `CS` e `DCSo`
- **THEN** a lista mostra um único cartão, com a sigla `DCSo` e "Departamento de Ciências Sociais", que soma os dois grupos e leva a `/departamento/CS`

#### Scenario: Colégio de Aplicação
- **WHEN** há docentes vigentes gravados com o código `CA`
- **THEN** o cartão mostra "Colégio de Aplicação da UFSCar"

### Requirement: Localização do departamento
O sistema SHALL abrir `/departamento/{codeOrSlug}` com os docentes cujo código ou nome de departamento gravado é uma grafia equivalente do valor da URL (`cech-departments`). Sem nenhum docente, a resposta MUST ser 404 ("Departamento não encontrado."). O código da página SHALL ser o do cadastro, e o nome e a sigla exibidos SHALL ser os do cadastro; fora dele, valem os gravados no primeiro docente em ordem alfabética, com o valor da URL quando faltarem.

#### Scenario: Acesso pelo código
- **WHEN** a pessoa abre `/departamento/LE`
- **THEN** a página lista os docentes gravados com o código `LE`

#### Scenario: Acesso pela sigla oficial
- **WHEN** a pessoa abre `/departamento/DTPP`
- **THEN** a página lista os docentes de `TPP` com o nome "Departamento de Teorias e Práticas Pedagógicas"

#### Scenario: Departamento inexistente
- **WHEN** a pessoa abre `/departamento/XYZ` e nenhum docente tem esse código nem esse nome de departamento
- **THEN** a resposta é 404

### Requirement: Cabeçalho do departamento
A página SHALL mostrar a sigla oficial, o nome do departamento, a trilha Início › Departamentos › sigla, o número de docentes listados e o número de registros de produção dos docentes cujo código ou nome de departamento gravado é uma grafia equivalente do departamento. O título da aba e os metadados SHALL usar o nome e a sigla oficiais.

#### Scenario: Números do cabeçalho
- **WHEN** a página de um departamento com 12 docentes é aberta
- **THEN** o cabeçalho mostra 12 docentes e o total de produções declaradas nos currículos deles

#### Scenario: Sigla no cabeçalho
- **WHEN** a pessoa abre `/departamento/IFD`
- **THEN** o cabeçalho e a trilha mostram `DIFD` e o título é "Departamento Interdisciplinar de Formação Docente (DIFD)"
