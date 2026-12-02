# DATABASE-SCHEMA — Modelagem Relacional MySQL 8.0+

## 1. Diagrama Textual de Entidades e Relacionamentos

```text
departments (1) ────────< (N) users (coordenadores vinculados a 1 setor; gestão/RH/superadmin podem ter department_id NULL)
departments (1) ────────< (N) employees
job_titles  (1) ────────< (N) employees

job_titles  (0..1) ─────< (N) evaluation_templates
departments (0..1) ─────< (N) evaluation_templates
evaluation_templates (1) ──< (N) template_questions

evaluation_cycles (1) ──< (N) evaluations
employees (1) ──────────< (N) evaluations
users (avaliador) (1) ──< (N) evaluations
evaluation_templates (1) ─< (N) evaluations
evaluations (1) ────────< (N) evaluation_answers
evaluations (1) ────────< (N) evaluation_questionnaires
evaluation_templates (1) ─< (N) evaluation_questionnaires
evaluation_questionnaires (0..1) ─< (N) evaluation_answers

system_releases (1) ────< (N) user_release_reads >──── (1) users
users (autor) (1) ──────< (N) system_releases
users (autor) (1) ──────< (N) help_articles
```

---

## 2. Definição Detalhada das Tabelas

Os campos `users.role`, `users.approval_status`, `evaluation_cycles.status`, `evaluations.classification` e `help_articles.target_role` usam `VARCHAR(20)` no MySQL. Os Models usarão `casts()` para `UserRole`, `ApprovalStatus`, `CycleStatus`, `EvaluationClassification` e `HelpArticleTargetRole`, respectivamente.

### 2.1 `departments` (Setores / Unidades)
A tabela começa vazia. O usuário cadastra os setores manualmente.
| Coluna | Tipo MySQL / Laravel | Restrições / Índices | Descrição |
| :--- | :--- | :--- | :--- |
| `id` | `bigIncrements` | PK | Identificador |
| `name` | `string(120)` | NOT NULL, UNIQUE | Ex.: UMSAM, Pronto Atendimento |
| `code` | `string(30)` | NULLABLE, UNIQUE | Sigla opcional (ex.: UMSAM, PA) |
| `is_active` | `boolean` | DEFAULT `true`, INDEX | Ativo/inativo |
| `created_at` / `updated_at` | `timestamps` | | Auditoria |
| `deleted_at` | `softDeletes` | NULLABLE | Exclusão lógica |

---

### 2.2 `job_titles` (Cargos / Funções)
A tabela começa vazia. O seed de cargos fica pendente até o recebimento da lista oficial.
| Coluna | Tipo MySQL / Laravel | Restrições / Índices | Descrição |
| :--- | :--- | :--- | :--- |
| `id` | `bigIncrements` | PK | Identificador |
| `name` | `string(120)` | NOT NULL, UNIQUE | Ex.: Técnico em Enfermagem, Médico |
| `description` | `text` | NULLABLE | Descrição breve da função |
| `is_active` | `boolean` | DEFAULT `true`, INDEX | Ativo/inativo |
| `created_at` / `updated_at` | `timestamps` | | Auditoria |
| `deleted_at` | `softDeletes` | NULLABLE | Exclusão lógica |

---

### 2.3 `users` (Usuários do Sistema)
| Coluna | Tipo MySQL / Laravel | Restrições / Índices | Descrição |
| :--- | :--- | :--- | :--- |
| `id` | `bigIncrements` | PK | Identificador |
| `name` | `string(150)` | NOT NULL | Nome completo |
| `email` | `string(150)` | NOT NULL, UNIQUE | E-mail de login |
| `email_verified_at` | `timestamp` | NULLABLE | Data de verificação do e-mail |
| `password` | `string(255)` | NOT NULL | Hash da senha |
| `role` | `string(20)` | NOT NULL, INDEX | `'superadmin'`, `'secretario'`, `'subsecretario'`, `'rh'`, `'coordenador'` |
| `department_id` | `foreignId` | NULLABLE, FK `departments.id` (`nullOnDelete`) | Obrigatório quando `role = 'coordenador'` |
| `approval_status` | `string(20)` | NOT NULL, DEFAULT `'approved'`, INDEX | `'pending'`, `'approved'`, `'rejected'` (Coordenador auto-cadastrado inicia como `'pending'`) |
| `approved_by` | `foreignId` | NULLABLE, FK `users.id` (`nullOnDelete`) | Quem aprovou/rejeitou |
| `approved_at` | `timestamp` | NULLABLE | Data da aprovação/rejeição |
| `rejection_reason` | `string(255)` | NULLABLE | Motivo caso rejeitado |
| `is_active` | `boolean` | DEFAULT `true`, INDEX | Bloqueio rápido de acesso |
| `remember_token` | `rememberToken` | NULLABLE | Sessão Laravel |
| `created_at` / `updated_at` | `timestamps` | | Auditoria |

