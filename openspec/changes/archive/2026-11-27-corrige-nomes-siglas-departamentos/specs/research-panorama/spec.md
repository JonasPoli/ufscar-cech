# Spec Delta

## MODIFIED Requirements

### Requirement: Pontes entre departamentos e entre grandes áreas
O sistema SHALL montar duas matrizes simétricas que contam pares de coautoria do recorte (não publicações) pelo grupo de cada docente: o departamento (grafias equivalentes juntas; sem ele, "Outros") e a grande área predominante (a mais frequente nas áreas de atuação do docente; sem nenhuma, "Outros"). A diagonal MUST mostrar os pares dentro do mesmo grupo e um par entre grupos MUST somar nas duas células simétricas. Entram os grupos presentes em algum par, em ordem alfabética do código.

#### Scenario: Par dentro do mesmo departamento
- **WHEN** o único par do recorte é formado por dois docentes do mesmo departamento
- **THEN** a matriz de departamentos tem um grupo e o valor 1 na diagonal

#### Scenario: Par entre departamentos
- **WHEN** um docente de ED e um de PS publicam juntos
- **THEN** as células ED × PS e PS × ED valem 1 cada

#### Scenario: Rótulos legíveis
- **WHEN** a matriz de grandes áreas é exibida
- **THEN** as linhas trazem o nome completo da grande área, as colunas o nome curto, e cada célula informa os dois grupos e o número de pares
- **AND** cada matriz fica oculta quando o recorte não tem pares

#### Scenario: Grafias equivalentes na matriz
- **WHEN** um docente gravado como `PS` e outro gravado como `DPsi` publicam juntos
- **THEN** a matriz de departamentos tem um único grupo, rotulado `DPSi`, com o valor 1 na diagonal

## ADDED Requirements

### Requirement: Rótulo dos departamentos nas pontes
A matriz de pontes entre departamentos SHALL rotular cada departamento pela sigla oficial do cadastro (`cech-departments`), com o nome oficial como dica, e mostrar o valor gravado para quem está fora do cadastro.

#### Scenario: Sigla na matriz
- **WHEN** a matriz tem docentes de `SO` e de `TPP`
- **THEN** as linhas e colunas mostram `DS` e `DTPP`, com "Departamento de Sociologia" e "Departamento de Teorias e Práticas Pedagógicas" como dica
