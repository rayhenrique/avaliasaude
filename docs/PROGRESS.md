# PROGRESS — AvaliaSaúde

Atualizado em: **2026-12-02**

## Status das fases

| Fase | Escopo | Status |
| --- | --- | --- |
| 1A | Fundação: Laravel, Vite, Tailwind, Alpine, configuração regional e agentes | ✅ Concluída |
| 1B | Integração Laravel Boost e otimização do OpenCode | ✅ Concluída |
| 1C | MySQL e ambiente de testes | ✅ Concluída |
| 2 | Enums, migrations, Models, factories e validação de CPF | ✅ Concluída |
| 3 | Autenticação, aprovação de coordenador, middlewares e policies | ✅ Concluída |
| 4 | Form Requests, services e controllers | ✅ Concluída |
| 5 | Landing institucional, interface Blade e modal de versão | ✅ Concluída |
| 6 | Auditoria de qualidade, cobertura e validação local do MVP | ✅ Concluída |
| 7 | GitHub público, documentação de implantação e script de deploy | 🟡 Preparação concluída; implantação pendente |

## Fase 1A — Fundação (concluída)

### Entregas

- Laravel 13.44.1 instalado e configurado com PHP 8.4.15.
- Ambiente validado: Composer 2.9.3, Node.js 24.19.0, npm 11.17.0 e MySQL 8.4.7 (servidor não alterado).
- `composer.json` atualizado para exigir PHP `~8.4.0` e identificado como `avaliasaude/app`.
- PHPUnit 12.5.45 configurado para usar SQLite em memória nos testes (substituído pelo MySQL de teste na Fase 1C).
- `.env` e `.env.example` configurados com:
  - `APP_NAME="AvaliaSaúde"`.
  - `APP_LOCALE=pt_BR`, fallback `en` e Faker `pt_BR`.
  - `APP_TIMEZONE=America/Maceio`.
  - Conexão MySQL em `127.0.0.1:3306`, banco `avaliasaude`, usuário `root`.
- Vite 8.4.0 com `laravel-vite-plugin` 3.2.1.
- Tailwind CSS 4.3.5 integrado via `@tailwindcss/vite`.
- Alpine.js 3.17.5 inicializado em `resources/js/app.js`.
- Fontes Plus Jakarta Sans (600/700/800) e Inter (400/500/600) carregadas via Bunny Fonts e Vite.
- Design system inicial em `resources/css/app.css`: fontes, cores institucionais, cores semânticas das faixas e estilos base.
- `AGENTS.md` criado com stack, arquitetura, regras de domínio, design system e fluxo de trabalho.
- `CLAUDE.md` apontando para `AGENTS.md`.
- `README.md` com instruções de instalação, desenvolvimento e testes.
- `opencode.jsonc` com modelos gratuitos, compactação automática, permissões seguras e agentes internos configurados.
- `.gitignore` revisado para ambiente, dependências, builds, caches e segredos.
- Repositório Git inicializado na branch `main`.

### Validação

| Comando | Resultado |
| --- | --- |
| `php artisan about --no-ansi` | ✅ Laravel 13.44.1, PHP 8.4.15, timezone `America/Maceio`, locale `pt_BR`, banco `mysql` |
| `php artisan test --no-ansi` | ✅ 2 testes, 2 asserções, 0 falhas (SQLite em memória; 598 ms) |
| `npm run build` | ✅ Vite 8.4.0, build em 537 ms; CSS, JS, fontes e manifests gerados |
| `composer validate --strict` | ✅ `composer.json` válido |
| `opencode debug config` | ✅ Configuração V1 resolvida; modelos gratuitos, compactação e permissões ativas |

### Observações

- O item 2 de `docs/TASKS.md` foi marcado como concluído.
- O item 1 de `docs/TASKS.md` **não** foi marcado: a conexão MySQL foi configurada no `.env`, mas o banco `avaliasaude` ainda não foi criado nem validado. Essa etapa pertence à Fase 1C.
- Nenhum Enum, Model, migration, seeder, controller, policy, view de módulo, landing page ou fluxo de autenticação foi implementado nesta fase.
- Os arquivos originais de `docs/` foram preservados; apenas `docs/TASKS.md` recebeu a marcação do item concluído e este `docs/PROGRESS.md` foi criado.
- A dependência opcional `@laravel/multiplex` é restrita a macOS/Linux e não é instalada no Windows; isso não afeta o build.

## Fase 1B — Laravel Boost e OpenCode (concluída)

### Entregas

- **Laravel Boost v2.10.4** instalado como dependência de desenvolvimento (`laravel/boost` em `require-dev`).
- Dependências transitivas relevantes: `laravel/mcp` v1.3.0, `laravel/roster` v1.0.1, `symfony/yaml` v8.2.0 e `composer/semver` 3.6.0.
- `boost.json` gerado com foco no OpenCode:
  - `agents`: somente `opencode`.
  - `mcp`: habilitado.
  - `guidelines`: habilitadas.
  - Skills: `laravel-best-practices`, `testing-best-practices` e `tailwindcss-development`.
  - `cloud`, `nightwatch` e `sail`: desabilitados.
- Guidelines instaladas no `AGENTS.md` dentro do bloco gerenciado `<laravel-boost-guidelines>`:
  - `boost`, `foundation`, `laravel/core`, `php`, `phpunit/core` e `pint/core`.
  - A guideline `deployments` foi excluída por não se aplicar ao ambiente WAMP local.
- Skills instaladas em `.agents/skills/`:
  - `laravel-best-practices`.
  - `testing-best-practices`.
  - `tailwindcss-development`.
  - A skill genérica `infer-conventions` foi excluída para manter somente o que é pertinente à stack atual.
- MCP `laravel-boost` integrado ao `opencode.jsonc` no schema V1:
  - Tipo `local`, habilitado.
  - Comando com o PHP 8.4 explícito: `C:/wamp64/bin/php/php8.4.15/php.exe artisan boost:mcp`.
- `config/boost.php` criado para excluir a guideline `deployments` e a skill `infer-conventions`.
- Regras existentes do `AGENTS.md` preservadas. A única linha ajustada foi a restrição que dizia não instalar o Boost; agora ela registra que o Boost está instalado e mantém a proibição de instalar outros MCPs, plugins, skills ou pacotes de UI sem solicitação.
- Nenhum `opencode.json` concorrente foi criado; a configuração do projeto permanece apenas em `opencode.jsonc`.

### Permissões efetivas do OpenCode

- **MCP Laravel Boost:**
  - `laravel-boost_*`: `ask` (padrão seguro para ferramentas novas).
  - `laravel-boost_search-docs`: `allow` (consulta à documentação preservada).
  - `laravel-boost_get-absolute-url`: `allow`.
  - `laravel-boost_database-query`, `database-schema` e `database-connections`: `ask`.
  - `laravel-boost_read-log-entries`, `browser-logs` e `last-error`: `ask`.
  - `laravel-boost_record-rule`: `ask`.
  - `laravel-boost_tinker`: `deny` (execução arbitrária de PHP bloqueada).
- **Skills:**
  - `*`: `deny`.
  - `laravel-best-practices`, `testing-best-practices` e `tailwindcss-development`: `allow`.
- **Permissões anteriores preservadas:** leitura de `.env` e segredos negada, edição de segredos exigindo confirmação, comandos MySQL e operações destrutivas negados, diretórios externos exigindo confirmação e subagentes negados.
- A skill global `supabase-postgres-best-practices` existe em `C:\Users\rayhe\.agents\skills`, mas não é permitida pela política do projeto e não faz parte da stack atual (MySQL).

### Validação

| Comando | Resultado |
| --- | --- |
| `opencode debug config` | ✅ Configuração V1 válida; MCP, permissões MCP e mapa de skills resolvidos |
| `opencode mcp list` | ✅ `laravel-boost` conectado com PHP 8.4.15 |
| `php artisan boost:list-skills` | ✅ 3 skills: `laravel-best-practices`, `tailwindcss-development`, `testing-best-practices` |
| `composer validate --strict` | ✅ `composer.json` válido |
| `composer audit` | ✅ Nenhuma vulnerabilidade de segurança conhecida |
| `php artisan test --no-ansi` | ✅ 2 testes, 2 asserções, 0 falhas (SQLite em memória; 372 ms) |

### Decisões

