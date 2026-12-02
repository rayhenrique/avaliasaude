# Implantação — AvaliaSaúde na VPS Hostinger com CloudPanel

Este documento descreve como instalar e atualizar o AvaliaSaúde em uma VPS Linux com CloudPanel, usando o domínio `avaliasaude.kltecnologia.com`.

> **Estado deste documento:** preparado e validado localmente. Nenhuma conexão com a VPS, alteração de CloudPanel, emissão de certificado, criação de banco ou execução de migration em servidor foi realizada. A primeira instalação continua pendente e deve ser executada por uma pessoa com acesso ao servidor.

## Visão geral

| Item | Valor de referência |
| --- | --- |
| Repositório público | `https://github.com/rayhenrique/avaliasaude` |
| Branch de produção | `main` |
| Domínio | `avaliasaude.kltecnologia.com` |
| Diretório da aplicação | `/home/<SITE_USER>/htdocs/avaliasaude.kltecnologia.com` |
| Document Root | `/home/<SITE_USER>/htdocs/avaliasaude.kltecnologia.com/public` |
| PHP | 8.4 (PHP-FPM do site) |
| Banco | MySQL 8.4, schema `avaliasaude` |
| Usuário MySQL | `avaliasaude` |
| Host/porta MySQL | `127.0.0.1` / `3306` |

`<SITE_USER>` é o usuário do site no CloudPanel. Ele e o caminho absoluto **devem ser confirmados no servidor** antes de qualquer comando. Nunca execute a instalação ou a atualização como `root`.

O Document Root deve apontar **exclusivamente** para `public/`. A raiz do repositório contém `.env`, `vendor/`, `storage/`, `bootstrap/`, `database/` e configurações que jamais podem ser servidas pela web.

---

## A. Pré-requisitos

### A.1 Sistema e painel

- VPS Linux compatível com a versão instalada do CloudPanel.
- Site criado no CloudPanel para `avaliasaude.kltecnologia.com`.
- Acesso SSH com o usuário do site (não `root`).
- Acesso ao painel do CloudPanel para conferir PHP, Document Root, SSL e logs.

### A.2 PHP 8.4 e extensões

O projeto exige PHP `~8.4.0`. Confirme a versão usada pelo **PHP-FPM do site**, não apenas a versão do PHP de linha de comando:

```bash
command -v php8.4 || true
php -v
ls -1 /usr/bin/php* 2>/dev/null
```

Use sempre o binário que reporta PHP 8.4. Nos exemplos deste documento, ele aparece como `"$PHP_BIN"`. Se necessário:

```bash
PHP_BIN="$(command -v php8.4 || command -v php)"
"$PHP_BIN" -v
```

Extensões exigidas pelo Composer/Laravel neste projeto, conforme `composer check-platform-reqs`:

- `ctype`, `dom`, `fileinfo`, `filter`, `hash`, `iconv`, `json`, `libxml`, `mbstring`, `openssl`, `pcre`, `phar`, `session`, `tokenizer`, `xml`, `xmlwriter`.
- `pdo_mysql` para a conexão com MySQL.

Confira no servidor:

```bash
"$PHP_BIN" -m | grep -Ei 'pdo_mysql|mbstring|openssl|xml|ctype|fileinfo|tokenizer|dom|iconv'
```

A lista definitiva é sempre:

```bash
"$PHP_BIN" "$(command -v composer)" check-platform-reqs --no-dev
```

### A.3 Composer, Git, Node.js e npm

- **Composer 2** instalado e acessível pelo usuário do site.
- **Git** instalado.
- **Node.js** compatível com o Vite 8: `^20.19.0` ou `>=22.12.0`. Recomenda-se Node.js 22 LTS.
- **npm** na mesma instalação do Node.js.

```bash
git --version
composer --version
node --version
npm --version
```

Se `composer` estiver disponível apenas como `composer.phar`, use o PHP 8.4 explicitamente:

```bash
"$PHP_BIN" /caminho/para/composer.phar install --no-dev
```

O CloudPanel não gerencia o Node.js. Instale-o conforme a política do servidor ou gere os assets em um ambiente compatível e envie `public/build` por um canal seguro. O caminho padrão deste projeto é gerar os assets no próprio servidor com `npm ci` e `npm run build`.

### A.4 MySQL

- MySQL 8.4 em execução em `127.0.0.1:3306`.
- Schema `avaliasaude` existente.
- Usuário dedicado `avaliasaude`, com senha forte.
- Cliente `mysql` e `mysqldump` disponíveis no servidor (ou uso do recurso de backup do CloudPanel).

### A.5 HTTPS

- Domínio apontando para a VPS.
- Certificado Let's Encrypt emitido pelo CloudPanel.
- Redirecionamento HTTP → HTTPS habilitado, quando disponível no painel.

### A.6 Acesso SSH

```bash
ssh <SITE_USER>@<HOST_DA_VPS>
whoami
pwd
```

O resultado de `whoami` deve ser o usuário do site, nunca `root`.

### A.7 Convenções

