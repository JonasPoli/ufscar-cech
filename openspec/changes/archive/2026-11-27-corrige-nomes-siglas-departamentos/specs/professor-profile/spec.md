# Spec Delta

## MODIFIED Requirements

### Requirement: Cabeçalho de identificação
O sistema SHALL mostrar no topo do perfil a foto (ou as iniciais do nome, quando não há foto ou ela falha ao carregar), o nome completo, a sigla oficial do departamento (`cech-departments`), os nomes em citação (as variantes do tesauro de autores e, sem elas, os nomes em citação do Lattes), o nome oficial do departamento, a data da última atualização do Lattes, os idiomas, o resumo do Currículo Lattes e os links para o Currículo Lattes, o ORCID e o e-mail quando existirem.

#### Scenario: Docente sem foto
- **WHEN** o docente não tem foto cadastrada
- **THEN** o cabeçalho mostra as duas primeiras letras do nome em maiúsculas no lugar da foto

#### Scenario: Docente com ORCID
- **WHEN** o docente tem ORCID cadastrado
- **THEN** o cabeçalho mostra o link "ORCID" para o registro dele, aberto em nova aba

#### Scenario: Docente de Psicologia
- **WHEN** o docente está gravado com o código `PS`
- **THEN** o cabeçalho mostra a sigla `DPSi` e "Departamento de Psicologia", e o link do departamento leva a `/departamento/PS`

### Requirement: Vínculo e período no CECH
O sistema SHALL mostrar se o vínculo do docente com o CECH está vigente ("Vínculo vigente") ou encerrado ("Vínculo encerrado") e, quando houver anos, o período precedido da sigla oficial do departamento (ou "CECH"): "{admissão}–hoje" para vínculo vigente; "{admissão}–{saída}", "até {saída}" ou "desde {admissão}" para vínculo encerrado, conforme os anos conhecidos.

#### Scenario: Vínculo vigente
- **WHEN** o docente está ativo e foi admitido em 2008
- **THEN** o cabeçalho mostra "Vínculo vigente · {sigla do departamento} 2008–hoje"

#### Scenario: Vínculo encerrado com os dois anos
- **WHEN** o docente não está ativo, foi admitido em 1995 e saiu em 2020
- **THEN** o cabeçalho mostra "Vínculo encerrado · {sigla do departamento} 1995–2020"