- O PHP 8.4 é referenciado por caminho absoluto no MCP porque o `php` do PATH é a versão 8.5.0. Isso evita que o servidor Boost rode na versão errada.
- As guidelines e skills foram filtradas por relevância: nada de Laravel Cloud/Sail/Nightwatch, Inertia, Livewire, React, Vue, Pest ou Flux UI.
- O bloco de guidelines do Boost é gerenciado pela ferramenta e foi mantido separado das regras de domínio do projeto; o conteúdo original do `AGENTS.md` continua intacto.
- A validação do OpenCode foi feita com `XDG_CONFIG_HOME` e `XDG_DATA_HOME` isolados para não depender da configuração global do usuário, que está inválida para a versão 1.2.6.
- `CLAUDE.md` é redundante, pois apenas aponta para `AGENTS.md`, mas é inofensivo e não foi alterado.
- As fontes são servidas localmente pelo Vite/Bunny: os arquivos `.woff`/`.woff2` são gerados em `public/build/assets` e o layout usa a diretiva `@fonts`. Não há dependência de fonte em tempo de execução.

### Pendências e observações

- **Configuração global do OpenCode (histórico):** em 2026-11-30 o arquivo `C:\Users\rayhe\.config\opencode\opencode.jsonc` estava inválido para o OpenCode 1.2.6 (`mcp.servers` em vez do mapa direto de servidores) e continha configuração de provedor com credencial embutida. Na Fase 1C (2026-12-01) a configuração foi revalidada **sem** isolamento de `XDG_CONFIG_HOME`: `opencode debug config` retorna exit 0 e `opencode mcp list` conecta o Boost normalmente. A recomendação de mover a credencial do provedor para variável de ambiente continua válida; o arquivo global não foi alterado nesta fase.
- **Regeneração do MCP:** se `boost:install --mcp` for executado novamente, o Boost pode gravar `php` (PATH, versão 8.5) no comando. O caminho absoluto do PHP 8.4 deve ser mantido no `opencode.jsonc` ou configurado via `BOOST_PHP_EXECUTABLE_PATH`.
- **Skill global:** a skill `supabase-postgres-best-practices` permanece no diretório global do usuário, mas está bloqueada pela permissão `skill: "*": "deny"` do projeto. Não foi removida por estar fora do repositório.
- Nenhum banco MySQL foi criado ou alterado nesta fase, nenhuma migration/model/enum/seeder foi criada e nenhum push remoto foi feito.

## Fase 1C — MySQL e ambiente de testes (concluída)

### Entregas

- **OpenCode 1.2.6 validado sem isolamento XDG:** `opencode debug config` retornou exit 0 com o schema V1 resolvido e `opencode mcp list` mostrou `laravel-boost` conectado via `C:/wamp64/bin/php/php8.4.15/php.exe artisan boost:mcp`. Nenhuma credencial foi exibida.
- **Schemas criados** por script PHP/PDO com o PHP 8.4.15 (o cliente `mysql` segue bloqueado pela política do projeto; nenhuma permissão foi contornada): `avaliasaude` e `avaliasaude_test`, ambos `utf8mb4` / `utf8mb4_0900_ai_ci` e vazios (nenhuma migration executada).
- **Exceção local autorizada:** conexão como `root` sem senha em `127.0.0.1:3306` é exclusiva do desenvolvimento local. Produção/homologação exige usuário dedicado, senha forte e privilégios restritos ao schema.
- `.env` e `.env.example`: desenvolvimento com `SESSION_DRIVER=file`, `CACHE_STORE=file` e `QUEUE_CONNECTION=sync`; `APP_KEY` e demais valores preservados.
- `.env.testing` e `.env.testing.example`: banco `avaliasaude_test`, `SESSION_DRIVER=array`, `CACHE_STORE=array`, `QUEUE_CONNECTION=sync`; `APP_KEY` de teste gerada com `php artisan key:generate --env=testing`.
- `config/database.php`: collation padrão da conexão `mysql` em `utf8mb4_0900_ai_ci`.
- `phpunit.xml`: MySQL de teste com `force="true"` em `APP_ENV`, `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_CHARSET`, `DB_COLLATION`, `DB_URL`, `CACHE_STORE`, `QUEUE_CONNECTION` e `SESSION_DRIVER`.
- **Proteção em duas camadas:** `tests/bootstrap.php` valida ambiente, driver, host, porta, schema, usuário e `DB_URL` vazio antes do bootstrap; `Tests\TestCase::setUpTraits()` revalida a configuração resolvida, rejeita `DB_URL` preenchido e configuração em cache antes de `RefreshDatabase`/`DatabaseMigrations`.
- `.gitignore` revisado: `.env` e `.env.testing` permanecem ignorados; `.env.example` e `.env.testing.example` são versionáveis.
- `opencode.jsonc`: leitura e edição de `*.env.testing.example` liberadas; `.env` e `.env.testing` continuam protegidos; nenhuma outra permissão foi enfraquecida.
- `README.md` e `AGENTS.md` atualizados com a exceção local e a exigência de credenciais dedicadas em produção.

### Validação

| Comando | Resultado |
| --- | --- |
| `opencode debug config` (sem XDG) | ✅ Exit 0, schema V1 válido |
| `opencode mcp list` | ✅ `laravel-boost` conectado |
| `php artisan config:clear` | ✅ Cache de configuração limpo |
| `php artisan db:show` | ✅ MySQL 8.4.7, `avaliasaude`, 127.0.0.1:3306, root |
| `php artisan db:show --env=testing` | ✅ MySQL 8.4.7, `avaliasaude_test` |
| `php artisan test --no-ansi` | ✅ 2 testes, 2 asserções, 0 falhas, guards ativos |
| `GET http://127.0.0.1:8123/` | ✅ HTTP 200, PHP 8.4.15, cookie `avaliasaude-session` |
| Sessão em arquivo | ✅ 4 arquivos em `storage/framework/sessions`, sem tabela `sessions` |
| `vendor/bin/pint` | ✅ Sem pendências |

### Decisões

- A sessão em arquivo comprova que a página inicial funciona sem a tabela `sessions`.
- Usuários dedicados não foram criados nesta fase porque a autorização foi para `root` sem senha apenas em ambiente local; a exigência de credenciais dedicadas ficou registrada para produção.
- Nenhuma migration, seeder, `DROP`, `TRUNCATE` ou `migrate:fresh` foi executado.

## Fase 2B — Enums e testes unitários (concluída)

- Criados cinco enums PHP com valores `string`: `UserRole`, `ApprovalStatus`, `CycleStatus`, `EvaluationClassification` e `HelpArticleTargetRole`. Os valores seguem `docs/DATABASE-SCHEMA.md`.
- Criados cinco arquivos de testes unitários independentes do banco. A cobertura inclui a quantidade de cases, os valores exatos, as conversões por `from()` e `tryFrom()` e a rejeição de valores inválidos.
- Validação com PHP 8.4.15: 34 testes dos enums e 72 asserções aprovados. A suíte unitária completa passou com 35 testes e 73 asserções. O Pint em modo de verificação e a checagem de sintaxe passaram nos dez arquivos PHP. O autoload do Composer carregou os cinco enums.
- A suíte de funcionalidade requer conexão com o MySQL e ficou fora desta validação.

## Fase 2C — Migrations base (concluída)

- `database/migrations/2026_12_01_092403_create_departments_table.php`.
- `database/migrations/2026_12_01_092405_create_job_titles_table.php`.
- `database/migrations/2026_12_01_092406_add_profile_fields_to_users_table.php`.

- Aplicadas exclusivamente em `avaliasaude_test` com MySQL 8.4.7. O banco de desenvolvimento `avaliasaude` segue sem migrations executadas neste trabalho. `departments`, `job_titles` e `users` tinham zero registros após a validação.
- O teste de integração verificou estrutura, tipos, nulabilidade, valores padrão, índices efetivos, as duas chaves estrangeiras com `ON DELETE SET NULL`, exclusão lógica e preservação dos campos e do índice único de e-mail de `users`.
- O rollback foi executado após comprovar que as três migrations eram o único conteúdo do último lote e que as tabelas de dados estavam vazias. O MySQL restaurou `name` e `email` para 255 caracteres e preservou o índice único de e-mail. As três migrations foram reaplicadas com sucesso.
- A migration original de `users` falhou inicialmente porque o MySQL local usa MyISAM por padrão. Com autorização, a tabela parcial vazia no banco de testes foi removida e a base do Laravel foi aplicada com InnoDB na sessão de testes. A configuração global permaneceu intacta.
- PHP 8.4.15. A suíte completa passou com 41 testes e 175 asserções, incluindo 5 testes de integração com 101 asserções. Pint, sintaxe PHP e build frontend offline passaram.
- O usuário cadastrará todos os setores manualmente. A lista oficial dos 18 cargos segue pendente. As factories para dados de teste serão entregues em etapa posterior.

## Fase 2D — Migrations de funcionários e questionários (concluída)

