# Design

## Context

O motivo está em `proposal.md`. O departamento de cada docente está em duas colunas de `researchers`: `department_code` (o código da planilha do CECH, como `PS`, `IFD` e `CA`, ou outra grafia vinda do admin, como `DPsi`) e `department` (o nome gravado na importação). O banco local tem 11 códigos de planilha e um docente com `DCSo`.

Hoje os nomes saem de pelo menos sete mapas diferentes:
- `ResearcherRepository::DEPARTMENT_MAP` e `getDepartmentFilterValues()`;
- três mapas em `StatisticsService` (Fig. 1, Fig. 16 e Fig. 17), que divergem entre si;
- `ExcelCechImporterService`;
- `_department_options.html.twig`, com códigos como `DEn`, `DGeo` e `DFis`;
- as chaves de cor em `_tab_faculty.html.twig`.

A única grafia equivalente tratada no agrupamento é `DCSo` → `CS`, repetida em `ResearcherRepository` (duas vezes), em `ResearcherCard` e na Fig. 1. O código gravado aparece cru em cerca de 20 pontos de template e em `assets/js/graph.js` (legenda). `ResearcherCard` é a fonte do departamento para listas, grafo, panorama e API.

## Goals / Non-Goals

**Goals:**
- Uma fonte única de código, sigla, nome oficial, nome curto e grafias equivalentes, usada por PHP e Twig.
- Mostrar a sigla oficial sem mudar URLs, valores de filtro nem campos da API.
- Corrigir os nomes já gravados e garantir que a próxima importação grave os nomes certos.

**Non-Goals:**
- Renomear os códigos gravados (`IFD` → `DIFD` etc.) ou mudar o esquema do banco.
- Criar uma tabela de departamentos editável pelo admin.
- Mexer em dados vindos do Lattes. `department` e `department_code` vêm da planilha do CECH ou do admin.
- Rever os rótulos de outras dimensões das Fig. 16 e 17 (instituições, categorias).

## Decisions

**1. O cadastro fica numa classe PHP (`App\Support\CechDepartments`), e não numa tabela.**
São 11 entradas que mudam raramente e precisam valer em migrations, testes e Twig sem consultar o banco. Uma tabela pediria CRUD, migration de esquema e cache, além de abrir a chance de o cadastro divergir entre ambientes. A classe expõe:
- `canonicalCode(?string): ?string`, que aceita código, sigla, sigla antiga, nome oficial, nome antigo e "Departamento (X)", sem diferenciar maiúsculas de minúsculas nem espaços nas pontas;
- `sigla()`, `name()`, `shortName()`, `label()` ("Nome curto (SIGLA)");
- `filterValues()`, com todas as grafias de um departamento para `IN (...)`;
- `all()`.

Valores fora do cadastro voltam como vieram.

**2. O código gravado continua sendo a chave, e a sigla é só exibição.**
Trocar `department_code` para as siglas mudaria URLs já publicadas, links `departamento=` e o valor de `departmentCode` na API pública. Manter a chave e exibir a sigla corrige o que o professor vê sem quebrar nada. A alternativa (renomear e redirecionar) foi descartada pelo custo e pelo risco às vésperas da apresentação.

**3. Grafias equivalentes generalizadas.**
`canonicalCode()` substitui os `if ($code === 'DCSo')` espalhados, e `getDepartmentFilterValues()` passa a delegar para `filterValues()`. Assim, `DPsi` (vindo do admin) se agrupa com `PS`, e `/departamento/DIFD` funciona. `ResearcherCard` passa a devolver `departmentCode` canônico, o que muda o valor só para docentes gravados com grafia alternativa (no banco local, o único é `DCSo`, que já era convertido), e acrescenta `departmentSigla`.

Aliases de cada departamento:
- `AC`: DAC
- `CI`: DCI
- `CS`: DCSo, DCS
- `ED`: DEd, DEn, DEC
- `FI`: FIL, DFil, DF
- `IFD`: DIFD, DME, DMTE
- `LE`: DL
- `PS`: DPsi, DPSi, DPPSI
- `SO`: DS, DSo
- `TPP`: DTPP, DTE
- `CA`: DCA, DCAm, CAp

