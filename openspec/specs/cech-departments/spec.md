# cech-departments Specification

## Purpose
Cadastro oficial dos departamentos do CECH, com o código gravado, a sigla, o nome oficial e as grafias equivalentes. É a única fonte dos nomes e siglas que o portal exibe, e é por ele que se decide quais grafias pertencem ao mesmo departamento.

## Requirements

### Requirement: Cadastro oficial dos departamentos
O sistema SHALL manter um cadastro único dos departamentos do CECH, com código gravado, sigla oficial, nome oficial e nome curto: AC (DAC, Artes e Comunicação), CI (DCI, Ciência da Informação), CS (DCSo, Ciências Sociais), ED (DEd, Educação), FI (DFil, Filosofia), IFD (DIFD, Interdisciplinar de Formação Docente), LE (DL, Letras), PS (DPSi, Psicologia), SO (DS, Sociologia), TPP (DTPP, Teorias e Práticas Pedagógicas) e CA (Colégio de Aplicação da UFSCar).

#### Scenario: Nome oficial de IFD
- **WHEN** o portal exibe o departamento de código `IFD`
- **THEN** o nome é "Departamento Interdisciplinar de Formação Docente" e a sigla é `DIFD`

#### Scenario: Nome oficial de TPP
- **WHEN** o portal exibe o departamento de código `TPP`
- **THEN** o nome é "Departamento de Teorias e Práticas Pedagógicas" e a sigla é `DTPP`

#### Scenario: Colégio de Aplicação
- **WHEN** o portal exibe o código `CA`
- **THEN** o nome é "Colégio de Aplicação da UFSCar", sem a palavra "Departamento", e nunca "Departamento de Ciências Ambientais"

### Requirement: Grafias equivalentes
O sistema SHALL ler como o mesmo departamento o código gravado, a sigla oficial, as siglas antigas, o nome oficial, os nomes antigos e o formato "Departamento (código)". Isso vale ao agrupar docentes, ao filtrar por `departamento` e ao abrir `/departamento/{valor}`. Um valor fora do cadastro MUST continuar valendo só por si mesmo.

#### Scenario: Sigla antiga de Psicologia
- **WHEN** há docentes gravados com `PS` e com `DPsi` e alguém filtra por `departamento=PS`
- **THEN** entram os dois grupos

#### Scenario: Nome antigo de Formação Docente
- **WHEN** um docente está gravado sem código e com o nome "Departamento de Metodologia de Ensino / Formação Docente"
- **THEN** ele é agrupado com os docentes de `IFD`

#### Scenario: Sigla oficial na URL
- **WHEN** alguém abre `/departamento/DIFD`
- **THEN** a página lista os docentes de `IFD`

#### Scenario: Valor desconhecido
- **WHEN** alguém filtra por `departamento=XYZ`, que não está no cadastro
- **THEN** o filtro compara só com `XYZ`

### Requirement: Exibição pela sigla oficial
Toda tela pública ou do admin que identifica um departamento por código SHALL mostrar a sigla oficial do cadastro, e onde mostra o nome SHALL usar o nome oficial do cadastro. URLs, valores de filtros e campos já existentes da API MUST continuar com o código gravado. Fora do cadastro, a tela mostra o valor gravado.

#### Scenario: Cartão de docente
- **WHEN** um docente de `SO` aparece numa lista da pesquisa
- **THEN** o selo mostra `DS`, a dica mostra "Departamento de Sociologia" e o link do filtro usa `departamento=SO`

#### Scenario: Opção de filtro
- **WHEN** o filtro de departamento é aberto
- **THEN** a opção de Psicologia aparece como "Departamento de Psicologia (DPSi)" com o valor `PS`

#### Scenario: Gráfico de indicadores
- **WHEN** a Fig. 16 ou a Fig. 17 mostra docentes de `IFD`
- **THEN** o rótulo é "Interdisciplinar de Formação Docente (DIFD)"

### Requirement: Sigla na API
As respostas da API pública que trazem o departamento de um docente SHALL acrescentar `departmentSigla`, com a sigla oficial (ou o código gravado, fora do cadastro), sem mudar `departmentCode` nem `department`.

#### Scenario: Ficha de docente de Psicologia
- **WHEN** alguém pede `GET /api/v1/docentes/{slug}` de um docente de `PS`
- **THEN** a resposta traz `departmentCode` `PS`, `departmentSigla` `DPSi` e `department` "Departamento de Psicologia"

### Requirement: Nome gravado do departamento
O nome de departamento gravado nos docentes SHALL seguir o cadastro: a importação da planilha e as telas de importação do admin gravam o nome oficial do código informado, e os nomes antigos de `IFD`, `TPP` e `CA` já gravados MUST ser corrigidos por migration de dados, que só toca a coluna do departamento e pode ser revertida.

#### Scenario: Migration nos dados existentes
- **WHEN** a migration roda num banco com docentes de `CA` gravados como "Departamento de Ciências Ambientais"
- **THEN** eles ficam com "Colégio de Aplicação da UFSCar" e as demais colunas não mudam

#### Scenario: Reversão
- **WHEN** a migration é revertida
- **THEN** os docentes de `IFD`, `TPP` e `CA` voltam aos nomes antigos

#### Scenario: Planilha com código antigo
- **WHEN** a planilha traz `DTPP` na coluna de departamento
- **THEN** o código gravado é `DTPP` e o nome gravado é "Departamento de Teorias e Práticas Pedagógicas"
