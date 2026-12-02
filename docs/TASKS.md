# TASKS — Plano de Execução Sequencial (Laravel + MySQL)

Marque `[x]` a cada etapa concluída e valide rodando `php artisan test` ao final de cada fase.

## Fase 1: Setup, Envs e Migrations
- [x] Configurar projeto Laravel (PHP 8.2+), conexão MySQL 8.0+ no `.env`, timezone `America/Maceio` e locale `pt_BR`.
- [x] Instalar e configurar Tailwind CSS + Alpine.js via Vite.
- [x] Fase 2B — Criar e validar os Enums PHP em `app/Enums/` com testes unitários: `UserRole`, `ApprovalStatus`, `CycleStatus`, `EvaluationClassification` e `HelpArticleTargetRole`.
- [x] Fase 2C — Criar e validar `create_departments_table`, `create_job_titles_table` e `add_profile_fields_to_users_table` em `avaliasaude_test`.
- [x] Fase 2D — Criar e validar as migrations de `employees`, `evaluation_templates` e `template_questions` em `avaliasaude_test`.
- [x] Fase 2E — Criar e validar as migrations de `evaluation_cycles`, `evaluations` e `evaluation_answers` em `avaliasaude_test`.
- [x] Fase 2F — Criar e validar as migrations de `system_releases`, `user_release_reads` e `help_articles` em `avaliasaude_test`.
- [ ] Receber a lista oficial dos 18 cargos antes de decidir sobre o seed de cargos.
- [ ] Cadastrar a release inicial `v1.0.0` e os artigos iniciais do Manual de Ajuda quando os módulos estiverem disponíveis.

A tabela `departments` começa vazia. Todos os setores serão cadastrados manualmente pelo usuário. A tabela `job_titles` também começa vazia. Os dados de teste serão criados posteriormente por factories no banco isolado `avaliasaude_test`. O banco de desenvolvimento não deve ser populado por seeders.

## Fase 2G — Models, Relacionamentos, Casts, CPF e Factories
- [x] Implementar todos os Eloquent Models com `$fillable`, `casts()` (usando os Enums) e relacionamentos explícitos.
- [x] Criar Rule customizada `app/Rules/ValidCpf.php` (validação dos dígitos verificadores do CPF + rejeição de sequências repetidas como `11111111111`).
- [x] Criar mutator em `Employee` para normalizar CPF (salvar somente 11 dígitos) e accessor `formatted_cpf` (`000.000.000-00`).
- [x] Criar ou adaptar Factories para `Department`, `JobTitle`, `User`, `Employee`, `EvaluationTemplate`, `TemplateQuestion`, `EvaluationCycle`, `Evaluation`, `SystemRelease` e `HelpArticle`.

## Fase 3: Autenticação, Aprovação de Coordenador, Middlewares e Policies
- [x] Implementar login, logout e autocadastro público exclusivo para `coordenador`, com setor ativo e `approval_status = 'pending'`.
- [x] Proteger o painel com `EnsureUserIsActive` e `EnsureUserIsApproved`, com telas de status para cadastros pendentes ou rejeitados.
- [x] Implementar Policies em `app/Policies/`:
  - `UserApprovalPolicy` (apenas `superadmin` e `rh` aprovam/rejeitam).
  - `DepartmentPolicy` e `JobTitlePolicy`.
  - `EmployeePolicy` (`coordenador` só cria/edita/visualiza funcionários do próprio `department_id`).
  - `EvaluationTemplatePolicy` (`superadmin`, `rh`, `secretario`, `subsecretario`).
  - `EvaluationCyclePolicy` (`superadmin`, `rh`, `secretario`, `subsecretario`).
  - `EvaluationPolicy` (`coordenador` só avalia funcionários ativos do próprio setor em ciclos abertos).
  - `SystemReleasePolicy` (`superadmin`) e `HelpArticlePolicy` (`superadmin`, `rh`).
- [x] Implementar e documentar `app:bootstrap-superadmin` para execução manual em terminal interativo.
- [ ] Definir os perfis que compõem o público `gestao` de artigos da Central de Ajuda. Até essa definição, a leitura é restrita ao Superadmin.

## Fase 4: Form Requests, Services e Controllers
- [x] Criar `app/Services/EvaluationScoringService.php` responsável por:
  - Calcular `average_score` (média simples 0.00 a 10.00).
  - Classificar estritamente: `< 6.00` (`critical`), `6.00..7.99` (`warning`), `8.00..9.00` (`good`), `> 9.00` (`highlight`).
