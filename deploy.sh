#!/usr/bin/env bash
# =============================================================================
# deploy.sh — atualização segura do AvaliaSaúde em VPS Linux (CloudPanel)
#
# Uso:
#   ./deploy.sh --help
#   ./deploy.sh --check
#   ./deploy.sh
#   CONFIRM_DB_BACKUP=YES ./deploy.sh --migrate
#
# O script:
#   - recusa execução como root;
#   - trabalha no diretório em que ele próprio está, não no diretório atual;
#   - atualiza o código apenas com fast-forward;
#   - sincroniza as novidades da tag exata implantada;
#   - preserva .env, storage, uploads e arquivos persistentes;
#   - nunca executa migrate:fresh, db:wipe, DROP, TRUNCATE, composer update,
#     npm update, git reset --hard, git clean, chmod 777 ou sudo.
#
# Variáveis de ambiente aceitas:
#   PHP_BIN=php8.4                 Binário do PHP 8.4 usado pela aplicação
#   COMPOSER_BIN=composer          Binário do Composer 2
#   NODE_BIN=node                  Binário do Node.js
#   NPM_BIN=npm                    Binário do npm
#   DEPLOY_BRANCH=main             Branch de produção
#   GIT_REMOTE=origin              Remote de produção
#   CONFIRM_DB_BACKUP=YES          Confirmação obrigatória para --migrate
#   MIGRATION_DB_USERNAME=...      Usuário separado apenas para migrations
#   MIGRATION_DB_PASSWORD=...      Senha do usuário de migrations (defina no
#                                  ambiente, sem deixá-la no histórico do shell)
#
# Nenhuma credencial é exibida ou gravada pelo script.
# =============================================================================

set -Eeuo pipefail

SCRIPT_NAME="${0##*/}"
SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" >/dev/null 2>&1 && pwd -P)"
readonly SCRIPT_NAME SCRIPT_DIR
cd "$SCRIPT_DIR"

DEPLOY_BRANCH="${DEPLOY_BRANCH:-main}"
GIT_REMOTE="${GIT_REMOTE:-origin}"
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"
NODE_BIN="${NODE_BIN:-node}"
NPM_BIN="${NPM_BIN:-npm}"

MODE="deploy"
MAINTENANCE_ACTIVE=0
CONFIG_CACHE_CLEARED=0
DB_OVERRIDE_ACTIVE=0
CHECK_FAILURES=0

info() { printf '[deploy] %s\n' "$*"; }
ok() { printf '[  ok  ] %s\n' "$*"; }
warn() { printf '[aviso] %s\n' "$*" >&2; }
fail() {
    printf '[erro ] %s\n' "$*" >&2
    exit 1
}

usage() {
    cat <<'EOF'
Uso: ./deploy.sh [opção]

Opções:
  --help, -h   Exibe esta ajuda e encerra.
  --check      Verifica ambiente, dependências, .env, Git, permissões e
               configurações de produção. Não atualiza código, não executa
               migrations e não altera o banco.
  --migrate    Executa "php artisan migrate --force" e sincroniza o histórico
               de versões até a tag implantada. Exige CONFIRM_DB_BACKUP=YES e
               um backup válido já realizado.
  (sem opção)  Atualiza a aplicação com segurança:
               fetch + fast-forward, modo de manutenção, composer install
               --no-dev, check-platform-reqs, npm ci, npm run build,
               storage:link quando necessário, caches de produção,
               sincronização das novidades da tag implantada e saída do
               modo de manutenção.

Exemplos:
  ./deploy.sh --check
  ./deploy.sh
  CONFIRM_DB_BACKUP=YES ./deploy.sh --migrate

Variáveis de ambiente:
  PHP_BIN=php8.4
  COMPOSER_BIN=composer
  NODE_BIN=node
  NPM_BIN=npm
  DEPLOY_BRANCH=main
  GIT_REMOTE=origin

Usuário de migração separado (opcional):
  export MIGRATION_DB_USERNAME=usuario_migracao
  read -rsp "Senha do usuário de migração: " MIGRATION_DB_PASSWORD
  export MIGRATION_DB_PASSWORD
  CONFIRM_DB_BACKUP=YES ./deploy.sh --migrate
  unset MIGRATION_DB_PASSWORD

Segurança:
  - Nunca execute como root; use o usuário do site no CloudPanel.
  - O script nunca altera o .env nem gera nova APP_KEY.
  - O script nunca executa comandos destrutivos de banco.
  - Em caso de falha, o modo de manutenção é desativado pelo trap.
EOF
}

