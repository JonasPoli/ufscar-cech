# Tasks

## 1. Cadastro dos departamentos

- [x] 1.1 Criar `src/Support/CechDepartments.php` com os 11 departamentos (código, sigla, nome oficial, nome curto), os aliases e os nomes antigos do design (decisão 3), e os métodos `canonicalCode`, `sigla`, `name`, `shortName`, `label`, `filterValues` e `all`. Verificar com `tests/Support/CechDepartmentsTest.php` (data provider): `DPsi`/`dpsi`/"Departamento de Psicologia" → `PS`; "Departamento (IFD)" → `IFD`; "Departamento de Ciências Ambientais" → `CA`; `XYZ` → `null`; `label('IFD')` = "Interdisciplinar de Formação Docente (DIFD)"; `sigla('XYZ')` = `XYZ`.
- [x] 1.2 Criar `src/Twig/DepartmentExtension.php` com os filtros `dept_sigla` e `dept_name` e a função `cech_departments()`. Verificar com um teste da extensão (`'SO'|dept_sigla` = `DS`; valor desconhecido volta igual) e com `php bin/console lint:twig templates`.

## 2. Agrupamento e filtros pelas grafias equivalentes

- [x] 2.1 Em `ResearcherRepository`, trocar `DEPARTMENT_MAP` e o mapa de `getDepartmentFilterValues()` pelo cadastro (`filterValues`, `name`) e os `if ($code === 'DCSo')` de `findTopDepartments` e `findAllDistinctDepartments` por `canonicalCode`. Remover `DEPARTMENT_MAP` depois de ajustar todos os usos (`grep -rn DEPARTMENT_MAP src` vazio). Verificar com um teste de repositório: docentes `PS` e `DPsi` viram um grupo `PS` com o nome oficial, e o filtro `PS` traz os dois.
- [x] 2.2 Em `ResearcherCard::fromRow`, usar `canonicalCode` e o nome do cadastro e acrescentar `departmentSigla`. Verificar com um teste de `ResearcherCard` (linha `DTPP` → `departmentCode` `TPP`, `departmentSigla` `DTPP`, `department` "Departamento de Teorias e Práticas Pedagógicas") e com o teste da API `GET /api/v1/docentes/{slug}` conferindo `departmentSigla`.
- [x] 2.3 Em `DepartmentController::show`, resolver o código pelo cadastro (`/departamento/DIFD` → `IFD`) e passar ao template o nome e a sigla oficiais (fora do cadastro, os gravados). Verificar em `ResearchPagesTest`: `/departamento/DIFD` lista os docentes de `IFD`, `/departamento/CA` mostra "Colégio de Aplicação da UFSCar" e `/departamento/XYZ` dá 404.
- [x] 2.4 No catálogo de projetos (`ProjectCatalogService`), juntar as grafias equivalentes nas opções de departamento (código e nome do cadastro) e no filtro `departamento` (`IN` com `filterValues`). Essa tarefa apareceu na implementação, porque o filtro usava o código exato. Verificar em `ProjectCatalogTest`: uma docente gravada como `DPsi` entra em `departamento=PS`, e a opção `PS` aparece uma vez, com `(DPSi)`.

## 3. Exibição da sigla e do nome oficial

- [x] 3.1 Aplicar `|dept_sigla` em toda exibição do código, sem mudar `path()` nem `value=`. Templates: `pub/department/index` e `show` (título, metas, trilha, selo), `pub/main/home`, `pub/main/search`, `pub/professor/show` (topo e linha do vínculo), `pub/research/_macros` (`dept_badge`, com `dept_name` na dica), `pub/research/_filters`, `pub/project/index`, `pub/main/indicadores/_tab_faculty` (linha 53 e o `<option>`), `admin/dash/index`, `admin/curriculum/index`, `admin/curriculum/pdf_template`, `admin/report/index` e `admin/indexing/index`. Verificar com `lint:twig` e com testes HTTP de `/departamentos` (cartão `DCSo` "Departamento de Ciências Sociais" com link `/departamento/CS`) e do perfil de um docente `PS` (mostra `DPSi`).
- [x] 3.2 Matriz de pontes: em `CoauthorshipGraphService::matrix`/`bridges`, agrupar por `canonicalCode` e entregar as siglas como rótulos, com os nomes oficiais em `names`. Ajustar `pub/research/_panorama.html.twig` se precisar. Verificar com um teste do serviço: um par `PS` × `DPsi` dá um grupo `DPSi` com 1 na diagonal.
- [x] 3.3 Grafo: acrescentar `departmentSiglas` (código → sigla) ao payload de `CoauthorshipGraphService::graph` e fazer `assets/js/graph.js` exibir a sigla na legenda (`departmentSiglas[code] || code`). Verificar com o teste da API `/api/v1/grafo` (`departmentSiglas.SO` = `DS`) e abrindo `/coautorias` no navegador para conferir a legenda.
- [x] 3.4 Indicadores: em `StatisticsService`, trocar os mapas da Fig. 1, da Fig. 16 e da Fig. 17 (`departmentNames`, `cleanDeptName`) pelo cadastro (`canonicalCode`, `name`, `label`), mantendo "Geral CECH"/"Outros" para quem está sem departamento. Expor a sigla na Fig. 1 para os rótulos do gráfico (linha 563 de `_tab_faculty`), atualizar as chaves de `colorsMap` em `_tab_faculty.html.twig` para os rótulos novos (uma cor por departamento do cadastro) e remover `DEn`/`DFis`/`DME`/`DGeo`. Verificar com testes do `StatisticsService`: a Fig. 16 rotula `IFD` como "Interdisciplinar de Formação Docente (DIFD)" e `CA` como "Colégio de Aplicação"; a Fig. 17 rotula `TPP` como "Teorias e Práticas Pedagógicas (DTPP)". Abrir `/indicadores` (aba de corpo docente) e conferir os gráficos.