- [x] Criar `app/Services/TemplateResolverService.php` para buscar automaticamente o template ativo de `(job_title_id, department_id)` com fallback para `(job_title_id, null)`.
- [x] Criar `app/Services/EvaluationSubmissionService.php` (usando `DB::transaction`) para gravar `evaluations` + `evaluation_answers` com `question_text_snapshot`.
- [x] Criar `app/Services/TemplateDuplicatorService.php` para clonar questionários e suas perguntas para outro cargo/setor.
- [x] Centralizar a escrita de templates ativos em `TemplateManagementService`, com bloqueio por cargo e validação do par cargo/setor.
- [x] Criar Form Requests para todos os formulários (Funcionários com `ValidCpf`, Templates/Perguntas, Ciclos, Submissão de Avaliação, Releases e Artigos de Ajuda).
- [x] Criar Controllers magros (RESTful / Invokable) para: Dashboard, Aprovações de Coordenadores, Setores, Cargos, Funcionários, Questionários/Perguntas, Ciclos, Avaliações, Relatórios (com exportação CSV), Ajuda/Manual e Novidades de Versão (incluindo endpoint `POST /releases/{release}/mark-read`).

## Fase 5: Landing institucional, interface Blade e modal de versão
- [x] Criar landing pública em `GET /` com navegação, hero, comparação, etapas, simulador de notas, perfis, chamada final e rodapé.
- [x] Criar layout base (`layouts/app.blade.php`) com sidebar por perfil, menu móvel, badge quando houver versão publicada e acesso a Ajuda & Versões.
- [x] Criar View Composer para disponibilizar a versão publicada mais recente e a última release publicada ainda não lida pelo usuário autenticado.
- [x] Construir o modal **Novidades do Sistema** com badges `Novidade`, `Melhoria` e `Correção`. O botão **Entendi** registra leitura com `POST /releases/{release}/mark-read`.
- [x] Adaptar login, cadastro de coordenador e status de aprovação ao design system.
- [x] Construir as telas internas:
  - Dashboard Gerencial com cards de KPI (Crítico Vermelho, Atenção Amarelo, Bom, Destaque) e alertas recentes.
  - Fila de Aprovação de Coordenadores (`superadmin` e `rh`).
  - Gestão de Setores, Cargos e Funcionários (com busca e máscara de CPF via Alpine.js).
  - Construtor de Questionários por Cargo/Setor com lista dinâmica de perguntas e botão "Duplicar Questionário".
  - Gestão de ciclos avaliativos com abertura e encerramento.
  - Tela de Avaliação do Coordenador (lista de funcionários do setor no ciclo + formulário rápido de notas 0 a 10 com prévia da média em tempo real via Alpine.js).
  - Relatórios Gerenciais com filtros, histórico individual por funcionário e botão de impressão/CSV.
  - Central de Ajuda (Manual por categoria/perfil) e Histórico de Versões.

## Fase 6: Auditoria de qualidade, cobertura de testes e validação do MVP
- [x] Teste unitário de `ValidCpf` para CPFs válidos, inválidos e sequências repetidas, concluído na Fase 2G.
- [x] Confirmar os testes existentes de `EvaluationScoringService` nas bordas `5.99`, `6.00`, `7.99`, `8.00`, `9.00` e `9.01`.
- [x] Confirmar os testes existentes de prioridade do questionário específico e fallback para o questionário geral.
- [x] Confirmar os testes existentes de acesso do coordenador pendente, isolamento por setor e impedimento de criar perguntas ou aprovar usuários.
- [x] Confirmar os testes existentes de avaliação única por ciclo e preservação do snapshot após edição da pergunta.
- [x] Confirmar o teste existente do modal que deixa de abrir após o registro de leitura em `user_release_reads`.
- [x] Complementar a cobertura do fluxo desde o cadastro até o histórico, CSRF, escaping, limites de entrada em bytes e prévia de nota.
- [x] Validar a suíte completa, Pint, sintaxe, rotas, Composer e build. Conferir as contagens de `avaliasaude_test` antes e depois.

## Fase 7: GitHub público, documentação e script de implantação
- [x] Criar o repositório público `rayhenrique/avaliasaude` e configurar o remote `origin`.
- [x] Auditar segredos, arquivos privados e `.gitignore` antes de publicar.
- [x] Criar `deploy.md` com pré-requisitos, CloudPanel, MySQL, primeira instalação, atualizações, backup, rollback, operação e solução de problemas.
- [x] Criar `deploy.sh` com `--help`, `--check`, execução padrão e `--migrate` protegido por confirmação de backup.
- [x] Validar a sintaxe do `deploy.sh` com `bash -n`.
- [x] Publicar o commit inicial na branch `main` do GitHub.
- [ ] Executar a primeira instalação na VPS Hostinger (pendente; requer acesso ao servidor).
- [ ] Configurar SSL, banco e permissões em produção e validar HTTPS/cookies (pendente).
- [ ] Executar a primeira migration em produção após backup autorizado (pendente).