cleanup() {
    local exit_code=$?
    set +e

    if [ "$MAINTENANCE_ACTIVE" -eq 1 ]; then
        printf '[deploy] Falha detectada. Saindo do modo de manutenção...\n' >&2
        if "$PHP_BIN" artisan up >/dev/null 2>&1; then
            printf '[  ok  ] Aplicação fora do modo de manutenção.\n' >&2
        else
            printf '[erro ] Não foi possível executar artisan up. Verifique storage/framework/down e storage/logs/laravel.log.\n' >&2
        fi
    fi

    if [ "$DB_OVERRIDE_ACTIVE" -eq 1 ]; then
        unset DB_USERNAME DB_PASSWORD
        DB_OVERRIDE_ACTIVE=0
    fi

    if [ "$CONFIG_CACHE_CLEARED" -eq 1 ]; then
        if "$PHP_BIN" artisan config:cache >/dev/null 2>&1; then
            printf '[  ok  ] Cache de configuração reconstruído com o .env.\n' >&2
        else
            printf '[aviso] Não foi possível reconstruir o cache de configuração. Execute "php artisan config:cache" manualmente.\n' >&2
        fi
        CONFIG_CACHE_CLEARED=0
    fi

    exit "$exit_code"
}
trap cleanup EXIT

require_command() {
    local command_name="$1"
    if ! command -v "$command_name" >/dev/null 2>&1; then
        fail "Comando não encontrado: $command_name"
    fi
}

env_value() {
    local key="$1"
    awk -F= -v key="$key" '$1 == key { sub(/^[^=]*=/, ""); print; exit }' .env \
        | sed -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'$//"
}

check_php() {
    require_command "$PHP_BIN"
    if ! "$PHP_BIN" -r 'exit(version_compare(PHP_VERSION, "8.4.0", ">=") && version_compare(PHP_VERSION, "8.5.0", "<") ? 0 : 1);' >/dev/null 2>&1; then
        fail "PHP 8.4.x é obrigatório (o projeto exige ~8.4.0). Ajuste PHP_BIN."
    fi
    local php_version
    php_version="$("$PHP_BIN" -r 'echo PHP_VERSION;')"
    ok "PHP compatível: $php_version"
}

check_composer() {
    require_command "$COMPOSER_BIN"
    local composer_version
    composer_version="$("$COMPOSER_BIN" --version --no-ansi 2>/dev/null | head -n 1)"
    case "$composer_version" in
        *"version 2."*) ;;
        *) fail "Composer 2 é obrigatório. Detectado: ${composer_version:-desconhecido}." ;;
    esac
    ok "Composer disponível: $composer_version"
}

check_node() {
    require_command "$NODE_BIN"
    local node_version
    node_version="$("$NODE_BIN" --version)"
    if ! "$NODE_BIN" -e 'const [major, minor] = process.versions.node.split(".").map(Number); const ok = (major === 20 && minor >= 19) || (major === 22 && minor >= 12) || major > 22; process.exit(ok ? 0 : 1);' >/dev/null 2>&1; then
        fail "Node.js incompatível ($node_version). O Vite 8 exige ^20.19 ou >=22.12."
    fi
    ok "Node.js compatível: $node_version"
}

check_dependencies() {
    require_command git
    check_php
    check_composer
    check_node
    require_command "$NPM_BIN"

    [ -f artisan ] || fail "artisan não encontrado em $SCRIPT_DIR."
    [ -f composer.lock ] || fail "composer.lock não encontrado em $SCRIPT_DIR."
    [ -f package-lock.json ] || fail "package-lock.json não encontrado em $SCRIPT_DIR."
}