- Todos os comandos são executados na raiz da aplicação, salvo indicação contrária.
- Nunca use `chmod 777`.
- Nunca coloque credenciais em comandos que ficam no histórico do shell. Use o prompt de senha do MySQL ou um arquivo de opções protegido.
- Nunca execute `composer update`, `npm update`, `migrate:fresh` ou `db:wipe` em produção.

---

## B. Configuração no CloudPanel

### B.1 Conferir o domínio e o site

1. Acesse o CloudPanel.
2. Abra o site `avaliasaude.kltecnologia.com`.
3. Confirme que o site está ativo e associado ao domínio correto.
4. Confirme o usuário do site. Esse usuário será usado em todo o processo.

### B.2 Configurar PHP 8.4

1. Na aba do site, localize a configuração de PHP/PHP-FPM.
2. Selecione PHP 8.4.
3. Aplique e reinicie o PHP-FPM do site pelo próprio CloudPanel, se a interface oferecer essa ação.
4. Confirme por SSH que o binário usado nos comandos é 8.4.

Não altere versões globais do servidor sem necessidade. A versão do site é a que importa para o Laravel.

### B.3 Verificar o Document Root

O Document Root deve ser exatamente:

```text
/home/<SITE_USER>/htdocs/avaliasaude.kltecnologia.com/public
```

Confira no CloudPanel e, por SSH:

```bash
cd /home/<SITE_USER>/htdocs/avaliasaude.kltecnologia.com
ls -la
ls -la public
```

Devem existir `artisan`, `composer.json`, `public/index.php` e `public/.htaccess`. Em Nginx (CloudPanel), o `.htaccess` não é usado, mas o `public/index.php` é o ponto de entrada.

Não aponte o domínio para a raiz do repositório. Isso exporia `.env`, `vendor/`, `storage/`, `bootstrap/`, `database/` e arquivos de configuração.

### B.4 Emitir SSL/TLS Let's Encrypt

1. No CloudPanel, abra o site e a seção de SSL/TLS.
2. Emita o certificado Let's Encrypt para `avaliasaude.kltecnologia.com`.
3. Aguarde a conclusão e confirme a validade do certificado.
4. Habilite o redirecionamento HTTP → HTTPS, se disponível.
5. Confirme:

```bash
curl -I https://avaliasaude.kltecnologia.com
curl -I http://avaliasaude.kltecnologia.com
```

O primeiro deve responder com `200`, `302` ou `301`; o segundo deve redirecionar para HTTPS.

### B.5 Acesso por SSH e FTP/SFTP

- Prefira SSH/SFTP com o usuário do site.
- Não habilite login SSH de `root` por senha.
- Não compartilhe chaves privadas nem as armazene no repositório.
- O CloudPanel pode oferecer um gerenciador de arquivos; use-o apenas para conferência, não para editar `.env` em massa.

### B.6 Permissões de `storage` e `bootstrap/cache`

O PHP-FPM do site precisa gravar em `storage/` e `bootstrap/cache/`. Confirme o usuário do PHP-FPM:

```bash
ps aux | grep -i '[p]hp-fpm' | head
```

Ajuste o proprietário para o usuário do site e restrinja o acesso:

```bash
cd /home/<SITE_USER>/htdocs/avaliasaude.kltecnologia.com
chown -R <SITE_USER>:<SITE_USER> storage bootstrap/cache
find storage bootstrap/cache -type d -exec chmod 750 {} \;
find storage bootstrap/cache -type f -exec chmod 640 {} \;
```

Se o PHP-FPM usar um grupo diferente, conceda somente o grupo necessário. **Nunca use `chmod -R 777`.**

Arquivos públicos (`public/`) devem ser legíveis pelo Nginx, que normalmente não roda como o usuário do site. Verifique:

```bash
namei -l public/build/manifest.json
namei -l public/index.php
```

---

## C. Banco MySQL

### C.1 Dados de referência

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=avaliasaude
DB_USERNAME=avaliasaude
DB_PASSWORD=<DEFINIR_NO_SERVIDOR>
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_0900_ai_ci
```

A senha **não** deve ser escrita neste documento, em issues, em commits ou em mensagens. Ela é definida diretamente no `.env` do servidor.

### C.2 Regras obrigatórias

- Não use `root` em produção.
- Use senha forte e exclusiva.
- Não conceda privilégios globais (`*.*`).
- Não crie, altere ou apague o schema `avaliasaude` existente sem autorização.
- As migrations precisam de privilégios DDL adequados no schema.
- Quando viável, separe o usuário de execução do usuário de migração.

### C.3 Verificar os privilégios atuais

```bash
mysql --host=127.0.0.1 --port=3306 --user=avaliasaude -p \
  -e "SHOW GRANTS FOR CURRENT_USER();"
```

O comando pede a senha no prompt. Não use `-p<senha>`.

Privilégios mínimos sugeridos para o usuário de execução da aplicação, somente no schema `avaliasaude`:

- `SELECT`, `INSERT`, `UPDATE`, `DELETE`.

Privilégios necessários para migrations, somente no schema `avaliasaude`:

- `SELECT`, `INSERT`, `UPDATE`, `DELETE`;
- `CREATE`, `ALTER`, `DROP`, `INDEX`, `REFERENCES`;
- `CREATE TEMPORARY TABLES`, se o provedor exigir.

Exemplo de concessão por schema, executado por um administrador do MySQL (não pelo usuário da aplicação). Se o usuário de migração ainda não existir, crie-o primeiro:

```sql
CREATE USER 'avaliasaude_migrator'@'127.0.0.1'
  IDENTIFIED BY '<SENHA_FORTE_E_EXCLUSIVA>';

