# AvaliaSaúde

Sistema de Avaliação de Desempenho da Secretaria Municipal de Saúde. O projeto usa Laravel, Blade, Tailwind CSS, Alpine.js, Vite e MySQL, com autenticação nativa e foco em uso mobile-first.

- **Repositório:** https://github.com/rayhenrique/avaliasaude
- **Releases:** https://github.com/rayhenrique/avaliasaude/releases
- **Implantação:** [deploy.md](deploy.md) — instalação e atualização em VPS Hostinger com CloudPanel.

## Stack

- PHP 8.4.x
- Laravel 13.x
- MySQL 8.4.x (InnoDB)
- Blade + Tailwind CSS 4 + Alpine.js 3 + Vite 8
- GSAP 3 (animações da landing page)
- PHPUnit 12

## Requisitos

- PHP 8.4 com as extensões exigidas pelo Laravel (`pdo_mysql`, `mbstring`, `openssl`, `xml`, `ctype`, `json`, `fileinfo`, `tokenizer`, entre outras).
- Composer 2.
- Node.js 22.12+ (ou 20.19+) e npm.
- MySQL 8.4 em execução.

A lista exata de extensões pode ser conferida com `composer check-platform-reqs`.

## Instalação local

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
npm ci
npm run build
```

Configure a conexão MySQL no `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=avaliasaude
DB_USERNAME=root
DB_PASSWORD=
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_0900_ai_ci
```

`root` sem senha é **exceção exclusiva do ambiente local** (MySQL do WAMP em `127.0.0.1:3306`). Em produção/homologação use usuário dedicado, senha forte e privilégios restritos ao schema da aplicação.

Os bancos `avaliasaude` (desenvolvimento) e `avaliasaude_test` (testes) devem existir antes das migrations, ambos com `utf8mb4` / `utf8mb4_0900_ai_ci`.

Aplique as migrations no banco local:

```powershell
php artisan migrate
```

Não use seeders para popular o banco de desenvolvimento. Setores, cargos e funcionários são cadastrados manualmente pelo sistema.

## Desenvolvimento

```powershell
php artisan serve
npm run dev
```

Acesse `http://localhost:8000`.

## Criação do primeiro Superadmin

Com o banco da instalação configurado e as migrations aplicadas, abra um terminal interativo na raiz do projeto e execute:

```powershell
& 'C:\wamp64\bin\php\php8.4.15\php.exe' artisan app:bootstrap-superadmin
```

Informe o nome completo e o e-mail. Digite e confirme uma senha de pelo menos 12 caracteres nos prompts ocultos. O comando recusa a execução se já houver um Superadmin. Depois da criação, entre em `/login` com as credenciais escolhidas.

## Testes

```powershell
php artisan test
```

A suíte usa o banco MySQL exclusivo `avaliasaude_test` (credenciais em `.env.testing`, criado a partir de `.env.testing.example` com `php artisan key:generate --env=testing`). O `phpunit.xml` força ambiente, driver, host, porta e schema; `tests/bootstrap.php` e `Tests\TestCase` bloqueiam a execução contra `avaliasaude`, bancos externos, produção, `DB_URL` ou configuração em cache.

## Implantação

O guia completo está em [deploy.md](deploy.md). Ele cobre CloudPanel, PHP 8.4, MySQL, SSL, primeira instalação, atualizações, backup, rollback e solução de problemas.

O script de atualização da VPS é o [deploy.sh](deploy.sh):

```bash
./deploy.sh --check
./deploy.sh
CONFIRM_DB_BACKUP=YES ./deploy.sh --migrate
```

A publicação no servidor está ativa em `https://avaliasaude.kltecnologia.com`. Atualizações de código e banco são sempre executadas manualmente na VPS conforme [deploy.md](deploy.md).

## Versionamento

As versões são calculadas automaticamente pelo `semantic-release` a partir das mensagens de commit na branch `main`. O workflow `.github/workflows/release.yml` valida os commits com `commitlint`, cria a tag `vX.Y.Z` e publica a GitHub Release com notas em português.

- Breaking change: versão **major**.
- `feat`: versão **minor**.
- `fix`, `docs`, `test`, `chore`, `ci`, `refactor`, `perf`, `build`, `style` e `revert`: versão **patch**.

Exemplos de mensagens:

```text
feat(auth): adiciona recuperação de senha
fix(login): corrige validação
docs(deploy): atualiza manual
chore(deps): atualiza dependências
feat(auth)!: altera contrato de autenticação
```

A versão oficial é a última tag Git; o `package.json` não é atualizado a cada release. Consulte o histórico em [Releases](https://github.com/rayhenrique/avaliasaude/releases) ou o índice em [CHANGELOG.md](CHANGELOG.md).

A publicação de uma release **não** faz deploy na VPS. A atualização continua manual, com `./deploy.sh`, conforme [deploy.md](deploy.md).

Depois da atualização (e após `CONFIRM_DB_BACKUP=YES ./deploy.sh --migrate` quando houver migrations pendentes), o `deploy.sh` identifica a última tag SemVer alcançável pelo `HEAD` implantado e executa `php artisan releases:sync --up-to=<tag>`. O comando sincroniza de forma idempotente o histórico estável do GitHub Releases até a versão implantada, preserva os recibos individuais de leitura em `user_release_reads` e pode ser repetido manualmente se a API do GitHub estiver indisponível.

## Documentação

- `docs/PRD.md` — requisitos de produto.
- `docs/MVP-SCOPE.md` — escopo do MVP.
- `docs/DATABASE-SCHEMA.md` — modelagem de dados.
- `docs/LANDING-PAGE-SPEC.md` — design system e landing page.
- `docs/TASKS.md` — plano de execução.
- `docs/PROGRESS.md` — progresso e validações.
- `AGENTS.md` — convenções de arquitetura e regras para agentes.