## Fase 8: Versionamento automático com SemVer, Conventional Commits e GitHub Actions
- [x] Adicionar `semantic-release`, `@commitlint/cli`, `@commitlint/config-conventional` e `conventional-changelog-conventionalcommits` como dependências de desenvolvimento, sem instalação global.
- [x] Configurar `.releaserc.json` com branch `main`, tag `v${version}`, breaking → major, `feat` → minor e demais tipos → patch.
- [x] Configurar `commitlint.config.cjs` com `@commitlint/config-conventional`.
- [x] Criar `.github/workflows/release.yml` com validação de commits, `contents: write`, token automático e controle de concorrência.
- [x] Criar `CHANGELOG.md` como índice para as GitHub Releases, sem `@semantic-release/git` e sem publicar no npm.
- [x] Atualizar `README.md`, `AGENTS.md` e `deploy.md` com o fluxo de versionamento, escrita de commits e atualização da VPS após a release.
- [x] Validar `npm ci`, `npm ls --depth=0`, `npm run build`, mensagens válidas e inválidas no `commitlint`, regras de versão e notas em português.
- [x] Publicar o commit da Fase 8 e confirmar a primeira release automática `v1.0.0`.

### Fase 8 — Gestão administrativa de usuários

- [x] Integrar Usuários ao painel do Superadmin, com listagem, busca, filtros, paginação e detalhes.
- [x] Implementar cadastro, edição de perfil e setor, ativação, inativação e redefinição de senha.
- [x] Restringir a aprovação e rejeição de coordenadores ao Superadmin nas rotas novas e nas já existentes.
- [x] Impedir auto-inativação, auto-rebaixamento e perda do último Superadmin ativo, inclusive sob concorrência.
- [x] Preservar avaliações, respostas e vínculos históricos nas operações sobre usuários.
- [x] Validar permissões, endpoints, interface responsiva, suíte completa e regressões da Fase 9.

## Fase 9: Sincronização automática de versões e modal de novidades
- [x] Criar o comando `releases:sync {version?}` (com suporte a `--up-to`) para consultar a API pública do GitHub e sincronizar o catálogo estável ou uma tag exata.
- [x] Validar a tag `vX.Y.Z`, rejeitar releases draft/prerelease e tratar 404, 429, erro HTTP, timeout e JSON inválido sem apagar registros.
- [x] Converter as notas do semantic-release em título completo, resumo, notas originais (`source_notes`) e itens amigáveis (Novidades, Correções, Melhorias e Alterações relevantes), ignorando documentação, testes, CI e manutenção.
- [x] Persistir de forma idempotente em `system_releases`, sem duplicar versões, preservando recibos de leitura e eliminando o cadastro manual de versões.
- [x] Integrar o `deploy.sh` para buscar tags, adiar a sincronização quando houver migrations pendentes e executá-la com `--up-to=<tag>` após a preparação do Laravel e após `--migrate`, sem derrubar o site em caso de falha.
- [x] Ajustar o modal existente e o histórico interno (`panel/versions.blade.php`) para apresentar a versão não lida mais antiga primeiro, uma por vez, com leitura individual por usuário em `user_release_reads` e proteção CSRF.
- [x] Cobrir sincronização, catálogo paginado, `--up-to`, erros, idempotência, CSRF e modal com testes, preservando a suíte anterior.
- [x] Validar suíte completa, Pint, sintaxe, rotas, Composer, build e integridade dos bancos.
- [ ] Aplicar as migrations pendentes e sincronizar o catálogo completo na VPS no próximo deploy autorizado.

## Fase 10A — Coordenadores com múltiplos setores

- [x] Criar `coordinator_department` com chaves estrangeiras, unicidade e preenchimento dos vínculos legados.
- [x] Preservar o setor principal em `users.department_id` e criar o vínculo inicial no cadastro público pendente.
- [x] Permitir ao Superadmin consultar, adicionar e remover vínculos, exibir todos os setores vinculados na listagem e trocar o setor principal no módulo Usuários.
- [x] Aplicar os vínculos ativos em setores, funcionários, avaliações, histórico, dashboard, relatórios e CSV.
- [x] Bloquear transferências de funcionários por coordenadores e revogar acesso na remoção de vínculos.
- [x] Validar a migration, a listagem com múltiplos setores sem duplicação ou N+1, o fluxo de gestão, o isolamento, a interface e a regressão da Fase 9.

## Fase 10B — Questionário institucional e complementares

- [x] Adicionar escopos de questionários com unicidade por escopo ativo (migration compatível com MySQL 8.4 `ONLY_FULL_GROUP_BY` e reexecução idempotente) e exigir padrão com pergunta ativa para abrir ciclos.
- [x] Resolver o padrão e os complementares pelo setor e cargo do funcionário, com prioridade para a combinação exata.
- [x] Exigir as respostas atribuídas e manter uma avaliação por funcionário e ciclo com média e classificação oficiais do padrão.
- [x] Arquivar snapshots e resultados por parte, preservar as avaliações legadas e proteger modelos ativos durante ciclos abertos.
- [x] Adaptar as telas de questionários, avaliação e detalhes do histórico.
- [x] Validar migration com `ONLY_FULL_GROUP_BY`, suíte, permissões, concorrência, dashboard, relatórios, CSV e interface.
- [ ] Reexecutar `CONFIRM_DB_BACKUP=YES ./deploy.sh --migrate` na VPS após publicar a correção da migration da Fase 10B.
