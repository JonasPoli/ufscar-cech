# department-page Specification

## Purpose
Lista dos departamentos do CECH e página de cada departamento, com o corpo docente, os números de produção, o panorama da produção e a rede de coautoria do departamento.

## Requirements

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

### Requirement: Corpo docente
A página SHALL listar, em ordem alfabética, todos os docentes do departamento, com vínculo vigente ou encerrado, juntando as grafias equivalentes do código e do nome (por exemplo, `CS` e `DCSo`), cada um com foto ou iniciais, nome, número de produções declaradas e link para o perfil. O cartão MUST mostrar o período do vínculo: "Desde {início}" para quem está ativo e, para os demais, "{início}–{fim}", "Saída" no lugar do fim ausente ou "Histórico" sem início.

#### Scenario: Docente com vínculo encerrado
- **WHEN** um docente do departamento teve vínculo de 1995 a 2018
- **THEN** ele aparece na lista com "1995–2018" em destaque

#### Scenario: Código alternativo
- **WHEN** há docentes gravados como `CS` e outros como `DCSo` e alguém abre `/departamento/CS`
- **THEN** todos aparecem na lista

### Requirement: Panorama do departamento
A página SHALL mostrar "Panorama da produção do departamento" com o panorama (`research-panorama`) do recorte `departamento={código}`, que considera também as grafias equivalentes do código, incluindo a série anual, os tipos, os assuntos em destaque e as pontes entre departamentos e entre grandes áreas.

#### Scenario: Pontes a partir do departamento
- **WHEN** um docente do departamento publica com um docente de outro departamento
- **THEN** a matriz de pontes entre departamentos do panorama mostra o par entre os dois departamentos

### Requirement: Rede de coautoria do departamento
A página SHALL mostrar "Coautorias do departamento", com o grafo interativo (`coauthorship-network`) das 150 ligações mais fortes do recorte do departamento, os 6 pares mais fortes com o total de pares e a janela das publicações de cada par no mesmo recorte.

#### Scenario: Abrir um par
- **WHEN** a pessoa clica num par da lista do departamento
- **THEN** a janela mostra as publicações em comum do par declaradas em currículos do departamento

### Requirement: Contagem das produções do corpo docente
O número de produções de cada cartão do corpo docente SHALL vir de uma única consulta agregada para todos os docentes listados. A página MUST NOT carregar as produções de cada docente para contá-las, e os números SHALL ser os mesmos de antes: os registros de produção declarados no currículo de cada docente.

#### Scenario: Departamento grande
- **WHEN** a página de um departamento com mais de 100 docentes é aberta fora do cache
- **THEN** as contagens de todos os cartões saem de uma consulta só, sem carregar as produções de nenhum docente

#### Scenario: Docente sem produção
- **WHEN** um docente do departamento não tem nenhuma produção registrada
- **THEN** o cartão dele mostra zero produções