- `database/migrations/2026_12_01_100725_create_employees_table.php`.
- `database/migrations/2026_12_01_100727_create_evaluation_templates_table.php`.
- `database/migrations/2026_12_01_100728_create_template_questions_table.php`.

- Aplicadas em ordem no lote 3 de `avaliasaude_test`, com MySQL 8.4.7 e InnoDB explícito nas três tabelas. O schema e as contagens de `departments`, `job_titles` e `users` foram conferidos antes e depois da execução e permaneceram iguais.
- Os testes confirmaram tipos, tamanhos, nulabilidade, defaults, índices e chaves estrangeiras efetivos. O CPF usa `CHAR(11)` com unicidade, e o índice de consulta de templates é composto e não único. O índice composto também atende à FK de cargo sem duplicação.
- As FKs de setor e cargo em funcionários e templates usam `RESTRICT`. As FKs de autoria usam `SET NULL`. A FK de perguntas para templates usa `CASCADE`. Funcionários e templates têm exclusão lógica.
- `employees`, `evaluation_templates` e `template_questions` foram criadas vazias e ficaram com zero registros. Nenhum setor, cargo, funcionário, questionário ou pergunta foi cadastrado. O banco de desenvolvimento `avaliasaude` permaneceu intacto.
- PHP 8.4.15. A suíte completa passou com 46 testes e 228 asserções, incluindo 5 testes novos de integração com 53 asserções. Pint, sintaxe PHP e build offline passaram.

## Fase 2E — Migrations de ciclos e avaliações (concluída)

- `database/migrations/2026_12_01_105600_create_evaluation_cycles_table.php`.
- `database/migrations/2026_12_01_105601_create_evaluations_table.php`.
- `database/migrations/2026_12_01_105603_create_evaluation_answers_table.php`.

- Aplicadas em ordem no lote 4 de `avaliasaude_test` com MySQL 8.4.7 e InnoDB explícito nas três tabelas. A introspecção comparou colunas, índices, chaves estrangeiras, engines e contagens das tabelas anteriores e confirmou sua preservação. O banco de desenvolvimento `avaliasaude` permaneceu intacto.
- A FK de autoria de ciclos usa `SET NULL`. As seis FKs de avaliações usam `RESTRICT`. As respostas usam `CASCADE` para a avaliação e `SET NULL` para a pergunta original.
- Os testes confirmaram tipos, tamanhos, nulabilidade, defaults, snapshots e índices efetivos. `uq_cycle_employee` garante a unicidade do par ciclo/funcionário e atende à FK de ciclo. `status` e `classification` usam `VARCHAR(20)`. A nota das respostas usa `TINYINT UNSIGNED`.
- `evaluation_cycles`, `evaluations` e `evaluation_answers` ficaram com zero registros. A validação foi feita por introspecção, sem dados fictícios ou seeders.
- PHP 8.4.15. A suíte completa passou com 52 testes e 294 asserções, incluindo 6 testes de integração da fase com 66 asserções. Pint em modo de verificação e sintaxe PHP passaram.

## Fase 2F — Migrations de releases, leituras e Central de Ajuda (concluída)

- `database/migrations/2026_12_01_113911_create_system_releases_table.php`.
- `database/migrations/2026_12_01_113913_create_user_release_reads_table.php`.
- `database/migrations/2026_12_01_113914_create_help_articles_table.php`.

- Aplicadas em ordem no lote 5 de `avaliasaude_test` com MySQL 8.4.7 e InnoDB explícito. A comparação de colunas, índices, chaves estrangeiras, engines e contagens confirmou a preservação das tabelas anteriores. O banco de desenvolvimento `avaliasaude` permaneceu intacto.
- `system_releases` usa JSON nativo em `changes`, unicidade de `version` e índices de publicação. `help_articles` usa `LONGTEXT` em `content`, unicidade de `slug` e índices de categoria, perfil e publicação. `target_role` usa `VARCHAR(20)` com padrão `all`. As FKs de autoria usam `SET NULL`.
- `user_release_reads` exige `read_at` e usa `CASCADE` nas FKs para usuários e releases. A restrição `uq_user_release` garante uma leitura por usuário e release e atende à FK de usuário sem índice redundante. As leituras têm apenas as quatro colunas previstas, e as três tabelas não têm exclusão lógica.
- As três tabelas novas ficaram com zero registros. A validação usou introspecção, sem dados fictícios ou seeders.
- PHP 8.4.15. A suíte completa passou com 58 testes e 337 asserções, incluindo 6 testes de integração da fase com 43 asserções. Pint em modo de verificação e sintaxe PHP passaram.

## Fase 2G — Models, CPF e factories (concluída)

- Implementados os Models `Department`, `JobTitle`, `Employee`, `EvaluationTemplate`, `TemplateQuestion`, `EvaluationCycle`, `Evaluation`, `EvaluationAnswer`, `SystemRelease`, `UserReleaseRead` e `HelpArticle`. O Model `User` existente foi adaptado.
- Os relacionamentos `belongsTo` e `hasMany` seguem as FKs implementadas, incluindo autoria, aprovação entre usuários, vínculos de avaliação e leituras de releases. O setor e o cargo da avaliação usam seus próprios IDs históricos e podem ser consultados após exclusão lógica.
- Os Models definem `$fillable` explicitamente. O preenchimento em massa de `User` aceita nome, e-mail e senha. Atribuições de perfil e aprovação são explícitas. Os casts usam os cinco enums existentes, booleanos, datas, timestamps, decimal com duas casas, JSON e hash de senha. A exclusão lógica está restrita a `Department`, `JobTitle`, `Employee` e `EvaluationTemplate`.
- `ValidCpf` verifica os dois dígitos e rejeita formatos inválidos e sequências repetidas. O mutator de `Employee` usa a mesma lógica para armazenar 11 dígitos e rejeitar CPF inválido. `formatted_cpf` apresenta a máscara `000.000.000-00`.
- Criadas ou adaptadas as dez factories previstas. A factory de avaliações gera vínculos compatíveis com os snapshots do funcionário, e a de funcionários gera CPFs válidos e distintos.
- PHP 8.4.15. A suíte completa passou com 102 testes e 689 asserções. Os testes específicos passaram com 17 testes de CPF e 34 asserções, 23 de Models e 247 asserções e 4 de factories e 71 asserções. Pint em modo de verificação e sintaxe PHP passaram nos 26 arquivos PHP da entrega.
- Os testes com escrita usaram transações em `avaliasaude_test`. A comparação antes e depois confirmou zero registros nas 12 tabelas de domínio. O banco de desenvolvimento, as migrations, os guards de teste e o seeder existente foram preservados.

## Fase 3 — Autenticação, aprovação de coordenadores e RBAC (concluída)

- Login e logout usam sessões nativas do Laravel, regeneração de sessão, validação, proteção CSRF, opção de permanecer conectado e bloqueio de contas inativas. O login aceita até cinco tentativas por e-mail e IP e até 30 por IP, por minuto. As falhas de credenciais usam a mesma mensagem para e-mail desconhecido, senha incorreta e conta inativa.
- O autocadastro exige setor ativo e não excluído, cria apenas coordenadores pendentes e rejeita campos de perfil e aprovação enviados pelo cliente. Depois do cadastro o usuário é autenticado e encaminhado ao status. A tela informa quando nenhum setor ativo está disponível.
- Rotas de acesso validadas: `GET/POST /login`, `GET/POST /cadastro`, `POST /logout`, `GET /status-cadastro` e `GET /dashboard`. `EnsureUserIsActive` protege status e painel. `EnsureUserIsApproved` restringe o painel, que exibe uma página provisória.
- As nove Policies foram verificadas pelo Gate para os cinco perfis do PRD. As autorizações abrangem o isolamento do setor do coordenador, a aprovação de coordenadores pendentes por Superadmin e RH, as avaliações de funcionários ativos em ciclos abertos e a visibilidade de releases e artigos.
- `app:bootstrap-superadmin` foi registrado e documentado no README. O comando exige terminal interativo, senha oculta confirmada com pelo menos 12 caracteres e recusa a criação se já houver um Superadmin. A criação usa transação e bloqueio por banco. A validação cobriu as verificações prévias sem executar o comando.
- PHP 8.4.15. `php artisan test` passou com 137 testes e 1.117 asserções. Pint, sintaxe PHP, listagem de rotas, registro do comando e build local offline passaram. Os testes reverteram suas transações em `avaliasaude_test`. As 12 tabelas de domínio tinham zero registros antes e depois. O banco de desenvolvimento permaneceu intacto.
- A composição do público `gestao` da Central de Ajuda permanece pendente. A leitura desse público fica restrita ao Superadmin. A fila e os Controllers de aprovação, assim como os módulos de negócio e o painel gerencial, permanecem nas fases previstas.