check_env_required() {
    [ -f .env ] || fail ".env não encontrado em $SCRIPT_DIR."
    [ -r .env ] || fail ".env sem permissão de leitura."
    [ -n "$(env_value APP_KEY)" ] || fail "APP_KEY ausente ou vazia no .env."
    [ -n "$(env_value DB_HOST)" ] || fail "DB_HOST ausente no .env."
    [ -n "$(env_value DB_PORT)" ] || fail "DB_PORT ausente no .env."
    [ -n "$(env_value DB_DATABASE)" ] || fail "DB_DATABASE ausente no .env."
    [ -n "$(env_value DB_USERNAME)" ] || fail "DB_USERNAME ausente no .env."
    [ -n "$(env_value DB_PASSWORD)" ] || fail "DB_PASSWORD vazia no .env. Use uma senha forte em produção."
}

check_production_settings() {
    [ "$(env_value APP_ENV)" = "production" ] || fail "APP_ENV deve ser 'production' no servidor."
    [ "$(env_value APP_DEBUG)" = "false" ] || fail "APP_DEBUG deve ser 'false' no servidor."
    case "$(env_value APP_URL)" in
        https://*) ;;
        *) fail "APP_URL deve começar com https:// no servidor." ;;
    esac
    [ "$(env_value SESSION_SECURE_COOKIE)" = "true" ] || fail "SESSION_SECURE_COOKIE deve ser 'true' no servidor."
}

check_env_not_tracked() {
    if git ls-files --error-unmatch .env >/dev/null 2>&1; then
        fail ".env está rastreado pelo Git. Remova-o do índice antes de continuar."
    fi
}

check_git_state() {
    git rev-parse --is-inside-work-tree >/dev/null 2>&1 || fail "O diretório não é um repositório Git."
    git remote get-url "$GIT_REMOTE" >/dev/null 2>&1 || fail "Remote '$GIT_REMOTE' não configurado."
    local branch
    branch="$(git symbolic-ref --quiet --short HEAD 2>/dev/null || true)"
    [ "$branch" = "$DEPLOY_BRANCH" ] || fail "Branch atual '${branch:-detached HEAD}'; esperado '$DEPLOY_BRANCH'."
}

check_clean_tree() {
    local changes
    changes="$(git status --porcelain --untracked-files=normal)"
    if [ -n "$changes" ]; then
        printf '%s\n' "$changes" >&2
        fail "Existem alterações locais não commitadas. Faça commit ou stash antes do deploy."
    fi
}

check_remote_access() {
    git ls-remote --exit-code "$GIT_REMOTE" "refs/heads/$DEPLOY_BRANCH" >/dev/null 2>&1 \
        || fail "Não foi possível acessar '$GIT_REMOTE' ou a branch '$DEPLOY_BRANCH' não existe."
}

check_permissions() {
    [ -f public/index.php ] || fail "public/index.php ausente. O Document Root deve apontar para public/."

    local dir
    for dir in storage bootstrap/cache; do
        [ -d "$dir" ] || fail "Diretório ausente: $dir"
        [ -w "$dir" ] || fail "Sem permissão de escrita em $dir (usuário atual: $(id -un))."
    done

    for dir in storage/app storage/framework storage/framework/cache storage/framework/sessions storage/framework/views storage/logs; do
        [ -d "$dir" ] || warn "Diretório ausente: $dir"
    done
}

check_artisan() {
    if ! "$PHP_BIN" artisan --version >/dev/null 2>&1; then
        fail "'artisan' não executa com $PHP_BIN. Rode composer install e confira .env/APP_KEY."
    fi
}

check_database_connection() {
    if "$PHP_BIN" artisan db:show --no-ansi >/dev/null 2>&1; then
        ok "Conexão MySQL verificada com db:show."
    else
        warn "Não foi possível verificar o MySQL com 'artisan db:show'. Confira .env, serviço MySQL e privilégios."
    fi
}

run_check_item() {
    local label="$1"
    shift
    local output
    if output="$("$@" 2>&1)"; then
        ok "$label"
    else
        CHECK_FAILURES=$((CHECK_FAILURES + 1))
        printf '[erro ] %s\n' "$label" >&2
        if [ -n "$output" ]; then
            printf '%s\n' "$output" | sed 's/^/        /' >&2
        fi
    fi
}