GRANT SELECT, INSERT, UPDATE, DELETE
  ON avaliasaude.* TO 'avaliasaude'@'127.0.0.1';

GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES
  ON avaliasaude.* TO 'avaliasaude_migrator'@'127.0.0.1';
```

Ajuste o host conforme a conexão real (`127.0.0.1` ou `localhost`). Não use `GRANT ALL ON *.*`.

### C.4 Conferir o estado do banco antes de migrar

```bash
mysql --host=127.0.0.1 --port=3306 --user=avaliasaude -p \
  -e "SHOW TABLES;" avaliasaude
```

- Banco vazio: instalação inicial.
- Banco com tabelas do AvaliaSaúde: confira `migrations` e o estado esperado.
- Banco com tabelas desconhecidas: **pare** e investigue. Não execute migrations.

Confira também o engine padrão:

```bash
mysql --host=127.0.0.1 --port=3306 --user=avaliasaude -p \
  -e "SELECT @@default_storage_engine;"
```

As migrations deste projeto criam as tabelas de domínio com `InnoDB` explícito.

---

## D. Primeira instalação

Execute os passos na ordem. Não pule o backup e não execute como `root`.

### D.1 Acessar por SSH como usuário do site

```bash
ssh <SITE_USER>@<HOST_DA_VPS>
whoami
```

### D.2 Conferir o diretório existente

```bash
cd /home/<SITE_USER>/htdocs
ls -la avaliasaude.kltecnologia.com
```

Se o CloudPanel criou arquivos de exemplo, eles serão preservados no backup do passo seguinte.

### D.3 Fazer backup de qualquer conteúdo preexistente

```bash
mkdir -p /home/<SITE_USER>/backups
cd /home/<SITE_USER>/htdocs
tar -czf /home/<SITE_USER>/backups/pre-install-$(date +%Y%m%d-%H%M%S).tar.gz \
  avaliasaude.kltecnologia.com
```

Se o banco já tiver dados, faça também o backup descrito na seção F antes de qualquer migration.

### D.4 Clonar o repositório público

O repositório é público e não exige token. Preserve o diretório antigo e recrie o caminho esperado pelo CloudPanel:

```bash
cd /home/<SITE_USER>/htdocs
mv avaliasaude.kltecnologia.com \
   avaliasaude.kltecnologia.com.bak-$(date +%Y%m%d-%H%M%S)
git clone https://github.com/rayhenrique/avaliasaude.git \
   avaliasaude.kltecnologia.com
cd avaliasaude.kltecnologia.com
```

Se preferir não mover o diretório, clone em um diretório temporário e copie o conteúdo com `rsync`, preservando o backup. Não apague arquivos do usuário sem backup.

### D.5 Conferir a estrutura

```bash
ls -la
git remote -v
git branch --show-current
test -f artisan && test -f composer.lock && test -f package-lock.json && echo OK
```

A branch deve ser `main` e o remote `origin` deve apontar para `https://github.com/rayhenrique/avaliasaude.git`.

### D.6 Criar o `.env`

```bash
cp .env.example .env
chmod 600 .env
```

Edite com um editor de terminal (`nano .env` ou `vi .env`). Não use ferramentas que enviem o conteúdo para fora do servidor.

### D.7 Configurar o ambiente de produção

Modelo de `.env` de produção:

```dotenv
APP_NAME="AvaliaSaúde"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://avaliasaude.kltecnologia.com
APP_TIMEZONE=America/Maceio

APP_LOCALE=pt_BR
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=pt_BR

APP_MAINTENANCE_DRIVER=file

BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=warning
# LOG_DAILY_DAYS=14

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=avaliasaude
DB_USERNAME=avaliasaude
DB_PASSWORD=<DEFINIR_NO_SERVIDOR>
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_0900_ai_ci

SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
CACHE_STORE=file

MAIL_MAILER=log
MAIL_FROM_ADDRESS="nao-responda@avaliasaude.kltecnologia.com"
MAIL_FROM_NAME="${APP_NAME}"

VITE_APP_NAME="${APP_NAME}"
```

Observações:

- `APP_DEBUG=false` é obrigatório.
- `APP_ENV=production` é obrigatório.
- `SESSION_SECURE_COOKIE=true` exige HTTPS; emita o certificado antes de testar o login.
- `QUEUE_CONNECTION=sync` e `CACHE_STORE=file` refletem a arquitetura atual, sem Redis.
- Não configure SMTP se o sistema não envia e-mail. `MAIL_MAILER=log` evita envio acidental.
- Não altere `APP_KEY` depois da primeira instalação.

### D.8 Configurar a conexão MySQL