## Fase 4 — Backend funcional (concluída)

- Implementados `EvaluationScoringService`, `TemplateResolverService`, `EvaluationSubmissionService` e `TemplateDuplicatorService`. O `TemplateManagementService` centraliza a escrita de templates e bloqueia o cargo durante a verificação de unicidade para impedir dois templates ativos no mesmo par de cargo e setor.
- Entregues 12 Controllers e 13 Form Requests para aprovação de coordenadores, setores, cargos, funcionários, templates, perguntas, ciclos, avaliações, painel, relatórios, artigos e releases. As rotas usam autenticação, conta ativa, aprovação, Policies e escopo de setor. Os módulos retornam JSON, e o painel oferece métricas em JSON e preserva a página provisória em HTML.
- A aprovação é limitada a coordenadores pendentes e registra decisão, autor e data. Os cadastros usam exclusão lógica onde prevista. O CPF é normalizado antes da verificação de unicidade, que também considera cadastros excluídos logicamente. Coordenadores não podem transferir funcionários entre setores.
- Templates específicos têm prioridade sobre os gerais ativos. A cópia é criada ativa no destino e preserva todas as perguntas, inclusive inativas. Ciclos seguem `draft` → `open` → `closed`, com abertura e fechamento explícitos e sem reabertura. As datas definem o período e devem estar em ordem, sem transições automáticas.
- A submissão recalcula a média e a classificação, grava os snapshots e usa transação, bloqueios e `uq_cycle_employee`. Os testes conferiram a contenção com uma segunda conexão MySQL e o rollback após uma colisão no índice único.
- O painel calcula a conclusão por setor para o ciclo selecionado ou o aberto mais recente, considerando funcionários ativos que ainda pertencem ao setor. Relatórios e CSV usam o setor histórico da avaliação, com filtros, histórico individual, paginação e carregamento antecipado. O CSV inclui BOM UTF-8 e neutraliza fórmulas em valores de texto.
- Artigos publicados são filtrados por perfil e categoria. O público `gestao` permanece restrito ao Superadmin. A publicação de releases preserva a data original e `POST /releases/{release}/mark-read` preserva a primeira leitura por usuário.
- PHP 8.4.15. A suíte completa passou com 177 testes e 1.478 asserções. Os testes específicos desta fase passaram com 40 testes e 361 asserções. Pint em modo de verificação, sintaxe PHP e a verificação das 56 rotas protegidas passaram.
- As 12 tabelas de domínio em `avaliasaude_test` tinham zero registros antes e depois dos testes. O banco de desenvolvimento, as migrations, os guards e os seeders foram preservados.

## Fase 5 — Landing institucional e interface do sistema (concluída)

- A landing em `GET /` reúne navegação, hero com mockup estático, comparação Antes e Agora, etapas de uso, simulador de faixas, perfis e governança, chamada final e rodapé. GSAP 3.15.1 com ScrollTrigger foi a única dependência acrescentada. As animações respeitam a preferência por movimento reduzido.
- O design system usa Teal institucional, Plus Jakarta Sans, Inter e as quatro cores de desempenho. A interface compartilha componentes Blade de controles, feedback, tabelas, paginação, modais e estados vazios. O layout autenticado apresenta a navegação permitida pelo Gate para cada perfil, com menu móvel, identificação e logout.
- Entregues as telas de acesso e status, dashboard, aprovação, setores, cargos, funcionários, questionários, ciclos, avaliações, relatórios, ajuda e versões. Os formulários interativos usam os endpoints JSON existentes. A prévia de nota é local e a média final é calculada no servidor. A lista completa de perguntas é reordenada em uma transação.
- O modal mostra a última release publicada ainda não lida e registra a leitura com CSRF. A landing oferece prévia somente de leitura quando há release publicada. O público `gestao` da Central de Ajuda continua restrito ao Superadmin até definição da sua composição.
- PHP 8.4.15. A suíte completa passou com 188 testes e 1.639 asserções. Os testes de Feature desta fase passaram com 11 testes e 161 asserções. Pint em modo de verificação, sintaxe PHP e JavaScript, rotas, build local e os assets de produção passaram.
- No Edge local, o portal, o acesso e as telas principais foram verificados em 360, 390, 768, 1024 e 1440 px. Os demais módulos foram verificados em 360 e 1440 px. Foram exercitados menus, Escape, simulador, movimento reduzido e máscara de CPF. O fluxo visual de avaliação usou respostas em memória para conferir notas, média, envio e atualização do estado.
- Comparação antes e depois em `avaliasaude_test` confirmou zero registros em cada uma das 12 tabelas de domínio. Os testes reverteram as transações. O banco de desenvolvimento, migrations, seeders e guards de teste foram preservados.

## Fase 6 — Auditoria de qualidade e validação local do MVP (concluída)

### Cobertura confirmada

| Requisitos | Evidência automatizada |
| --- | --- |
| RF01–RF04 · Login, cadastro e aprovação | `AuthenticationTest`, `CoordinatorRegistrationTest`, `ApprovalAccessTest`, `CoordinatorApprovalWorkflowTest` e jornada em `MvpAcceptanceTest`. |
| RF05–RF08 · Setores, cargos, funcionário, CPF e isolamento | `ValidCpfTest`, `BaseRecordsWorkflowTest`, `RbacPoliciesTest`, `PhaseFiveInterfaceTest` e validações de schema e Models. |
| RF09–RF11 · Questionários, perguntas, ordem e duplicação | `QuestionnaireWorkflowTest` e reordenação com verificação de escopo em `PhaseFiveInterfaceTest`. |
| RF12–RF18 · Ciclos, questionário automático, avaliação, nota e histórico | `EvaluationWorkflowTest`, `EvaluationSchemaTest`, `EvaluationScoringServiceTest`, `ModelRelationshipsTest` e a prévia de nota em `evaluation-preview.test.mjs`. Inclui bloqueio concorrente em segunda conexão, índice único e rollback. |
| RF19–RF20 · Dashboard, histórico, filtros e CSV | `ReportWorkflowTest` e `PhaseFiveInterfaceTest`, incluindo escopo histórico, exportação e neutralização de fórmulas. O layout de impressão foi revisado no CSS. |
| RF21–RF23 · Ajuda, releases e leitura | `HelpAndReleaseWorkflowTest`, `PhaseFiveInterfaceTest` e verificações de escaping e CSRF em `MvpAcceptanceTest`. |
| Portal e painéis | `PhaseFiveInterfaceTest` verifica a landing e a navegação dos cinco perfis. O novo teste de jornada reúne as rotas HTML e os endpoints críticos em um único fluxo HTTP. |

### Correções e validações

- Corrigido o descarte silencioso de bytes após o 72º no bcrypt. Cadastro, login e criação inicial de Superadmin passam a validar o limite em bytes. A validação do comando foi revisada em código e o comando permaneceu sem execução.
- Os campos MySQL `TEXT` de descrição de cargo, texto de pergunta, observações de avaliação e resumo de release agora rejeitam, com 422, entradas acima de 65.535 bytes. A prévia de nota passou a arredondar centésimos como o servidor.
- Revisados autorização no servidor, escopo por setor, IDs em rotas, atribuição em massa, validação, escaping, CSRF, consultas parametrizadas, sessão, CSV, snapshots e bloqueios. As listagens críticas e a exportação carregam as relações necessárias. A auditoria de consulta foi feita por leitura de código, sem medição de carga em produção.
- PHP 8.4.15. Preservados os 188 testes anteriores. A suíte passou com **197 testes e 1.733 asserções**. Foram acrescentados nove casos PHPUnit e três testes JavaScript, todos aprovados. Os testes novos cobrem jornada completa, CSRF, escaping, limites dos formulários e prévia da classificação.
- Pint em modo de verificação, sintaxe de 149 arquivos PHP e oito JavaScript, 66 rotas da aplicação (59 com autenticação, conta ativa e aprovação), `composer validate --strict`, `composer audit` e `npm run build` passaram. O Composer retornou zero avisos de segurança e zero pacotes abandonados na consulta.
- Contagens antes e depois em `avaliasaude_test`: **0** em cada uma de `departments`, `job_titles`, `users`, `employees`, `evaluation_templates`, `template_questions`, `evaluation_cycles`, `evaluations`, `evaluation_answers`, `system_releases`, `user_release_reads` e `help_articles`. As transações foram revertidas. Banco de desenvolvimento, arquivos de ambiente, guards de teste e migrations preservados.