---

### 2.4 `employees` (Funcionários Avaliados — Sem Login)
| Coluna | Tipo MySQL / Laravel | Restrições / Índices | Descrição |
| :--- | :--- | :--- | :--- |
| `id` | `bigIncrements` | PK | Identificador |
| `cpf` | `char(11)` | NOT NULL, UNIQUE | Somente números (11 dígitos), validado na aplicação |
| `name` | `string(150)` | NOT NULL, INDEX | Nome completo |
| `department_id` | `foreignId` | NOT NULL, FK `departments.id` (`restrictOnDelete`), INDEX | Setor atual do funcionário |
| `job_title_id` | `foreignId` | NOT NULL, FK `job_titles.id` (`restrictOnDelete`), INDEX | Cargo/função atual |
| `registration_number` | `string(50)` | NULLABLE | Matrícula opcional |
| `is_active` | `boolean` | DEFAULT `true`, INDEX | Funcionário ativo no quadro |
| `created_by` | `foreignId` | NULLABLE, FK `users.id` (`nullOnDelete`) | Quem cadastrou (ex.: Coordenador) |
| `created_at` / `updated_at` | `timestamps` | | Auditoria |
| `deleted_at` | `softDeletes` | NULLABLE | Exclusão lógica |

---

### 2.5 `evaluation_templates` (Modelos institucionais e complementares)
| Coluna | Tipo MySQL / Laravel | Restrições / Índices | Descrição |
| :--- | :--- | :--- | :--- |
| `id` | `bigIncrements` | PK | Identificador |
| `title` | `string(160)` | NOT NULL | Ex.: Avaliação — Enfermeiro UMSAM |
| `job_title_id` | `foreignId` | NULLABLE, FK `job_titles.id` (`restrictOnDelete`), INDEX | Cargo opcional |
| `department_id` | `foreignId` | NULLABLE, FK `departments.id` (`restrictOnDelete`), INDEX | Setor opcional |
| `is_active` | `boolean` | DEFAULT `true`, INDEX | Disponível para resolução |
| `active_job_scope` / `active_department_scope` | `unsignedBigInteger` virtuais | UNIQUE composto `uq_active_template_scope` | IDs do escopo ativo, com `0` para dimensão ausente e `NULL` para modelo inativo ou excluído |
| `created_by` | `foreignId` | NULLABLE, FK `users.id` (`nullOnDelete`) | Autor |
| `created_at` / `updated_at` | `timestamps` | | Auditoria |
| `deleted_at` | `softDeletes` | NULLABLE | Exclusão lógica |

O padrão institucional tem ambas as referências nulas. Um complementar tem ao menos uma dimensão preenchida. O índice `idx_templates_lookup (job_title_id, department_id, is_active)` permanece disponível.

---

### 2.6 `template_questions` (Perguntas do Questionário)
| Coluna | Tipo MySQL / Laravel | Restrições / Índices | Descrição |
| :--- | :--- | :--- | :--- |
| `id` | `bigIncrements` | PK | Identificador |
| `evaluation_template_id` | `foreignId` | NOT NULL, FK `evaluation_templates.id` (`cascadeOnDelete`), INDEX | Questionário pai |
| `question_text` | `text` | NOT NULL | Enunciado da pergunta (nota 0 a 10) |
| `helper_text` | `string(255)` | NULLABLE | Orientação curta ao avaliador |
| `sort_order` | `unsignedSmallInteger` | NOT NULL, DEFAULT `1` | Ordem de exibição |
| `is_active` | `boolean` | DEFAULT `true` | Permite desativar pergunta sem perder histórico |
| `created_at` / `updated_at` | `timestamps` | | Auditoria |

---