Preencha `DB_PASSWORD` com a senha definida no servidor. Confirme host, porta, schema e usuário. Não use `root`.

### D.9 Gerar a APP_KEY somente na primeira instalação

```bash
PHP_BIN="$(command -v php8.4 || command -v php)"
"$PHP_BIN" artisan key:generate --force
```

Confirme que `APP_KEY` foi preenchida, sem exibir o valor:

```bash
grep -q '^APP_KEY=base64:' .env && echo "APP_KEY configurada"
```

Guarde uma cópia segura da chave. **Nunca** execute `key:generate` em atualizações: isso invalida sessões e dados criptografados.

### D.10 Instalar dependências PHP sem desenvolvimento

```bash
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
composer check-platform-reqs --no-dev
```

Se o Composer usar outro PHP, chame o binário 8.4 explicitamente.

### D.11 Instalar dependências Node e gerar assets

```bash
npm ci
npm run build
```

O build cria `public/build/manifest.json` e os assets versionados. Sem esse passo, o Laravel falha com “Unable to locate file in Vite manifest”.

### D.12 Configurar SSL

Conclua a seção B.4 antes de testar login e cookies. Com HTTPS ativo, confirme `APP_URL` e `SESSION_SECURE_COOKIE=true`.

### D.13 Configurar permissões

```bash
chown -R <SITE_USER>:<SITE_USER> storage bootstrap/cache
find storage bootstrap/cache -type d -exec chmod 750 {} \;
find storage bootstrap/cache -type f -exec chmod 640 {} \;
chmod 600 .env
```

Se o PHP-FPM usar um grupo diferente do usuário do site, ajuste o grupo somente para o necessário. Não use `777`.

### D.14 Verificar a conexão com o banco

```bash
"$PHP_BIN" artisan db:show
```

O comando mostra host, porta, schema e usuário, mas não a senha. Se falhar, corrija o `.env` e os privilégios antes de continuar.

### D.15 Fazer backup antes da primeira migration

```bash
mkdir -p /home/<SITE_USER>/backups
mysqldump --host=127.0.0.1 --port=3306 --user=avaliasaude -p \
  --single-transaction --quick --default-character-set=utf8mb4 \
  avaliasaude | gzip > /home/<SITE_USER>/backups/avaliasaude-pre-migrate-$(date +%Y%m%d-%H%M%S).sql.gz

ls -lh /home/<SITE_USER>/backups/
gzip -t /home/<SITE_USER>/backups/avaliasaude-pre-migrate-*.sql.gz
```

O comando pede a senha no prompt. Guarde o arquivo fora de `public/`.

### D.16 Executar as migrations de forma controlada

```bash
"$PHP_BIN" artisan migrate:status
"$PHP_BIN" artisan migrate --force
"$PHP_BIN" artisan migrate:status
```

Regras:

- Não execute seeders.
- Não execute `migrate:fresh`, `db:wipe`, `DROP` ou `TRUNCATE`.
- Não execute migrations sem backup válido.
- Se o banco já tiver tabelas desconhecidas, pare.

### D.17 Otimizar o Laravel

```bash
test -L public/storage || "$PHP_BIN" artisan storage:link
"$PHP_BIN" artisan optimize
```

`storage:link` só é necessário se `public/storage` ainda não existir. O `optimize` gera caches de configuração, rotas, eventos e views.

### D.18 Verificar HTTP/HTTPS

```bash
curl -I https://avaliasaude.kltecnologia.com
curl -I https://avaliasaude.kltecnologia.com/login
curl -fsS https://avaliasaude.kltecnologia.com/up && echo "health OK"
```

Espere `200`/`302` nas páginas e `200` no health check `/up`.

### D.19 Conferir os logs

```bash
tail -n 100 storage/logs/laravel-$(date +%F).log 2>/dev/null || tail -n 100 storage/logs/laravel.log
```

Não copie linhas com dados pessoais para tickets ou chats. Informe apenas o horário e o tipo do erro.

### D.20 Criar o primeiro Superadmin

Depois das migrations, com o banco configurado:

```bash
"$PHP_BIN" artisan app:bootstrap-superadmin
```

O comando é interativo, oculta a senha, exige pelo menos 12 caracteres e recusa a execução se já existir um Superadmin. Não passe senha por argumento.

---

## Versionamento automático

O AvaliaSaúde usa **Semantic Versioning**, **Conventional Commits** e `semantic-release` com GitHub Actions.

### Como funciona

1. Um push para a branch `main` dispara `.github/workflows/release.yml`.
2. O workflow valida as mensagens de todos os commits novos com `commitlint`.
3. Se alguma mensagem for inválida, o workflow falha e **nenhuma versão é criada**.
4. Com as mensagens válidas, o `semantic-release` calcula a próxima versão desde a última tag.
5. O workflow cria a tag `vX.Y.Z` e a GitHub Release com as notas geradas automaticamente.

Regras de versão:

- Mudança incompatível (`!` ou `BREAKING CHANGE:`): **major**.
- `feat`: **minor**.
- `fix`, `docs`, `test`, `chore`, `ci`, `refactor`, `perf`, `build`, `style` e `revert`: **patch**.