### Pendências para disponibilização

- Validar, na infraestrutura de homologação ou produção, HTTPS, cookies de sessão, `APP_DEBUG=false`, gestão de `APP_KEY`, conta MySQL dedicada, logs sem exposição de dados pessoais e procedimentos de backup e restauração. Esses controles operacionais não foram verificados nesta auditoria local.
- Cadastrar manualmente os setores e a lista oficial dos 18 cargos quando estiver disponível. Preparar os questionários e o conteúdo de ajuda e versões aprovados para uso. O público `gestao` continua restrito ao Superadmin até definição.
- Homologar o fluxo com usuários e medir a meta de menos de três minutos. O teste HTTP confirma o funcionamento da jornada.

## Fase 7 — GitHub público e preparação da implantação (preparação concluída)

### Entregas

- **Repositório público criado:** `https://github.com/rayhenrique/avaliasaude`, proprietário `rayhenrique`, visibilidade `PUBLIC`, branch principal `main` e remote `origin` configurado. O repositório foi criado vazio, sem README, licença ou arquivos remotos duplicados.
- **Commit inicial publicado:** `ea9cb86` (`feat: consolidar AvaliaSaude e preparar implantacao`) enviado para `origin/main` com confirmação explícita da permissão `git push`.
- **`deploy.md`:** guia em português brasileiro com pré-requisitos, configuração do CloudPanel, MySQL, primeira instalação, atualizações, backup e rollback, operação, solução de problemas e checklist de segurança. O documento usa `<SITE_USER>` e `<HOST_DA_VPS>` como placeholders e não contém senhas.
- **`deploy.sh`:** script Bash com `--help`, `--check`, execução padrão e `--migrate`. Recusa execução como `root`, detecta o próprio diretório, aceita `PHP_BIN`, `COMPOSER_BIN`, `NODE_BIN`, `NPM_BIN`, `DEPLOY_BRANCH` e `GIT_REMOTE`, atualiza apenas com fast-forward, usa trap para sair da manutenção e exige `CONFIRM_DB_BACKUP=YES` para migrations.
- **`README.md`:** atualizado com link do repositório, link do `deploy.md`, tecnologias, instalação local e comandos do script. O README não afirma que o sistema está publicado.
- **`opencode.jsonc`:** permissão `git push *` alterada de `deny` para `ask`, conforme exigido para publicar com confirmação explícita.
- **Auditoria de segurança:** nenhum `.env`, `.env.testing`, `.env.production`, dump SQL, backup, log, chave privada, certificado, `auth.json` ou credencial do Composer foi encontrado entre os arquivos versionáveis. Não havia histórico Git antes do commit inicial. `.env` e `.env.testing` permanecem ignorados; `.env.example` e `.env.testing.example` são preservados. Nenhum valor secreto foi impresso.
- **Nenhuma conexão com a VPS, nenhum comando SSH, nenhuma alteração no CloudPanel, nenhum certificado emitido e nenhuma alteração nos bancos local ou de testes.**

### Validação

| Comando | Resultado |
| --- | --- |
| `bash -n deploy.sh` | ✅ Sintaxe válida (GNU Bash 5.3.20) |
| `./deploy.sh --help` | ✅ Ajuda exibida; opção inválida rejeitada com exit 1 |
| `./deploy.sh --check` | ✅ Comportamento esperado: detectou `APP_ENV` local, `DB_PASSWORD` vazia, árvore não commitada e remote ainda vazio antes do push; não atualizou código nem tocou no banco |
| `composer validate --strict` | ✅ `composer.json` válido |
| Sintaxe PHP (`php -l`) | ✅ 0 falhas nos arquivos do projeto |
| `php artisan test --no-ansi` | ✅ 197 testes, 1.733 asserções, 0 falhas |
| `php artisan optimize` / `optimize:clear` | ✅ Caches de config, eventos, rotas e views gerados e limpos |
| `git diff --check` | ✅ Sem erros de whitespace |
| `git push -u origin main` | ✅ Commit inicial publicado; branch `main` rastreada em `origin/main` |
| Auditoria de segredos | ✅ Nenhum segredo, dump, chave ou credencial versionável |
| `npm run build` | ✅ Vite 8.4.0, build concluído em 1,91 s |
| `php artisan test --no-ansi` (repetição) | ✅ 197 testes, 1.733 asserções, 0 falhas após o ajuste de whitespace |

Observação: `resources/js/landing.js` e `resources/views/welcome.blade.php` receberam apenas remoção de espaços em branco no fim de linhas/arquivo para que `git diff --check` passasse. Nenhum comportamento foi alterado; o build e a suíte foram repetidos depois do ajuste.

### Pendências

- Executar a primeira instalação na VPS Hostinger, com backup, `.env` de produção, `APP_KEY`, dependências, assets, SSL, permissões e migration autorizada.
- Validar em produção HTTPS, cookies `Secure`, `APP_DEBUG=false`, usuário MySQL dedicado, logs sem dados pessoais e backup/restauração.
- Criar o primeiro Superadmin na instalação real e cadastrar setores, cargos, funcionários, questionários e conteúdo de ajuda aprovados.
- O sistema **não** está publicado em produção.

## Fase 8 — Versionamento automático com SemVer, Conventional Commits e GitHub Actions (concluída e publicada como v1.0.0)

### Entregas

- **Dependências de desenvolvimento:** `semantic-release@25.0.9`, `@commitlint/cli@21.3.0`, `@commitlint/config-conventional@21.3.0` e `conventional-changelog-conventionalcommits@9.3.1`. O preset foi fixado no major 9 porque o `@semantic-release/release-notes-generator@14.1.1` usa `conventional-changelog-writer@8`; o major 10 do preset exige writer 9 ou superior e quebrava a geração das notas.
- **`package.json`:** passou a declarar `"name": "avaliasaude"`, manteve `"private": true`, scripts e dependências existentes e recebeu o bloco `repository` apontando para o GitHub. O `package-lock.json` foi sincronizado.
- **`.releaserc.json`:** branch `main`, `tagFormat` `v${version}`, breaking change → major, `feat` → minor e `fix`, `docs`, `test`, `chore`, `ci`, `refactor`, `perf`, `build`, `style` e `revert` → patch. As notas são agrupadas em Novidades, Correções, Melhorias, Documentação e Manutenção. Não há `@semantic-release/git`, não há publicação no npm e a versão não é gravada no `package.json`.
- **`commitlint.config.cjs`:** estende `@commitlint/config-conventional`; mensagens fora do padrão bloqueiam o workflow antes do `semantic-release`.
- **`.github/workflows/release.yml`:** dispara apenas em push para `main`, usa `ubuntu-latest`, `fetch-depth: 0`, Node 24, `npm ci`, valida cada commit novo com `commitlint`, executa `semantic-release`, declara somente `contents: write`, usa o `github.token` automático e controla concorrência com o grupo `release-main`. Não usa PAT, segredos da VPS, SSH ou `deploy.sh`.
- **`CHANGELOG.md`:** criado como índice para as GitHub Releases, com explicação do fluxo, consulta da versão atual e separação entre versionamento e implantação.
- **Documentação:** `README.md` recebeu link de Releases e a seção de versionamento; `AGENTS.md` recebeu as regras de Conventional Commits e a separação entre release e deploy; `deploy.md` recebeu a seção de versionamento, escrita de commits, consulta de versões, verificação do workflow e atualização da VPS após a publicação. `deploy.sh` permaneceu inalterado.

### Publicação

- Commit `0d81007` (`ci(release): configura versionamento automatico`) enviado para `origin/main`.
- Workflow **Release** (run `46927342849`) concluído com sucesso em 2026-12-02.
- Tag `v1.0.0` e GitHub Release publicadas em https://github.com/rayhenrique/avaliasaude/releases/tag/v1.0.0.
- As notas foram geradas em português com as seções Novidades, Documentação e Manutenção.
- Nenhum deploy, conexão SSH, migration ou alteração na VPS foi executado.

### Validação