### 2.7 `evaluation_cycles` (Ciclos Avaliativos Flexíveis)
| Coluna | Tipo MySQL / Laravel | Restrições / Índices | Descrição |
| :--- | :--- | :--- | :--- |
| `id` | `bigIncrements` | PK | Identificador |
| `name` | `string(120)` | NOT NULL | Ex.: Avaliação Novembro/2026 |
| `starts_at` | `date` | NOT NULL, INDEX | Data de início |
| `ends_at` | `date` | NOT NULL, INDEX | Data limite |
| `status` | `string(20)` | NOT NULL, DEFAULT `'draft'`, INDEX | `'draft'`, `'open'`, `'closed'` |
| `created_by` | `foreignId` | NULLABLE, FK `users.id` (`nullOnDelete`) | Quem criou o ciclo |
| `created_at` / `updated_at` | `timestamps` | | Auditoria |

---

### 2.8 `evaluations` (Avaliações Realizadas)
| Coluna | Tipo MySQL / Laravel | Restrições / Índices | Descrição |
| :--- | :--- | :--- | :--- |
| `id` | `bigIncrements` | PK | Identificador |
| `evaluation_cycle_id` | `foreignId` | NOT NULL, FK `evaluation_cycles.id` (`restrictOnDelete`) | Ciclo avaliativo |
| `employee_id` | `foreignId` | NOT NULL, FK `employees.id` (`restrictOnDelete`) | Funcionário avaliado |
| `evaluator_id` | `foreignId` | NOT NULL, FK `users.id` (`restrictOnDelete`), INDEX | Coordenador/RH que avaliou |
| `department_id` | `foreignId` | NOT NULL, FK `departments.id` (`restrictOnDelete`), INDEX | Snapshot do setor na data da avaliação |
| `job_title_id` | `foreignId` | NOT NULL, FK `job_titles.id` (`restrictOnDelete`), INDEX | Snapshot do cargo na data da avaliação |
| `evaluation_template_id` | `foreignId` | NOT NULL, FK `evaluation_templates.id` (`restrictOnDelete`) | Padrão institucional utilizado nas avaliações novas ou modelo original nas legadas |
| `average_score` | `decimal(4,2)` | NOT NULL, INDEX | Média oficial do padrão institucional nas novas avaliações e média original nas legadas |
| `classification` | `string(20)` | NOT NULL, INDEX | `'critical'` (`<6`), `'warning'` (`6..7.99`), `'good'` (`8..9`), `'highlight'` (`>9`) |
| `notes` | `text` | NULLABLE | Observações gerais / justificativa do avaliador |
| `submitted_at` | `timestamp` | NOT NULL | Data/hora do envio |
| `created_at` / `updated_at` | `timestamps` | | Auditoria |

*Restrição única obrigatória:* `UNIQUE uq_cycle_employee (evaluation_cycle_id, employee_id)`

---

### 2.9 `evaluation_answers` (Notas por Pergunta com Snapshot)
| Coluna | Tipo MySQL / Laravel | Restrições / Índices | Descrição |
| :--- | :--- | :--- | :--- |
| `id` | `bigIncrements` | PK | Identificador |
| `evaluation_id` | `foreignId` | NOT NULL, FK `evaluations.id` (`cascadeOnDelete`), INDEX | Avaliação pai |
| `evaluation_questionnaire_id` | `foreignId` | NULLABLE, FK `evaluation_questionnaires.id` (`cascadeOnDelete`) | Snapshot do modelo de origem. Nulo em respostas legadas |
| `template_question_id` | `foreignId` | NULLABLE, FK `template_questions.id` (`nullOnDelete`) | Referência à pergunta original |
| `question_text_snapshot` | `text` | NOT NULL | Cópia imutável do enunciado no momento da avaliação |
| `question_order_snapshot` | `unsignedSmallInteger` | NULLABLE | Ordem no modelo utilizado. Nula em respostas legadas |
| `score` | `unsignedTinyInteger` | NOT NULL | Resposta e nota na escala inteira de `0` a `10` |
| `created_at` / `updated_at` | `timestamps` | | Auditoria |

### 2.9.1 `evaluation_questionnaires` (Partes arquivadas de uma avaliação)