run_check() {
    info "Verificando o ambiente em $SCRIPT_DIR"
    CHECK_FAILURES=0

    run_check_item "Dependências e versões (PHP, Composer, Node.js, npm)" check_dependencies
    run_check_item ".env e credenciais obrigatórias" check_env_required
    run_check_item "Configurações de produção (APP_ENV, APP_DEBUG, HTTPS, cookie seguro)" check_production_settings
    run_check_item ".env fora do controle de versão" check_env_not_tracked
    run_check_item "Repositório Git, branch e remote" check_git_state
    run_check_item "Árvore de trabalho limpa" check_clean_tree
    run_check_item "Acesso ao remote de produção" check_remote_access
    run_check_item "Permissões de storage e bootstrap/cache" check_permissions
    run_check_item "Execução do artisan" check_artisan

    if [ "$CHECK_FAILURES" -eq 0 ]; then
        check_database_connection
        ok "Verificação concluída sem erros. Nenhum código foi atualizado e nenhuma migration foi executada."
        return 0
    fi

    fail "$CHECK_FAILURES verificação(ões) falharam. Corrija os itens acima antes do deploy."
}

enable_maintenance() {
    info "Ativando modo de manutenção..."
    "$PHP_BIN" artisan down --retry=60 --no-interaction >/dev/null
    MAINTENANCE_ACTIVE=1
}

disable_maintenance() {
    info "Desativando modo de manutenção..."
    "$PHP_BIN" artisan up >/dev/null
    MAINTENANCE_ACTIVE=0
}

ensure_storage_link() {
    if [ -L public/storage ]; then
        ok "Link simbólico public/storage já existe."
    elif [ -e public/storage ]; then
        warn "public/storage existe e não é link simbólico. Nenhuma alteração foi feita."
    else
        "$PHP_BIN" artisan storage:link
    fi
}

has_pending_migrations() {
    "$PHP_BIN" artisan migrate:status --no-ansi 2>/dev/null | grep -q 'Pending'
}

warn_pending_migrations() {
    if has_pending_migrations; then
        warn "Há migrations pendentes. Faça backup do banco e execute: CONFIRM_DB_BACKUP=YES ./deploy.sh --migrate"
    fi
}

sync_deployed_release() {
    local tag
    if ! tag="$(git describe --tags --abbrev=0 --match 'v[0-9]*' HEAD 2>/dev/null)"; then
        warn "Nenhuma tag SemVer alcançável encontrada para o HEAD atual. As versões não foram sincronizadas."
        return 0
    fi

    if has_pending_migrations; then
        warn "Sincronização de versões ($tag) adiada até a aplicação das migrations pendentes (--migrate)."
        return 0
    fi

    info "Sincronizando o histórico de versões publicadas no GitHub até $tag..."
    if "$PHP_BIN" artisan releases:sync --up-to="$tag" --no-interaction; then
        ok "Histórico de versões e novidades sincronizados até $tag."
    else
        warn "Não foi possível sincronizar as versões até $tag. O histórico existente será mantido e o sistema continuará disponível."
        warn "Repita manualmente com: $PHP_BIN artisan releases:sync --up-to=$tag --no-interaction"
    fi
}