| Comando / verificação | Resultado |
| --- | --- |
| `npm ci` | ✅ Lockfile sincronizado e instalação concluída; o servidor Vite local foi encerrado antes porque mantinha o binário do `lightningcss` travado |
| `npm ls --depth=0` | ✅ Dependências esperadas instaladas, incluindo `semantic-release@25.0.9` e preset `9.3.1` |
| `npm run build` | ✅ Build Vite concluído com sucesso |
| `commitlint` com mensagens válidas | ✅ `feat`, `fix`, `docs`, `refactor`, `test`, `chore`, `ci`, `style` e breaking com `!` retornaram exit 0 |
| `commitlint` com mensagens inválidas | ✅ Mensagens sem tipo, com tipo inexistente ou sem dois-pontos retornaram exit 1 |
| Histórico publicado | ✅ `1bbbe65`, `fd7b3bb` e `5edad49` passam; o commit raiz `ea9cb86` falha apenas em `body-max-line-length` (linha de 123 caracteres), regra posterior à publicação. O histórico não foi reescrito e pushes normais validam somente os commits novos |
| Regras do `semantic-release` | ✅ `feat` → minor; `fix`, `docs`, `chore`, `ci`, `refactor`, `perf`, `test`, `build`, `style` e `revert` → patch; breaking com `!` ou `BREAKING CHANGE:` → major; mensagem não convencional → sem release |
| Notas em português | ✅ Seções Novidades, Correções, Melhorias, Documentação, Manutenção e BREAKING CHANGES geradas corretamente |
| `npm audit --omit=dev` | ✅ 0 vulnerabilidades nas dependências de produção |
| `npm audit` (desenvolvimento) | ⚠️ 23 avisos (21 moderados, 2 altos) nas ferramentas de desenvolvimento; não corrigidos para não alterar o comportamento do toolchain nesta fase |
| `git diff --check` | ✅ Sem erros de whitespace |

### Pendências

- A publicação da release **não** atualiza a VPS, não executa migrations e não chama o `deploy.sh`. A atualização do servidor continua manual, conforme `deploy.md`.
- O commit raiz publicado tem uma linha de corpo acima de 100 caracteres. Como ele já está no histórico remoto, não será reescrito; a validação automática cobre os commits novos de cada push.

### Retomada da Fase 8 — Gestão administrativa de usuários (concluída em 02/12/2026)

- A retomada partiu da `main`, com a sincronização de releases no commit local `071a734`. A gestão já tinha esboços de rotas, controller JSON, policy, Form Requests e serviço. A fila de aprovações já existia no painel, e a nova tela de Usuários ainda estava pendente.
- O Superadmin pode abrir **Usuários** no painel, pesquisar por nome ou e-mail, combinar filtros de perfil, setor, situação da conta e aprovação, consultar páginas com 15 registros, ver detalhes, cadastrar, editar, ativar, inativar e redefinir senhas. O cadastro de coordenador começa pendente. Alterar o setor de um coordenador mantém a situação da aprovação.
- `/painel/usuarios` e `/users` exigem Superadmin ativo e aprovado. Os outros quatro perfis recebem HTTP 403. As rotas existentes em `/coordinator-approvals` também exigem Superadmin e compartilham o serviço que registra a decisão. A regra anterior que autorizava o RH foi substituída nesta entrega.
- As alterações que podem reduzir o número de Superadmins ativos usam transações com bloqueios de linha. Cada operação de escrita revalida o administrador com o registro bloqueado. A inativação e a redefinição de senha revogam o token de acesso persistente e as sessões armazenadas no banco. Contas, avaliações, respostas e vínculos históricos são preservados.
- **Backend** — `UserController.php`, `UserManagementService.php`, `UserPolicy.php` (renomeada de `UserApprovalPolicy.php`), `UserFilterRequest.php`, `UserRequest.php`, `UserPasswordRequest.php` e `UserRejectRequest.php`. A request de rejeição anterior foi incorporada à nova. Rotas, controller de aprovações e provider atualizados.
- **Interface** — `PanelPageController.php`, `PanelNavigation.php`, `resources/js/app.js`, `resources/js/panel-users.js`, `panel/users.blade.php`, `panel/user-password-fields.blade.php`, `panel/module.blade.php`, `auth/pending.blade.php` e `landing/steps.blade.php`.
- **Testes** — `UserManagementTest.php` e `UserManagementConcurrencyTest.php`, com 17 casos e 180 asserções. Foram ajustadas as expectativas de permissão em `CoordinatorApprovalWorkflowTest.php`, `MvpAcceptanceTest.php`, `PhaseFiveInterfaceTest.php` e `RbacPoliciesTest.php`. O teste de concorrência verifica a disputa por bloqueios em duas conexões MySQL e a recusa da operação de um administrador cujo acesso acabou de ser revogado.

| Verificação | Resultado |
| --- | --- |
| Suíte completa com PHP 8.4.15 e PHPUnit 12.5.45 | 234 testes, 2.008 asserções, zero falhas |
| Regressão específica da Fase 9 | 20 testes, 103 asserções, zero falhas |
| Pint em modo de verificação, sintaxe PHP, listagem de rotas e `git diff --check` | Aprovados |
| `composer validate --strict` e `composer audit` | Aprovados, sem avisos de vulnerabilidade |
| `npm run build` | Aprovado com Vite 8.4.0 |
| Chrome em 1366 × 900 e 375 × 844 | Navegação, cadastro, edição, busca, aprovação, status e senha verificados no fluxo da aplicação, sem rolagem horizontal ou erros de console na validação final |
| Banco `avaliasaude_test` no MySQL 8.4.7 | Testes e validação visual isolados. Usuários, setores, avaliações, respostas, sessões, versões e leituras sem registros após a limpeza das contas fictícias |

A entrega usou o schema existente. O versionamento automático, a sincronização de releases, o modal individual de novidades e os arquivos de deploy foram preservados. A publicação e a sincronização na VPS dependem do próximo deploy autorizado.

## Fase 9 - Sincronização automática de versões e modal de novidades (concluída)

### Entregas

- **Comando `php artisan releases:sync {version}`:** valida a tag exata no formato `vX.Y.Z`, consulta a API pública `https://api.github.com/repos/rayhenrique/avaliasaude/releases/tags/<tag>` com timeout de 10 segundos e timeout de conexão de 5 segundos. Não usa PAT, token, GitHub Secrets ou credenciais. Rejeita release inexistente (404), erro HTTP, timeout, JSON inválido, tag divergente, rascunho e pré-lançamento.
- **Conversão das notas:** `ReleaseNotesFormatter` lê as seções geradas pelo `semantic-release`, converte `Novidades`, `Correções` e `Melhorias` em `new`, `fixed` e `improved`, remove links de commit, hashes, escopos convencionais e marcações Markdown e ignora `Documentação`, `Manutenção`, testes, CI e infraestrutura. O título usa o nome da release ou `Atualização vX.Y.Z`; o resumo informa a contagem de novidades/correções/melhorias ou uma mensagem de manutenção quando não há mudança visível.
- **Persistência idempotente:** `ReleaseSyncService` grava em `system_releases` com `is_published = true`, `published_at`, `github_tag_url` e `created_by = null`. Uma versão já existente não é duplicada nem tem título, resumo ou itens sobrescritos; se estiver como rascunho, apenas é publicada e recebe os campos técnicos ausentes. O histórico nunca é apagado.
- **Integração com o deploy:** `deploy.sh` passou a executar `git fetch --tags`, identifica a tag exata do HEAD com `git describe --tags --exact-match --match 'v[0-9]*' HEAD` e chama `releases:sync` após `artisan optimize`. Se não houver tag exata ou a API falhar, o deploy apenas registra aviso e mantém o site disponível; a sincronização pode ser repetida manualmente.
- **Modal existente:** `ReleaseNoticeComposer` passou a escolher a versão publicada não lida mais antiga primeiro. A leitura continua individual em `user_release_reads`, registrada somente no botão **Entendi**; fechar o modal não marca a versão como lida. A sincronização não é executada em logins ou carregamentos de página.
- **Sem migration e sem dependências novas:** a estrutura `system_releases` e `user_release_reads` foi reaproveitada. Nenhum pacote, MCP, plugin ou subagente foi adicionado.

### Arquivos criados e alterados

- Criados: `app/Services/ReleaseNotesFormatter.php`, `app/Services/ReleaseSyncService.php`, `app/Console/Commands/SyncRelease.php`, `tests/Feature/ReleaseSyncCommandTest.php`, `tests/Feature/ReleaseNoticeTest.php`.
- Alterados: `app/View/Composers/ReleaseNoticeComposer.php`, `deploy.sh`, `deploy.md`, `README.md`, `AGENTS.md`, `docs/TASKS.md`, `docs/PROGRESS.md`.

### Validação