Enquanto não existir nenhuma tag, a primeira release é `v1.0.0`.

A versão oficial é a tag Git. O `package.json` e o `package-lock.json` não são atualizados a cada release, e nenhum pacote é publicado no npm.

### Como escrever commits

```text
feat(auth): adiciona recuperação de senha
fix(login): corrige validação
docs(deploy): atualiza manual
refactor(evaluations): reorganiza serviços
test(employees): adiciona testes
chore(deps): atualiza dependências
ci(release): configura versionamento
```

Mudança incompatível:

```text
feat(auth)!: altera contrato de autenticação
```

Nesse caso, inclua também o detalhe no corpo:

```text
BREAKING CHANGE: o login passa a exigir confirmação em duas etapas.
```

O `commitlint` valida o cabeçalho, o corpo e o rodapé. Mantenha cada linha com até 100 caracteres. Commits de merge também são verificados; ao integrar branches, use squash ou rebase para preservar mensagens convencionais.

### Como consultar as versões

Pelo GitHub:

- Releases: https://github.com/rayhenrique/avaliasaude/releases
- Tags: https://github.com/rayhenrique/avaliasaude/tags

Pelo terminal, com GitHub CLI autenticado:

```bash
gh release list --limit 10
gh release view <tag>
```

Ou com Git:

```bash
git fetch --tags
git tag --list 'v*' --sort=-v:refname | head -n 5
```

### Como identificar a versão atual

No servidor ou no ambiente local, depois de `git fetch --tags`:

```bash
git describe --tags --abbrev=0
```

A saída é a última tag, por exemplo `v1.2.0`. O commit atual pode estar à frente dessa tag enquanto o workflow ainda não concluiu.

### Como verificar se o GitHub Actions concluiu

No GitHub, abra a aba **Actions** e o workflow **Release**.

Com GitHub CLI:

```bash
gh run list --workflow=release.yml --limit 5
gh run watch <run-id>
```

Só considere a versão publicada quando o run estiver concluído com sucesso e a tag aparecer em **Releases**.

### Como atualizar a VPS após a publicação

O versionamento **não** faz deploy, não conecta à VPS e não executa migrations. Depois que a release estiver publicada:

```bash
ssh <SITE_USER>@<HOST_DA_VPS>
cd /home/<SITE_USER>/htdocs/avaliasaude.kltecnologia.com
git fetch --tags
git describe --tags --abbrev=0
./deploy.sh --check
./deploy.sh
```

Se a atualização incluir migrations, siga o procedimento da seção E.3, com backup e `CONFIRM_DB_BACKUP=YES`.

### Sincronização das novidades após o deploy

A publicação de uma GitHub Release **não** disponibiliza novidades no sistema por si só. Os registros em `system_releases` são sincronizados quando a versão é implantada na VPS (sem cadastro manual no painel).

O `deploy.sh` faz isso automaticamente:

1. busca as tags com `git fetch --tags`;
2. atualiza o código com `git pull --ff-only`;
3. identifica a última tag estável alcançável pelo `HEAD` implantado com `git describe --tags --abbrev=0 --match 'v[0-9]*' HEAD`;
4. se houver migrations pendentes, adia a sincronização até a execução de `CONFIRM_DB_BACKUP=YES ./deploy.sh --migrate` (que executa a sincronização automaticamente logo após `artisan migrate --force`);
5. executa `php artisan releases:sync --up-to=<tag> --no-interaction`;
6. mantém o site disponível mesmo se a API do GitHub falhar.

O comando `releases:sync`:

- aceita uma tag exata (`releases:sync v1.2.0`), o catálogo limitado à tag implantada (`releases:sync --up-to=v1.2.0`) ou o catálogo completo (`releases:sync`);
- consulta a API pública `https://api.github.com/repos/rayhenrique/avaliasaude/releases` com paginação e timeout, sem enviar credenciais, token ou PAT;
- rejeita tags inválidas, rascunhos (`draft`), pré-lançamentos (`prerelease`) e datas inválidas;
- grava versão, título completo, resumo amigável, lista categorizada (`Novidades`, `Correções`, `Melhorias`, `Alterações relevantes`), notas originais (`source_notes`), URL da tag e data de publicação;
- é idempotente: atualiza notas oficiais sem duplicar linhas, sem perder os recibos em `user_release_reads` e sem regravar colunas JSON idênticas;
- preserva registros históricos anteriores em transações atômicas.

Para repetir manualmente uma sincronização após o deploy:

```bash
cd /home/<SITE_USER>/htdocs/avaliasaude.kltecnologia.com
git fetch --tags
TAG="$(git describe --tags --abbrev=0 --match 'v[0-9]*' HEAD)"
"$PHP_BIN" artisan releases:sync --up-to="$TAG" --no-interaction
```

Para verificar os registros sincronizados, consulte o módulo **Versões** no painel ou execute:

```sql
SELECT version, title, is_published, published_at
FROM system_releases
ORDER BY published_at, id;
```