run_deploy() {
    info "Diretório da aplicação: $SCRIPT_DIR"

    check_dependencies
    check_env_required
    check_production_settings
    check_env_not_tracked
    check_git_state
    check_clean_tree
    check_permissions
    check_artisan

    local previous_commit previous_subject
    previous_commit="$(git rev-parse --short HEAD)"
    previous_subject="$(git log -1 --pretty=%s)"

    info "Buscando atualizações e tags em $GIT_REMOTE/$DEPLOY_BRANCH..."
    git fetch --tags "$GIT_REMOTE"

    local remote_ref="$GIT_REMOTE/$DEPLOY_BRANCH"
    git rev-parse --verify "$remote_ref" >/dev/null 2>&1 || fail "Referência remota '$remote_ref' não encontrada."

    if ! git merge-base --is-ancestor HEAD "$remote_ref"; then
        fail "A branch local divergiu de '$remote_ref'. Resolva manualmente; o script não faz merge nem rebase."
    fi

    if [ "$(git rev-parse HEAD)" = "$(git rev-parse "$remote_ref")" ]; then
        info "Nenhum commit novo. Dependências e caches serão reconstruídos mesmo assim."
    else
        info "Atualizando com fast-forward..."
        git pull --ff-only "$GIT_REMOTE" "$DEPLOY_BRANCH"
    fi

    enable_maintenance

    info "Instalando dependências PHP sem dependências de desenvolvimento..."
    "$COMPOSER_BIN" install --no-dev --no-interaction --prefer-dist --optimize-autoloader

    info "Verificando requisitos de plataforma do Composer..."
    "$COMPOSER_BIN" check-platform-reqs --no-dev --no-interaction

    info "Instalando dependências Node.js a partir do package-lock.json..."
    "$NPM_BIN" ci

    info "Gerando assets de produção com Vite..."
    "$NPM_BIN" run build
    rm -f -- public/hot

    ensure_storage_link

    info "Limpando caches antigos..."
    "$PHP_BIN" artisan optimize:clear

    info "Reconstruindo caches de produção..."
    "$PHP_BIN" artisan optimize

    sync_deployed_release

    disable_maintenance

    local new_commit new_subject
    new_commit="$(git rev-parse --short HEAD)"
    new_subject="$(git log -1 --pretty=%s)"

    ok "Atualização concluída."
    info "Commit anterior: $previous_commit — $previous_subject"
    info "Commit atual:    $new_commit — $new_subject"

    warn_pending_migrations
}

run_migrations() {
    if [ "${CONFIRM_DB_BACKUP:-}" != "YES" ]; then
        cat >&2 <<'EOF'
[erro ] Migrations exigem confirmação explícita de backup.

Antes de continuar:
  1. Faça um backup válido do banco MySQL.
  2. Verifique o arquivo (tamanho, gzip -t e sha256sum).
  3. Guarde o backup fora do diretório público.

Depois execute:
  CONFIRM_DB_BACKUP=YES ./deploy.sh --migrate

Este comando executa somente: php artisan migrate --force
Nenhum seeder, migrate:fresh, db:wipe, DROP ou TRUNCATE é executado.
EOF
        exit 2
    fi

    check_php
    check_env_required
    check_production_settings
    check_env_not_tracked
    check_artisan

    if [ -n "${MIGRATION_DB_USERNAME:-}" ]; then
        if [ -z "${MIGRATION_DB_PASSWORD:-}" ]; then
            fail "MIGRATION_DB_USERNAME foi definido, mas MIGRATION_DB_PASSWORD está vazio."
        fi

        info "Usando usuário de migração separado. As credenciais não serão exibidas."
        "$PHP_BIN" artisan config:clear >/dev/null
        CONFIG_CACHE_CLEARED=1
        export DB_USERNAME="$MIGRATION_DB_USERNAME"
        export DB_PASSWORD="$MIGRATION_DB_PASSWORD"
        DB_OVERRIDE_ACTIVE=1
    fi

    info "Executando migrations pendentes..."
    "$PHP_BIN" artisan migrate --force --no-interaction

    if [ "$DB_OVERRIDE_ACTIVE" -eq 1 ]; then
        unset DB_USERNAME DB_PASSWORD
        DB_OVERRIDE_ACTIVE=0
    fi

    if [ "$CONFIG_CACHE_CLEARED" -eq 1 ]; then
        info "Reconstruindo cache de configuração com as credenciais do .env..."
        "$PHP_BIN" artisan config:cache >/dev/null
        CONFIG_CACHE_CLEARED=0
    fi

    ok "Migrations concluídas."
    sync_deployed_release
}

if [ "$#" -gt 1 ]; then
    fail "Use apenas uma opção. Consulte --help."
fi

case "${1:-}" in
    -h|--help)
        usage
        exit 0
        ;;
    --check)
        MODE="check"
        ;;
    --migrate)
        MODE="migrate"
        ;;
    '')
        MODE="deploy"
        ;;
    *)
        fail "Opção desconhecida: ${1}. Consulte --help."
        ;;
esac

if [ "$(id -u)" -eq 0 ]; then
    fail "Não execute este script como root. Use o usuário do site do CloudPanel."
fi

case "$MODE" in
    check)
        run_check
        ;;
    migrate)
        run_migrations
        ;;
    deploy)
        run_deploy
        ;;
    *)
        fail "Modo inválido: $MODE"
        ;;
esac