| Comando / verificação | Resultado |
| --- | --- |
| `php artisan test --no-ansi` | OK — 217 testes, 1.836 asserções, 0 falhas |
| Testes específicos da Fase 9 | OK — 20 testes, 103 asserções |
| `vendor/bin/pint --dirty --format agent` | OK — sem pendências de estilo |
| Sintaxe PHP (`php -l`) | OK — 0 falhas nos arquivos criados/alterados |
| `php artisan list` | OK — comando `releases:sync` registrado |
| `php artisan route:list --except-vendor` | OK — rotas de releases e painel preservadas |
| `composer validate --strict` | OK — `composer.json` válido |
| `composer audit` | OK — nenhuma vulnerabilidade conhecida |
| `npm run build` | OK — Vite 8.4.0, build concluído |
| `bash -n deploy.sh` | OK — sintaxe do script válida |
| `git diff --check` | OK — sem erros de whitespace |
| Banco `avaliasaude_test` antes/depois | 0 registros em todas as tabelas verificadas; a suíte usa transações e não deixou dados |
| Banco `avaliasaude` | Não foi alterado; permanece sem tabelas migradas no ambiente local |

### Pendências

- Executar a sincronização real na VPS somente após o próximo deploy autorizado. Enquanto isso, o sistema continua dependendo do comando manual `php artisan releases:sync <tag>`.
- A sincronização usa a API pública do GitHub; se houver limite de requisições ou indisponibilidade, repetir o comando depois. O site não é derrubado por essa falha.
- Releases cadastradas manualmente e publicadas pelo Superadmin continuam visíveis, pois a publicação manual é uma ação administrativa explícita. O fluxo automático não cria novidades apenas com a publicação no GitHub.

## Fase 10A — Coordenadores com múltiplos setores (concluída em 02/12/2026)

O Superadmin pode consultar, adicionar e remover setores no módulo **Usuários**, selecionar o principal entre os setores vinculados e confirmar a alteração. Na tela de funcionários, o coordenador pode escolher um setor autorizado no cadastro. A edição mantém o setor do funcionário.

- A migration `2026_12_02_145833_create_coordinator_department_table.php` cria a tabela intermediária em InnoDB, com chave primária composta por usuário e setor, três chaves estrangeiras, autor opcional e timestamps. O preenchimento inicial associa cada coordenador legado ao setor principal existente. Cadastros sem setor continuam sem associação até a regularização.
- `User::coordinatorDepartments()` e `Department::coordinators()` representam os vínculos. `users.department_id` identifica o principal. A autorização consulta os vínculos atuais e considera setores ativos e não excluídos logicamente. O cadastro público mantém o status pendente e registra o vínculo inicial sem autor administrativo. A troca de perfil remove os vínculos de coordenador na mesma transação.
- As rotas existentes de usuários aceitam `department_ids` na criação e edição de coordenadores. A lista enviada substitui os vínculos anteriores e deve incluir o setor principal. Uma edição parcial que omite a lista preserva os vínculos existentes.
- A proteção foi aplicada a `/departments`, `/employees`, `/cycles/{cycle}/eligible-employees`, questionário e envio de avaliação, `/evaluations`, `/dashboard` e `/reports`, inclusive histórico, opções e CSV. Após uma transferência, o coordenador só vê a avaliação se tiver acesso ao setor atual do funcionário e ao setor registrado no momento da avaliação. As avaliações e respostas ficam preservadas para os perfis autorizados.

### Arquivos

- **Criados** — `database/migrations/2026_12_02_145833_create_coordinator_department_table.php`, `app/Services/EmployeeManagementService.php` e `tests/Feature/CoordinatorDepartmentsTest.php`.
- **Backend** — models `User`, `Department` e `Evaluation`; policies `AccessPolicy`, `EmployeePolicy` e `EvaluationPolicy`; controllers `RegisteredCoordinatorController`, `DashboardController`, `DepartmentController`, `EmployeeController`, `EvaluationController`, `PanelPageController`, `ReportController` e `UserController`; requests `RegisterCoordinatorRequest`, `DashboardRequest`, `EmployeeRequest`, `ReportRequest` e `UserRequest`; serviços `EvaluationSubmissionService` e `UserManagementService`; navegação `PanelNavigation`.
- **Interface** — `resources/js/panel-records.js`, `resources/js/panel-users.js`, `resources/views/panel/record-editor.blade.php` e `resources/views/panel/users.blade.php`.
- **Fixtures e testes existentes** — `UserFactory`, `CoordinatorApprovalWorkflowTest`, `CoordinatorRegistrationTest`, `EvaluationWorkflowTest`, `PhaseFiveInterfaceTest` e `RbacPoliciesTest`.

### Validação

| Verificação | Resultado |
| --- | --- |
| PHPUnit completo com PHP 8.4.15 | 245 testes e 2.152 asserções, zero falhas |
| Testes novos | 11 testes e 139 asserções, incluindo chaves estrangeiras, backfill, permissões, vigência dos vínculos e preservação do histórico |
| Regressão específica da Fase 9 | 20 testes e 103 asserções, zero falhas |
| Pint, sintaxe PHP e rotas | Aprovados |
| Composer validate e audit | Aprovados, sem avisos de vulnerabilidade |
| Build do Vite | Aprovado |
| Chrome em desktop e celular | Fluxo de adicionar, remover, trocar o principal e confirmar exercitado na tela com respostas HTTP simuladas. Sem rolagem horizontal nem erros de console no fluxo verificado |
| MySQL 8.4.7 | Migration validada em `avaliasaude_test`. Tabela InnoDB, três chaves estrangeiras e zero registros residuais nas tabelas verificadas |
| `git diff --check` | Aprovado |

O MySQL local usou MyISAM na primeira execução da migration. A tabela nova foi corrigida no schema isolado, e a migration declara InnoDB explicitamente. A Fase 9, os arquivos de deploy e as configurações de isolamento dos testes foram preservados. A aplicação da migration fora do banco de testes fica para uma implantação autorizada.

## Fase 10B — Questionário institucional e complementares (concluída em 02/12/2026)

- O padrão institucional ativo é obrigatório e tem setor e cargo nulos. A aplicação inclui o complementar ativo para a combinação exata de setor e cargo do funcionário. Quando a combinação não existe, inclui os complementares individuais disponíveis. Cada escopo admite um modelo ativo.
- O envio exige todas as perguntas ativas das partes atribuídas e grava uma única avaliação por funcionário e ciclo. A média oficial usa as respostas do padrão e mantém o arredondamento e as faixas anteriores. Cada complementar tem resultado próprio, sem classificação institucional. Um complementar sem perguntas ativas aparece sem média e não bloqueia o envio.
- A migration incremental `2026_12_02_151719_add_institutional_questionnaires.php` torna o cargo opcional no modelo, cria o índice único de escopo ativo e adiciona `evaluation_questionnaires`, a referência de origem em `evaluation_answers` e a ordem arquivada da pergunta. `evaluation_configuration` contém a linha técnica que serializa a abertura ou o encerramento de ciclos e as alterações nos questionários.
- Os detalhes históricos usam o ID, nome e tipo congelados de cada modelo, e o texto, ordem e nota de cada resposta. As médias e classificações antigas continuam como foram gravadas. O dashboard, os relatórios e o CSV continuam baseados nos resultados armazenados por avaliação.
- O módulo **Questionários** exibe escopo, setor, cargo, quantidade e situação. A tela **Avaliar equipe** mostra a contagem e o progresso de cada parte e a prévia da média oficial. O histórico apresenta médias complementares separadas e identifica respostas legadas.

### Arquivos da Fase 10B

- **Criados** — `database/migrations/2026_12_02_151719_add_institutional_questionnaires.php`, `app/Enums/QuestionnaireType.php`, `app/Models/EvaluationQuestionnaire.php`, `app/Services/EvaluationCycleService.php` e `tests/Feature/InstitutionalQuestionnaireTest.php`.
- **Backend** — `Evaluation`, `EvaluationAnswer`, `EvaluationTemplate`, `EvaluationTemplateRequest`, `EvaluationCycleController`, `EvaluationController`, `EvaluationTemplateController`, `TemplateQuestionController`, `TemplateResolverService`, `TemplateManagementService`, `TemplateDuplicatorService` e `EvaluationSubmissionService`.
- **Interface** — `resources/js/panel-records.js`, `resources/js/panel-evaluation.js` e as views `module`, `record-editor`, `question-builder`, `evaluations` e `reports` em `resources/views/panel/`.
- **Fixtures e testes existentes** — `EvaluationTemplateFactory`, `CoordinatorDepartmentsTest`, `DatabaseTextValidationTest`, `EmployeeAndQuestionnaireSchemaTest`, `EvaluationSchemaTest`, `EvaluationWorkflowTest`, `MvpAcceptanceTest` e `QuestionnaireWorkflowTest`.
- **Documentação** — `PRD.md`, `DATABASE-SCHEMA.md`, `TASKS.md` e `PROGRESS.md`.

### Validação