Cada usuário recebe cada versão uma única vez. O modal aparece no primeiro acesso autenticado após a atualização, inclusive para quem já tinha sessão aberta, e registra a leitura em `user_release_reads` somente ao clicar em **Entendi**. Fechar o modal sem confirmar mantém a versão pendente. Quando há várias versões não lidas, a mais antiga é apresentada primeiro, uma por vez. A landing page e a tela de login não recebem o controle individual de leitura.

O sistema não consulta o GitHub em cada login ou carregamento de página. A sincronização ocorre somente no deploy ou quando o comando é executado manualmente.

## E. Atualizações futuras

### E.1 No ambiente local

```powershell
C:\wamp64\bin\php\php8.4.15\php.exe artisan test --no-ansi
npm run build
git status
git add <arquivos>
git commit -m "tipo(escopo): descrição"
git push origin main
```

Use uma mensagem convencional válida. Após o push, acompanhe o workflow **Release** e confirme a tag e a GitHub Release antes de atualizar a VPS.

Não envie `.env`, dumps, logs ou credenciais. Confira `git status` antes do commit.

### E.2 Na VPS

Execute somente depois que o workflow **Release** tiver concluído com sucesso e a tag estiver publicada.

```bash
ssh <SITE_USER>@<HOST_DA_VPS>
cd /home/<SITE_USER>/htdocs/avaliasaude.kltecnologia.com
git fetch --tags
git describe --tags --abbrev=0
./deploy.sh --check
./deploy.sh
```

Se o `php` do PATH não for 8.4, informe o binário correto:

```bash
PHP_BIN=/caminho/confirmado/php8.4 ./deploy.sh --check
PHP_BIN=/caminho/confirmado/php8.4 ./deploy.sh
```

O mesmo vale para `COMPOSER_BIN`, `NODE_BIN` e `NPM_BIN`. Se o bit executável for perdido em uma cópia manual, use `chmod u+x deploy.sh` (nunca `777`).

O `deploy.sh`:

- recusa execução como `root`;
- exige branch `main`, remote `origin` e árvore limpa;
- atualiza somente com `git pull --ff-only`;
- entra em manutenção durante a atualização;
- executa `composer install --no-dev`, `composer check-platform-reqs`, `npm ci` e `npm run build`;
- cria `storage:link` apenas se necessário;
- limpa e reconstrói caches de produção;
- sincroniza as novidades da tag exata implantada e continua mesmo se a API do GitHub falhar;
- sai da manutenção mesmo em caso de falha;
- preserva `.env`, `storage`, uploads e arquivos persistentes;
- exibe o commit anterior e o novo.

### E.3 Quando houver migrations

O `deploy.sh` padrão **não** executa migrations. O procedimento é:

1. Revisar as migrations no repositório e entender se são reversíveis.
2. Fazer backup do MySQL (seção F).
3. Verificar o backup (`gzip -t` e `sha256sum`).
4. Confirmar explicitamente que o backup é válido.
5. Executar:

```bash
CONFIRM_DB_BACKUP=YES ./deploy.sh --migrate
```

O script executa `php artisan migrate --force` e, em seguida, sincroniza o histórico de versões até a tag implantada (`releases:sync --up-to=<tag>`). Ele não executa seeders, `migrate:fresh`, `db:wipe`, `DROP` ou `TRUNCATE`.

> **Importante após atualizações com novas tabelas ou colunas (Fases 9 e 10):** enquanto houver migrations pendentes (como `coordinator_department`, `evaluation_questionnaires` ou `source_notes` em `system_releases`), endpoints que dependem da nova estrutura retornarão erro HTTP 500 ("Não foi possível concluir a operação. Tente novamente."). Antes de rodar `--migrate` na transição da Fase 10B, confira se não há questionários ativos com escopo duplicado (`job_title_id` + `department_id`) e encerre eventual ciclo legado aberto.

Se houver um usuário de migração separado, informe a senha sem deixá-la no histórico do shell:

```bash
export MIGRATION_DB_USERNAME=avaliasaude_migrator
read -rsp "Senha do usuário de migração: " MIGRATION_DB_PASSWORD
export MIGRATION_DB_PASSWORD
CONFIRM_DB_BACKUP=YES ./deploy.sh --migrate
unset MIGRATION_DB_PASSWORD
```

O script limpa o cache de configuração para usar o usuário de migração e o reconstrói ao final. As credenciais não são gravadas no script nem exibidas.

### E.4 O que não fazer

- Não execute `composer update` em produção.
- Não execute `npm update` em produção.
- Não rode `git reset --hard`, `git clean` ou `git push --force`.
- Não edite arquivos versionados diretamente no servidor.
- Não gere nova `APP_KEY`.
- Não altere `.env` por scripts automáticos.

---

## F. Backup e rollback

### F.1 Backup do MySQL

```bash
mkdir -p /home/<SITE_USER>/backups
mysqldump --host=127.0.0.1 --port=3306 --user=avaliasaude -p \
  --single-transaction --quick --default-character-set=utf8mb4 \
  avaliasaude | gzip > /home/<SITE_USER>/backups/avaliasaude-$(date +%Y%m%d-%H%M%S).sql.gz
```

Verificação de integridade:

