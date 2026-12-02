# AGENTS.md — AvaliaSaúde

## Visão geral

O **AvaliaSaúde** é o sistema de avaliação de desempenho da Secretaria Municipal de Saúde. O produto substitui formulários dispersos por um fluxo único identificado por CPF, com questionários automáticos por cargo/setor, cálculo de média, classificação por faixa e relatórios gerenciais.

Este repositório contém a aplicação Laravel. As especificações funcionais e de produto ficam em `docs/` e são a fonte de verdade:

- `docs/PRD.md` — requisitos de produto.
- `docs/MVP-SCOPE.md` — limites do MVP.
- `docs/DATABASE-SCHEMA.md` — modelagem de dados.
- `docs/LANDING-PAGE-SPEC.md` — design system e landing page.
- `docs/TASKS.md` — ordem oficial de execução.
- `docs/PROGRESS.md` — registro do que já foi entregue e validado.

## Stack obrigatória

- **PHP 8.4.x** com tipagem estrita (`declare(strict_types=1);` em novas classes PHP).
- **Laravel 13.x**.
- **MySQL 8.4.x**.
- **Blade + Tailwind CSS 4 + Alpine.js 3 + Vite**.
- **PHPUnit 12**.
- Autenticação nativa do Laravel, sem SPA e sem React/Vue.
- Sem Redis, Docker ou serviços externos desnecessários.

No ambiente local deste projeto, o PHP 8.4 fica em:

```text
C:\wamp64\bin\php\php8.4.15\php.exe
```

O `php` padrão do PATH pode apontar para outra versão. Use explicitamente o binário 8.4 ao rodar Artisan, Composer e testes.

## Comandos de validação

```powershell
C:\wamp64\bin\php\php8.4.15\php.exe artisan about --no-ansi
C:\wamp64\bin\php\php8.4.15\php.exe artisan test --no-ansi
npm run build
```

Regras:

- Os testes usam o banco MySQL dedicado `avaliasaude_test` em `127.0.0.1:3306`. `phpunit.xml` força ambiente, driver, host, porta e schema; `tests/bootstrap.php` e `Tests\TestCase` bloqueiam a suíte se ela não estiver apontando para o banco de testes. Nunca aponte os testes para `avaliasaude` ou produção.
- **Conexão local:** `root` sem senha é exceção exclusiva de desenvolvimento local. Em produção/homologação é obrigatório usar usuário dedicado, com senha forte e privilégios restritos ao schema da aplicação. Bancos `avaliasaude` e `avaliasaude_test` são independentes.
- **Arquivos de ambiente:** `.env.example` e `.env.testing.example` são versionáveis; `.env` e `.env.testing` nunca devem ser versionados nem ter o conteúdo exibido.
- Não crie nem altere bancos MySQL fora de migrations autorizadas.
- A tabela `departments` começa vazia. O usuário cadastra todos os setores manualmente, sem inserção automática.
- A tabela `job_titles` começa vazia. A lista oficial dos 18 cargos está pendente. Até o seu recebimento, não haverá seed de cargos.
- Não use seeders para popular o banco de desenvolvimento. Os dados de teste serão criados posteriormente por factories no banco isolado `avaliasaude_test`.
- Antes de encerrar uma fase, `php artisan test` e `npm run build` devem passar.
- Atualize `docs/TASKS.md` somente para itens realmente concluídos e valide o resultado em `docs/PROGRESS.md`.

## Estrutura e arquitetura

- Siga **PSR-12** e as convenções nativas do Laravel (`make:model`, `make:migration`, `make:request`, `make:policy`, `make:controller`).
- **Controllers magros:** lógica de negócio, cálculos, resolução de templates, duplicação e transações ficam em `app/Services/`.
- **Validação obrigatória via `FormRequest`** em rotas de criação/edição.
- **Autorização obrigatória via `Policy`** (`$this->authorize()` ou middleware `can:`). Nunca confie apenas em esconder botões no Blade.
- Use `$fillable` explícito em todos os Models, `casts()` com PHP Backed Enums e carregamento antecipado (`with()`) para evitar N+1.
- Não use queries SQL raw com interpolação. Prefira Eloquent e bindings.
- Views Blade devem reutilizar os tokens do design system definidos em `resources/css/app.css` (fontes, cores institucionais e cores semânticas das faixas de desempenho).
- Alpine.js é o padrão para interações de interface. Não introduza SPA, React, Vue ou outro framework de frontend.

## Design system

