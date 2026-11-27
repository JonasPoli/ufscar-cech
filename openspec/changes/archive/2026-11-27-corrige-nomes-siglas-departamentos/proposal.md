# Proposal

## Why

O prof. Roniberto revisou o material e apontou três nomes de departamento errados, além de siglas que não são as oficiais. Os 39 docentes de `IFD` aparecem como "Metodologia de Ensino / Formação Docente", os 31 de `TPP` como "Teoria e Prática Pedagógica" (no singular) e os 14 de `CA` como "Departamento de Ciências Ambientais", quando são do Colégio de Aplicação da UFSCar. As telas mostram o código interno da planilha (`PS`, `IFD`, `SO`…) ou siglas inventadas (`DME`, `DCAm`, `DPPSI`, `DCMSO`), e cada parte do código tem o seu próprio mapa de nomes, que diverge dos outros. A Fig. 16, por exemplo, chama `IFD` de "Educação Física (DEF)" e `CA` de "Metodologia e Ensino (DEC)". O portal será apresentado em 9/12/2026 e precisa estar correto até lá.

## What Changes

- Um cadastro único dos departamentos do CECH, com o código gravado, a sigla oficial, o nome oficial e o nome curto de cada um, e as grafias equivalentes conhecidas. Ele substitui os mapas repetidos em `ResearcherRepository`, `StatisticsService` (Fig. 1, 16 e 17), `ExcelCechImporterService`, `ResearcherCard`, `DepartmentController`, `_department_options.html.twig` e nas cores da aba de corpo docente.
- Siglas oficiais: DAC, DCI, DCSo, DEd, DFil, DIFD, DL, DPSi, DS e DTPP. Nomes corrigidos: "Departamento Interdisciplinar de Formação Docente" (`IFD`), "Departamento de Teorias e Práticas Pedagógicas" (`TPP`) e "Colégio de Aplicação da UFSCar" (`CA`).
- As telas passam a mostrar a sigla oficial onde hoje aparece o código gravado: cartões, página do departamento, perfil, filtros, gráficos, legenda do grafo, matriz de pontes e admin. URLs (`/departamento/IFD`), parâmetros `departamento=` e os campos atuais da API continuam com o código gravado.
- A leitura das grafias equivalentes vale para todos os departamentos. Hoje só `DCSo` vira `CS`. Agora `DPsi`, `DIFD`, `DME`, `DTPP`, `DCAm`, os nomes antigos e outras grafias também passam a ser lidos pelo código do seu departamento.
- Uma migration de dados corrige `researchers.department` dos docentes de `IFD`, `TPP` e `CA`. Esse dado vem da planilha do CECH, e não do Lattes. Na próxima importação da planilha, o cadastro novo grava os nomes corretos.
- A API pública ganha a sigla de forma aditiva: o campo `departmentSigla` na ficha do docente e `departmentSiglas` no grafo. Nenhum campo existente muda.

## Capabilities

### New Capabilities
- `cech-departments`: o cadastro oficial dos departamentos do CECH (código gravado, sigla, nome oficial e nome curto), as grafias equivalentes, a exibição pela sigla e a correção dos nomes gravados.

### Modified Capabilities
- `department-page`: a lista e o cabeçalho mostram a sigla oficial e o nome do cadastro, e o agrupamento usa todas as grafias equivalentes, não só `DCSo`.
- `professor-profile`: o topo e a linha do vínculo mostram a sigla oficial em vez do código do departamento.
- `coauthorship-network`: a legenda do grafo mostra a sigla oficial, e a API do grafo acrescenta `departmentSiglas`.
- `research-panorama`: a matriz de pontes agrupa pelas grafias equivalentes do cadastro e rotula cada departamento pela sigla oficial.

## Impact

- Código: novo `src/Support/CechDepartments.php`, novo filtro Twig `dept_sigla`, e mudanças em `ResearcherRepository`, `ResearcherCard`, `DepartmentController`, `StatisticsService`, `ExcelCechImporterService`, `CoauthorshipGraphService`, `assets/js/graph.js` e nos templates que exibem o código.
- Banco: uma migration só de dados (`UPDATE researchers SET department …`), sem mudança de esquema e com `down()` que restaura os nomes antigos.
- API: dois campos novos, sem remoção nem mudança de valores.
- Cache: depois do deploy, o cache de páginas precisa ser limpo para os nomes antigos saírem.
- Testes: os testes de importação e de departamento são ajustados, e há testes novos para o cadastro e a migration.