Os nomes antigos completos ("Departamento de Metodologia de Ensino / Formação Docente", "Departamento de Metodologia de Ensino", "Departamento de Teoria e Prática Pedagógica", "Departamento de Ciências Ambientais") também são aliases, para que um docente sem código se agrupe certo.

Códigos de fora do CECH que estão hoje nos mapas (`DEF`, `DAD`, `DART`, `DMUS`, `GEO`, `HIS`) saem. Nenhum docente os usa, e a importação mantém o fallback "Departamento (X)".

**4. Exibição em Twig por filtros.**
Uma extensão `DepartmentExtension` cria os filtros `dept_sigla` e `dept_name`, além da função `cech_departments()` para montar o `<select>` do admin. Nos templates, toda exibição de `departmentCode`/`deptCode` passa por `|dept_sigla`. `path()` e os `value=` de `<option>` continuam com o código. Os dados de gráficos montados em PHP (Fig. 1, 16 e 17, matriz de pontes) já saem com o rótulo pronto, porque o JS não tem o cadastro.

**5. Grafo.**
`CoauthorshipGraphService` acrescenta `departmentSiglas` (código → sigla) ao payload, e `graph.js` mostra `departmentSiglas[code] || code` na legenda. A mudança é aditiva e compatível com clientes antigos da API.

**6. Correção dos dados por migration só de dados.**
Uma migration nova (`Version20261127…`) roda `UPDATE researchers SET department = :novo WHERE department_code IN (:aliases) OR department IN (:nomes antigos)` para `IFD`, `TPP` e `CA`, com os literais na própria migration (sem depender da classe, que pode mudar depois). O `down()` grava de volta os nomes antigos para os códigos `IFD`, `TPP` e `CA`. Os outros oito departamentos já têm o nome oficial gravado. A importação da planilha e o admin passam a gravar `CechDepartments::name()`.

**7. `_department_options.html.twig` passa a ser gerado pelo cadastro.**
O valor fica `CÓDIGO|Nome oficial` com o código da planilha (por exemplo, `PS|Departamento de Psicologia`) e o rótulo `SIGLA - Nome oficial`. Isso acaba com códigos como `DEn`, `DGeo` e `DFis`. Os testes do admin que enviam `DCI|…` continuam valendo, porque o controller grava o que recebe e `DCI` é uma grafia equivalente de `CI`.

## Risks / Trade-offs

- [O cache de páginas guarda os nomes antigos] → rodar `app:cache:clear --all --aquecer` no deploy (tarefa explícita).
- [Agrupar mais grafias muda números da Fig. 1 e da lista de departamentos se houver docentes com grafia alternativa] → é o comportamento desejado. No banco local, só `DCSo` existe, e ele já era somado.
- [A sigla do Colégio de Aplicação não foi informada] → usar `CA` (o código já gravado) até a confirmação. É uma constante do cadastro, e trocá-la não muda specs nem tarefas.
- [As cores da Fig. 17 dependem do texto do rótulo] → montar as chaves de cor a partir de `label()` no PHP ou atualizar o mapa no template junto com os rótulos novos. Há um teste que confere que todo rótulo tem cor.
- [A migration de dados afeta produção] → ela só toca `researchers.department` de três códigos, é idempotente e tem `down()`. Antes de rodar, fazer o backup de rotina (`database-backup`).

## Migration Plan

1. Fazer o deploy do código e rodar `doctrine:migrations:migrate --env=prod`.
2. Rodar `cache:clear --env=prod` e `app:cache:clear --all --aquecer --url=https://cech.wab.com.br --env=prod`.
3. Conferir `/departamentos`, `/departamento/IFD`, `/departamento/CA`, um perfil de `PS` e a aba de corpo docente dos Indicadores.
4. Rollback: `doctrine:migrations:migrate prev` restaura os nomes antigos, e reverter o commit restaura a exibição.

## Open Questions

- A sigla oficial do Colégio de Aplicação da UFSCar. Se for diferente de `CA` (por exemplo, `CAp`), basta trocar a constante.