| Coluna | Tipo MySQL / Laravel | Restrições / Índices | Descrição |
| :--- | :--- | :--- | :--- |
| `id` | `bigIncrements` | PK | Identificador do snapshot |
| `evaluation_id` | `foreignId` | NOT NULL, FK `evaluations.id` (`cascadeOnDelete`) | Avaliação pai |
| `evaluation_template_id` | `foreignId` | NOT NULL, FK `evaluation_templates.id` (`restrictOnDelete`) | ID do modelo utilizado |
| `title_snapshot` | `string(160)` | NOT NULL | Nome do modelo no momento do envio |
| `type` | `string(20)` | NOT NULL | `standard` ou `complementary` |
| `position` | `unsignedTinyInteger` | NOT NULL | Ordem da parte na avaliação, com o padrão na primeira posição |
| `average_score` | `decimal(4,2)` | NULLABLE | Média das perguntas da parte. Nula se o complementar não tiver perguntas ativas |

O par `(evaluation_id, evaluation_template_id)` é único. O histórico usa os snapshots e mantém os resultados legados como foram gravados.

### 2.9.2 `evaluation_configuration` (Bloqueio da configuração)

A tabela InnoDB contém uma linha técnica com `id = 1`. A abertura e o encerramento de ciclos e as escritas de modelos e perguntas adquirem o bloqueio dessa linha dentro da transação.

---

### 2.10 `system_releases` (Controle de Versões / Changelog GitHub)
| Coluna | Tipo MySQL / Laravel | Restrições / Índices | Descrição |
| :--- | :--- | :--- | :--- |
| `id` | `bigIncrements` | PK | Identificador |
| `version` | `string(30)` | NOT NULL, UNIQUE | Ex.: `v1.0.0`, `v1.1.0` |
| `title` | `string(160)` | NOT NULL | Título amigável (ex.: Lançamento do Sistema de Avaliação) |
| `summary` | `text` | NOT NULL | Explicação curta em linguagem simples para o usuário |
| `changes` | `json` | NOT NULL | Array de objetos `[{"type": "new|improved|fixed", "text": "..."}]` |
| `github_tag_url` | `string(255)` | NULLABLE | Link opcional da tag/release no GitHub |
| `is_published` | `boolean` | DEFAULT `false`, INDEX | Controla visibilidade no modal |
| `published_at` | `timestamp` | NULLABLE, INDEX | Data de publicação |
| `created_by` | `foreignId` | NULLABLE, FK `users.id` (`nullOnDelete`) | Superadmin autor |
| `created_at` / `updated_at` | `timestamps` | | Auditoria |

---

### 2.11 `user_release_reads` (Controle de Leitura do Modal de Versão)
| Coluna | Tipo MySQL / Laravel | Restrições / Índices | Descrição |
| :--- | :--- | :--- | :--- |
| `id` | `bigIncrements` | PK | Identificador |
| `user_id` | `foreignId` | NOT NULL, FK `users.id` (`cascadeOnDelete`) | Usuário |
| `system_release_id` | `foreignId` | NOT NULL, FK `system_releases.id` (`cascadeOnDelete`) | Versão lida |
| `read_at` | `timestamp` | NOT NULL | Data/hora em que clicou em "Entendi" |

*Restrição única obrigatória:* `UNIQUE uq_user_release (user_id, system_release_id)`

---

### 2.12 `help_articles` (Módulo de Ajuda e Manual)
| Coluna | Tipo MySQL / Laravel | Restrições / Índices | Descrição |
| :--- | :--- | :--- | :--- |
| `id` | `bigIncrements` | PK | Identificador |
| `title` | `string(160)` | NOT NULL | Ex.: Como cadastrar funcionários usando o CPF |
| `slug` | `string(180)` | NOT NULL, UNIQUE | URL amigável |
| `category` | `string(80)` | NOT NULL, INDEX | Ex.: Primeiros Passos, Avaliações, Relatórios |
| `target_role` | `string(20)` | NOT NULL, DEFAULT `'all'`, INDEX | `'all'`, `'coordenador'`, `'rh'`, `'gestao'` |
| `content` | `longText` | NOT NULL | Conteúdo passo a passo em linguagem simples |
| `sort_order` | `unsignedSmallInteger` | NOT NULL, DEFAULT `1` | Ordem de exibição |
| `is_published` | `boolean` | DEFAULT `true`, INDEX | Visibilidade |
| `created_by` | `foreignId` | NULLABLE, FK `users.id` (`nullOnDelete`) | Autor |
| `created_at` / `updated_at` | `timestamps` | | Auditoria |