```bash
gzip -t /home/<SITE_USER>/backups/avaliasaude-*.sql.gz
sha256sum /home/<SITE_USER>/backups/avaliasaude-*.sql.gz \
  > /home/<SITE_USER>/backups/avaliasaude-$(date +%Y%m%d-%H%M%S).sha256
ls -lh /home/<SITE_USER>/backups/
```

Guarde cópias fora da VPS. Um backup no mesmo disco não protege contra perda do servidor.

### F.2 Backup dos arquivos

Preserve `.env`, `storage/app` (inclui uploads e arquivos privados) e, opcionalmente, `public/build` (reconstruível):

```bash
cd /home/<SITE_USER>/htdocs/avaliasaude.kltecnologia.com
tar -czf /home/<SITE_USER>/backups/avaliasaude-files-$(date +%Y%m%d-%H%M%S).tar.gz \
  .env storage/app public/build
chmod 600 /home/<SITE_USER>/backups/avaliasaude-files-*.tar.gz
```

O `.env` contém segredos. Mantenha o backup com permissão restrita e fora de `public/`.

### F.3 Restauração do banco

Antes de restaurar, faça um backup do estado atual. Depois:

```bash
cd /home/<SITE_USER>/htdocs/avaliasaude.kltecnologia.com
"$PHP_BIN" artisan down
gunzip -c /home/<SITE_USER>/backups/avaliasaude-AAAAMMDD-HHMMSS.sql.gz \
  | mysql --host=127.0.0.1 --port=3306 --user=avaliasaude -p avaliasaude
"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan optimize
"$PHP_BIN" artisan up
```

A importação sobrescreve os dados atuais. Teste a restauração em um banco separado sempre que possível. Nunca use `migrate:fresh` ou `db:wipe` para “limpar” produção.

### F.4 Recuperar uma versão anterior do código

O `deploy.sh` só avança com fast-forward. Para voltar o código:

```bash
cd /home/<SITE_USER>/htdocs/avaliasaude.kltecnologia.com
"$PHP_BIN" artisan down
git log --oneline -10
git checkout <commit-anterior>
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
npm ci
npm run build
"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan optimize
"$PHP_BIN" artisan up
```

Depois, para retornar à linha principal:

```bash
git checkout main
git pull --ff-only origin main
```

Em `detached HEAD`, o `deploy.sh` recusa a execução por segurança. Use o procedimento manual acima ou crie uma branch de rollback e faça o merge conforme a política da equipe.

### F.5 Cuidados com migrations irreversíveis

- Nem toda migration pode ser desfeita sem perda de dados.
- Não execute `migrate:rollback` automaticamente.
- Se uma migration removeu ou alterou colunas, o rollback pode não restaurar os dados.
- O caminho seguro é restaurar o backup do banco e o commit anterior do código.
- Registre o commit, o horário e o backup usado em cada intervenção.

---

## G. Operação e manutenção

### G.1 Logs do Laravel

Com `LOG_STACK=daily`, os arquivos ficam em `storage/logs/laravel-AAAA-MM-DD.log`. Para acompanhar:

```bash
tail -f storage/logs/laravel-$(date +%F).log
```

Não registre senhas, tokens, CPFs ou dados pessoais em logs. Se precisar relatar um erro, informe apenas o tipo, o horário e a rota.

### G.2 Logs do PHP-FPM e do CloudPanel

- Consulte a aba de logs do site no CloudPanel.
- Os logs do site normalmente ficam em `/home/<SITE_USER>/logs/<domínio>/`. Confirme os nomes exatos no painel ou com:

```bash
ls -la /home/<SITE_USER>/logs/avaliasaude.kltecnologia.com/
```

- Logs do PHP-FPM podem estar no caminho configurado pelo CloudPanel. Não altere a configuração global do PHP-FPM para “resolver” um problema de aplicação.

### G.3 Cache

Após alterar `.env` ou configurações:

```bash
"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan optimize
```

Para diagnóstico, use `"$PHP_BIN" artisan about` e `"$PHP_BIN" artisan config:show app.env`.

### G.4 Permissões

Verifique periodicamente:

```bash
namei -l storage/logs/laravel-$(date +%F).log
namei -l bootstrap/cache
```

O proprietário deve ser o usuário do site. Diretórios `750` e arquivos `640` são suficientes quando o PHP-FPM roda com esse usuário. Nunca use `777`.

### G.5 Cron

O projeto **não possui tarefas agendadas reais**. `routes/console.php` contém apenas o comando de exemplo `inspire`, e não há `Schedule::` na aplicação. Portanto, **não configure cron** para `schedule:run` nesta versão.

Se uma tarefa agendada for adicionada no futuro, configure-a como o usuário do site, por exemplo:

```cron
* * * * * cd /home/<SITE_USER>/htdocs/avaliasaude.kltecnologia.com && /caminho/confirmado/php8.4 artisan schedule:run >> /dev/null 2>&1
```

### G.6 Filas

O projeto usa `QUEUE_CONNECTION=sync` e não possui jobs assíncronos. **Não configure Supervisor nem workers** nesta versão. Se filas forem adotadas no futuro, configure um worker com Supervisor e monitore o consumo.

### G.7 Verificações rotineiras

