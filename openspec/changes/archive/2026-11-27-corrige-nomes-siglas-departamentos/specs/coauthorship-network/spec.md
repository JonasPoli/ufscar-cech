# Spec Delta

## MODIFIED Requirements

### Requirement: Conteúdo do grafo de um recorte
O grafo de um recorte (entregue por `GET /api/v1/grafo`, descrita em `public-api`) SHALL conter as ligações mais fortes até o limite pedido em `ligacoes` (padrão 120; 0 = todas), os nós dos docentes presentes nelas (nome, foto ou iniciais, departamento, vínculo, número de ligações desenhadas e soma dos pesos), o nome de cada departamento presente, a sigla oficial de cada departamento presente (`departmentSiglas`, por código) e os totais de pessoas e de pares do recorte inteiro e do desenho.

#### Scenario: Limite padrão
- **WHEN** alguém pede `/api/v1/grafo` sem `ligacoes` e o recorte tem 500 pares
- **THEN** a resposta traz as 120 ligações mais fortes, `totalPairs` igual a 500 e `shownPairs` igual a 120

#### Scenario: Todas as ligações
- **WHEN** alguém pede `/api/v1/grafo?ligacoes=0`
- **THEN** a resposta traz todas as ligações do recorte

#### Scenario: Sigla dos departamentos
- **WHEN** o recorte tem docentes de `SO`
- **THEN** `departments` traz `SO` com "Departamento de Sociologia" e `departmentSiglas` traz `SO` com `DS`

### Requirement: Leitura visual do grafo
O grafo interativo SHALL dar a cada departamento uma cor e uma forma próprias, com legenda que mostra a sigla oficial, o nome completo como dica e o nome da forma para leitores de tela. O tamanho do nó MUST crescer com a soma dos pesos do docente e a espessura da ligação com o número de publicações do par. O rodapé SHALL informar "N pessoas · X de Y pares · maior espessura = mais publicações". A biblioteca de gráficos só MUST ser baixada quando a página tem um grafo.

#### Scenario: Nomes visíveis
- **WHEN** o grafo desenha mais de 40 pessoas
- **THEN** aparecem os nomes do docente em foco e dos docentes com pelo menos 8% da maior soma de pesos, e os demais nomes surgem ao passar o mouse sobre o nó

#### Scenario: Recorte sem coautoria
- **WHEN** o recorte não tem nenhum par
- **THEN** a área do grafo mostra "Nenhuma coautoria entre docentes do CECH para estes filtros."

#### Scenario: Falha ao consultar a rede
- **WHEN** a consulta do grafo falha
- **THEN** o rodapé mostra "Não foi possível consultar a rede."

#### Scenario: Legenda pela sigla
- **WHEN** o grafo tem docentes de `IFD`
- **THEN** a legenda mostra `DIFD` com a dica "Departamento Interdisciplinar de Formação Docente"