## 4. Gravação do nome do departamento

- [x] 4.1 Em `ExcelCechImporterService`, trocar `$departmentNames` por `CechDepartments::name(canonicalCode($código))`, mantendo o código cru e o fallback "Departamento (X)". Verificar com `ImportExcelCechCommandTest`: o caso `DEd` continua com "Departamento de Educação", e um caso novo com `DTPP` grava "Departamento de Teorias e Práticas Pedagógicas".
- [x] 4.2 No `AdminCurriculumController::parseDepartment`, gravar o nome oficial quando o código está no cadastro (fora dele, o nome informado). Gerar `_department_options.html.twig` com `cech_departments()` (valor `CÓDIGO|Nome oficial`, rótulo `SIGLA - Nome oficial`). Verificar com `AdminCurriculumImportTest`: trocar a asserção da opção `DEn|…` por `ED|Departamento de Educação`, conferir a opção `IFD|Departamento Interdisciplinar de Formação Docente` e manter os casos `DCI`/`DEd`/`DFil` e o `TST|Departamento de Teste` do `ImportLattesCommandTest`.
- [x] 4.3 Criar a migration de dados `migrations/Version20261127…php`, com literais próprios: `up()` corrige `researchers.department` de `IFD` (e aliases/nomes antigos), `TPP` e `CA` para os nomes oficiais, e `down()` restaura os nomes antigos desses três códigos. Verificar com `doctrine:migrations:migrate` no banco local e de teste, conferindo `SELECT department_code, department, COUNT(*) FROM researchers GROUP BY 1,2`, e com `migrate prev` seguido de `migrate` para testar a reversão.

## 5. Documentação e verificação final

- [x] 5.1 Atualizar `docs/ARCHITECTURE.md` (coluna `department_code`: código da planilha, sigla exibida pelo cadastro), `docs/ADMIN_GUIDE.md` (siglas do filtro) e `docs/DEPLOY_E_PRODUCAO.md` (limpar o cache de páginas depois desta migration, se ainda não estiver coberto), e registrar a correção em `config/novidades.yaml`. Verificar com `php bin/console lint:yaml config` e com a leitura dos trechos alterados.
- [x] 5.2 Conferir que não sobrou nome nem sigla antiga no código: `grep -rnE "Metodologia de Ensino|Teoria e Prática Pedagógica|Ciências Ambientais|DCAm|DME\)|DPPSI|DCMSO" src templates assets` só pode achar os aliases de `CechDepartments` e a migration.
- [x] 5.3 Rodar `APP_ENV=test ./vendor/bin/phpunit --testdox` com tudo verde, e `openspec validate corrige-nomes-siglas-departamentos --strict`.
- [x] 5.4 Conferência visual local: `/departamentos`, `/departamento/IFD`, `/departamento/TPP`, `/departamento/CA`, um perfil de `PS`, `/coautorias`, `/indicadores` (corpo docente e panorama) e `/admin/curriculum`, sem nenhum nome ou sigla antiga.

## Workflow follow-up

- Deploy em produção conforme `docs/DEPLOY_E_PRODUCAO.md`: backup, `doctrine:migrations:migrate --env=prod`, `cache:clear --env=prod` e `app:cache:clear --all --aquecer --url=https://cech.wab.com.br --env=prod`.
- Confirmar com o prof. Roniberto a sigla do Colégio de Aplicação (hoje `CA`) antes da apresentação de 09/12/2026.
- Arquivar o change com a sincronização das specs (`/opsx:archive`).