```bash
curl -fsS https://avaliasaude.kltecnologia.com/up
"$PHP_BIN" artisan about
"$PHP_BIN" artisan migrate:status
df -h
```

---

## H. Solução de problemas

| Sintoma | Causas prováveis | O que verificar |
| --- | --- | --- |
| HTTP 500 ou “Não foi possível concluir a operação” após deploy | Migrations pendentes no banco de produção, `.env` inválido, permissões ou dependências | `php artisan migrate:status` (se houver `Pending`, faça backup e execute `CONFIRM_DB_BACKUP=YES ./deploy.sh --migrate`), `storage/logs/laravel-*.log`, `php artisan about` |
| HTTP 403 | Document Root errado, permissões de `public/`, index bloqueado | Document Root no CloudPanel, `namei -l public/index.php`, permissões de `public/` |
| HTTP 404 | Document Root apontando para a raiz do projeto, cache de rotas antigo, regra de Nginx | Document Root deve terminar em `/public`; `php artisan optimize:clear`; logs do Nginx |
| “No application encryption key” | `APP_KEY` vazia | `grep -q '^APP_KEY=base64:' .env`; gere somente na primeira instalação com `key:generate --force` |
| Erro de conexão MySQL | Credenciais, host, porta, schema ou privilégios | `php artisan db:show`, `SHOW GRANTS`, serviço MySQL, `DB_HOST=127.0.0.1` |
| Permissão em `storage` | Proprietário/grupo errado ou modo restritivo | `namei -l storage/logs`, `ps aux \| grep php-fpm`, ajustar proprietário e modo `750/640` |
| Composer incompatível | Composer 1, PHP errado no PATH, extensão ausente | `composer --version`, `composer check-platform-reqs --no-dev`, usar o PHP 8.4 explicitamente |
| PHP-FPM incompatível | Site configurado com PHP diferente de 8.4 | Versão do PHP no CloudPanel, `php -v`, reiniciar o PHP-FPM do site |
| “Unable to locate file in Vite manifest” | `public/build` ausente ou desatualizado | `npm ci && npm run build`, permissões de `public/build`, limpar caches |
| SSL inválido ou misto | Certificado não emitido, DNS errado, `APP_URL` HTTP, cookie inseguro | CloudPanel SSL/TLS, `curl -I`, `APP_URL=https://...`, `SESSION_SECURE_COOKIE=true` |
| Erro de migration | Banco sem privilégio DDL, migration incompatível, banco com estado inesperado | `migrate:status`, backup, revisão da migration; nunca use `migrate:fresh` |
| Login não persiste | Cookie `Secure` sem HTTPS ou domínio de sessão errado | HTTPS ativo, `SESSION_SECURE_COOKIE=true`, `SESSION_DOMAIN=null` |
| Alteração de `.env` não surte efeito | Cache de configuração antigo | `php artisan optimize:clear && php artisan optimize` |

Nunca inclua senhas, chaves, tokens ou dados pessoais ao relatar um problema.

---

## Checklist de segurança em produção

- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false`
- [ ] `APP_KEY` gerada na primeira instalação, persistente e com backup seguro
- [ ] `APP_URL` com `https://`
- [ ] HTTPS válido e redirecionamento HTTP → HTTPS
- [ ] `SESSION_SECURE_COOKIE=true`
- [ ] `SESSION_HTTP_ONLY=true` (padrão)
- [ ] `SESSION_SAME_SITE=lax`
- [ ] Usuário MySQL dedicado, com senha forte e sem privilégios globais
- [ ] `root` não usado pela aplicação
- [ ] Tabelas em InnoDB
- [ ] Document Root apontando para `public/`
- [ ] `.env` fora da raiz pública e com permissão `600`
- [ ] `storage/` e `bootstrap/cache/` com permissões restritas, sem `777`
- [ ] `vendor/`, `storage/`, `bootstrap/`, `database/` inacessíveis pela web
- [ ] Logs sem credenciais e sem dados pessoais
- [ ] Backups do banco e de `.env`/`storage` testados e guardados fora da VPS
- [ ] `deploy.sh --check` executado antes de cada atualização

---

## Resumo dos comandos

```bash
# Primeira instalação (resumo)
ssh <SITE_USER>@<HOST_DA_VPS>
cd /home/<SITE_USER>/htdocs
# backup, clone e cd para a aplicação
cp .env.example .env && chmod 600 .env
# editar .env de produção
php8.4 artisan key:generate --force
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
npm ci && npm run build
php8.4 artisan storage:link
php8.4 artisan db:show
# backup do banco
php8.4 artisan migrate --force
php8.4 artisan optimize
curl -fsS https://avaliasaude.kltecnologia.com/up

# Versão publicada (após o workflow Release)
cd /home/<SITE_USER>/htdocs/avaliasaude.kltecnologia.com
git fetch --tags
git describe --tags --abbrev=0

# Atualização
./deploy.sh --check
./deploy.sh
CONFIRM_DB_BACKUP=YES ./deploy.sh --migrate   # somente quando houver migrations
```

Substitua `php8.4` pelo binário 8.4 confirmado no servidor.