- Fonte de títulos: **Plus Jakarta Sans** (600, 700, 800).
- Fonte de corpo/dados: **Inter** (400, 500, 600).
- Fundo: `#F8FAFC`; cards: branco; bordas: `#E2E8F0`.
- Primária: Teal `#0F766E` (hover `#115E59`, suave `#F0FDFA`); acento: `#0284C7`.
- Títulos em `#0F172A`; corpo em `#475569`; metadados em `#64748B`.
- Faixas de desempenho (não alterar):
  - `< 6.00` — crítico: texto `#B91C1C`, fundo `#FEF2F2`, borda `#FECACA`, badge `#DC2626`.
  - `6.00` a `7.99` — atenção: texto `#B45309`, fundo `#FFFBEB`, borda `#FDE68A`, badge `#D97706`.
  - `8.00` a `9.00` — bom: texto `#0369A1`, fundo `#F0F9FF`, borda `#BAE6FD`, badge `#0284C7`.
  - `> 9.00` — destaque: texto `#047857`, fundo `#ECFDF5`, borda `#A7F3D0`, badge `#059669`.
- Notas, CPFs e contadores usam `tabular-nums`.
- Inclua `@fonts` no `<head>` dos layouts para carregar as fontes via Vite.
- Controles interativos devem ter alvo de toque mínimo de 44px (`min-h-[44px]`).
- Cards: `rounded-2xl border border-slate-200 shadow-sm`; botões: `rounded-xl font-semibold`.

## Regras de domínio inegociáveis

1. **CPF:** normalizar para 11 dígitos numéricos antes de validar unicidade e salvar. Validar os dígitos verificadores com `ValidCpf`; rejeitar sequências repetidas como `11111111111`. Exibir com a máscara `000.000.000-00`.
2. **Faixas de classificação (sem lacunas):**
   - `average_score < 6.00` → `critical`.
   - `6.00 <= average_score < 8.00` → `warning`.
   - `8.00 <= average_score <= 9.00` → `good`.
   - `average_score > 9.00` → `highlight`.
3. **Isolamento de coordenador:** um usuário `coordenador` só acessa, cadastra e avalia funcionários do próprio `department_id`, e somente após `approval_status = approved`.
4. **Resolução de questionário:** usar sempre `TemplateResolverService`; tentar `job_title_id + department_id` e, como fallback, `job_title_id + department_id IS NULL`.
5. **Imutabilidade histórica:** ao salvar uma avaliação, gravar `department_id` e `job_title_id` em `evaluations` e `question_text_snapshot` em `evaluation_answers`.
6. **Changelog:** o texto do modal de novidades (`system_releases`) deve ser escrito em linguagem simples, acessível a usuários não técnicos.

## Fluxo de trabalho

- Siga a ordem das fases de `docs/TASKS.md`. Não avance para a fase seguinte sem concluir e validar a atual.
- Marque `[x]` apenas no item efetivamente concluído.
- Registre entregas, validações e pendências em `docs/PROGRESS.md`.
- Preserve os arquivos existentes em `docs/`; edite apenas `TASKS.md` e `PROGRESS.md` quando a tarefa exigir.
- Não faça push remoto, não altere o PATH global e não execute comandos destrutivos sem autorização explícita.

## Versionamento e commits

- Todo commit deve seguir **Conventional Commits**: `tipo(escopo): descrição`.
- Tipos aceitos: `feat`, `fix`, `docs`, `style`, `refactor`, `perf`, `test`, `build`, `ci`, `chore` e `revert`.
- Mudanças incompatíveis usam `!` no cabeçalho e/ou `BREAKING CHANGE:` no corpo.
- O push para `main` dispara `.github/workflows/release.yml`, que valida as mensagens e executa o `semantic-release` para criar a tag `vX.Y.Z` e a GitHub Release.
- A sincronização das novidades (`php artisan releases:sync <tag>`) ocorre no deploy, usando a tag exata do commit implantado. Não consulte a API do GitHub em logins ou carregamentos de página; a leitura do modal é individual em `user_release_reads`.
- Não atualize versões manualmente em `package.json`; a tag Git é a fonte oficial da versão.
- Versionamento e implantação são processos separados: a release não conecta à VPS, não executa migrations e não chama o `deploy.sh`. A VPS continua sendo atualizada manualmente.

## Restrições de ferramentas

- **Laravel Boost** está instalado como dependência de desenvolvimento e configurado via MCP. Não instalar outros MCPs, plugins, skills ou pacotes de UI adicionais sem solicitação explícita.
- Não usar subagentes para executar tarefas deste repositório; o trabalho deve ocorrer na sessão principal.
- Usar apenas os modelos gratuitos definidos em `opencode.jsonc`.
- Não acessar segredos, chaves privadas ou credenciais. `.env` é local e não deve ser versionado; use `.env.example` como referência.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, follow the planned factory scope for the isolated test database.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