| Verificação | Resultado |
| --- | --- |
| PHPUnit completo com PHP 8.4.15 | 253 testes, 2.300 asserções, zero falhas |
| Casos novos da Fase 10B | 8 testes, 126 asserções. Cobrem falha parcial, unicidade de escopo, bloqueio concorrente, oficiais, histórico e complementares |
| Regressões específicas das Fases 9 e 10A | 31 testes, 243 asserções |
| Pint em modo de verificação, sintaxe PHP e rotas | Aprovados |
| Composer validate e audit | Aprovados, sem avisos de vulnerabilidade |
| Build do Vite e `git diff --check` | Aprovados |
| Chrome em desktop e celular | Escopos, envio completo, média oficial e detalhes históricos exercitados com respostas HTTP simuladas. Sem erros de console ou rolagem horizontal no fluxo verificado |
| MySQL 8.4.7 | Migration aplicada em `avaliasaude_test`. Tabelas verificadas sem registros residuais, com a linha técnica de configuração presente |

A configuração institucional precisa ser cadastrada e ativada pela administração antes da abertura do primeiro ciclo. Se o ambiente de destino tiver um ciclo legado aberto, ele precisa ser encerrado antes de ativar os modelos da Fase 10B. A implantação não foi executada.

## Continuidade e consolidação das Fases 9 e 10A (concluída em 02/12/2026)

### Diagnóstico e correção da Gestão de Usuários

- **Causa raiz da falha em produção após `v1.2.0`:** o `deploy.sh` atualizou o código para `v1.2.0` e emitiu o aviso de migrations pendentes sem executá-las automaticamente (`2026_12_02_145833_create_coordinator_department_table` e `2026_12_02_151719_add_institutional_questionnaires`). Sem a tabela `coordinator_department` no banco de produção, `GET /users` (`UserController@index`) falhava com HTTP 500 (`SQLSTATE[42S02]: Table 'coordinator_department' doesn't exist`), exibindo no frontend a mensagem padronizada `"Não foi possível concluir a operação. Tente novamente."`.
- **Aprimoramentos na listagem e na interface (`UserController`, `panel-users.js`, `panel/users.blade.php`):**
  - Seleção enxuta de colunas em `UserController@index` (omitindo `password` e `remember_token` da consulta SQL) e carregamento antecipado (`with()`) sem N+1 (máximo de 4 queries por página, independentemente do número de setores vinculados).
  - Ordenação determinística de `coordinator_departments` no payload JSON: setor principal primeiro, seguido pelos demais setores em ordem alfabética, preservando `department_id` e `department` para perfis legados e não coordenadores.
  - Exibição de **todos os setores vinculados** diretamente na coluna `Setores` da tabela de usuários (com selo `Principal` quando há mais de um vínculo e indicação `(indisponível)` para setores inativos ou arquivados), preservando a grade responsiva mobile de duas colunas.
  - Filtragem por qualquer setor vinculado (`where('department_id', ...)` + `orWhereHas('coordinatorDepartments', ...)`), sem `JOIN` na consulta base e sem duplicar usuários na contagem ou na paginação.

### Conclusão da revisão da Fase 9 (Histórico oficial, modal em fila e sincronização)

- **GitHub Releases como fonte oficial única:** removidas as rotas e permissões de cadastro/edição manual de versões (`/manage/releases*`, `SystemReleaseRequest` e métodos `create`/`update`/`publish` em `SystemReleasePolicy`). Na landing pública, o selo de versão aponta diretamente para as GitHub Releases, sem controle individual de leitura.
- **Migration incremental `2026_12_02_153859_add_source_notes_to_system_releases_table.php`:** amplia `title` para `TEXT` e adiciona `source_notes` (`LONGTEXT` opcional) para armazenar as notas originais completas do GitHub sem truncamento.
- **Sincronização idempotente e segura (`ReleaseSyncService`, `SyncRelease`, `ReleaseNotesFormatter`):**
  - Suporta sincronização de catálogo paginado (`php artisan releases:sync`), catálogo limitado à tag implantada (`php artisan releases:sync --up-to=vX.Y.Z`) ou tag individual (`php artisan releases:sync vX.Y.Z`).
  - Compara o conteúdo lógico da coluna JSON `changes` antes de salvar para evitar regravações falsas causadas pela reordenação de chaves JSON no MySQL, mantendo `changed = 0` em execuções repetidas e preservando `user_release_reads`.
  - Suporta a categoria `Alterações relevantes` (`relevant`) para breaking changes.
- **Histórico de versões e modal em fila (`panel/versions.blade.php`, `ReleaseNoticeComposer`, `release-notice.js`):**
  - Nova view dedicada para o módulo **Versões**, listando versões publicadas com status individual `Lida` / `Não lida`, modal de detalhes com itens categorizados, notas originais expansíveis e link para a release no GitHub.
  - O modal automático exibe apenas para contas ativas e aprovadas (`hasApprovedAccess()`), sempre da versão não lida mais antiga para a mais recente (`POST /releases/{release}/mark-read?next=1`), com proteção CSRF obrigatória.
- **Ordem segura no `deploy.sh`:** quando há migrations pendentes, o deploy adia `releases:sync` com aviso explícito e o modo `CONFIRM_DB_BACKUP=YES ./deploy.sh --migrate` executa automaticamente `releases:sync --up-to=<tag>` após concluir `artisan migrate --force`.

### Validação

- PHPUnit completo em `avaliasaude_test` (PHP 8.4.15, `DatabaseTransactions`, sem `migrate:fresh` ou `db:wipe`), Pint, sintaxe PHP (`php -l`), sintaxe Bash (`bash -n deploy.sh`), `composer validate --strict`, `composer audit`, `npm run build`, verificação de rotas e `git diff --check` aprovados.
- Pendência operacional externa: realizar backup na VPS e executar `CONFIRM_DB_BACKUP=YES ./deploy.sh --migrate` para aplicar as migrations pendentes em produção.

## Correção da migration `2026_12_02_151719_add_institutional_questionnaires` para MySQL 8.4 `ONLY_FULL_GROUP_BY` (02/12/2026)

### Causa e estado de produção

- Na primeira execução de `CONFIRM_DB_BACKUP=YES ./deploy.sh --migrate` na VPS Hostinger:
  - `2026_12_02_145833_create_coordinator_department_table` foi aplicada com sucesso (destravando a tabela `coordinator_department` da Fase 10A).
  - `2026_12_02_151719_add_institutional_questionnaires` falhou na primeira instrução de `up()` com `SQLSTATE[42000]: 1055 Expression #1 of SELECT list is not in GROUP BY clause and contains nonaggregated column 'avaliasaude.evaluation_templates.id'`.
- **Causa exata:** `DB::table('evaluation_templates')->where('is_active', true)->whereNull('deleted_at')->groupBy('job_title_id', 'department_id')->havingRaw('COUNT(*) > 1')->exists()` sem `selectRaw('1')` gera `SELECT EXISTS(SELECT * FROM evaluation_templates ... GROUP BY job_title_id, department_id HAVING COUNT(*) > 1)`, inválido sob `ONLY_FULL_GROUP_BY` no MySQL 8.4. Como a exceção ocorreu na linha 18, **antes** de qualquer chamada `Schema::table` ou `Schema::create`, nenhuma operação DDL parcial dessa migration foi executada em produção.

### Correção e segurança de reexecução

- **Consulta SQL corrigida (`assertNoActiveScopeDuplicates`):** adicionada projeção explícita `->selectRaw('1')`, gerando `SELECT EXISTS(SELECT 1 FROM evaluation_templates WHERE is_active = 1 AND deleted_at IS NULL GROUP BY job_title_id, department_id HAVING COUNT(*) > 1) AS exists`, totalmente compatível com `ONLY_FULL_GROUP_BY` sem alterar `sql_mode`.
- **Idempotência de DDL:** `2026_12_02_151719_add_institutional_questionnaires.php` e `2026_12_02_153859_add_source_notes_to_system_releases_table.php` passaram a verificar colunas, nulabilidade, índices únicos, tabelas, chaves estrangeiras e linha técnica (`insertOrIgnore(['id' => 1])`) antes de cada alteração, permitindo reexecução segura mesmo em cenários com alterações parciais legítimas, sem remover estruturas ou dados.
- **Testes adicionados em `InstitutionalQuestionnaireTest`:** execução direta e repetida de `$migration->up()` sob `ONLY_FULL_GROUP_BY` com questionários ativos nos 4 escopos (geral, setor, cargo e setor+cargo) mais inativos e excluídos logicamente; detecção de duplicidade ativa para cada um dos 4 escopos; e prioridade da combinação exata setor+cargo sobre complementares individuais.
