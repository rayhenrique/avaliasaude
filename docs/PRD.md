# PRD — Sistema de Avaliação de Desempenho (Secretaria Municipal de Saúde)

## 1. Visão Geral do Produto
Sistema web corporativo desenvolvido em **Laravel + MySQL** (monolito moderno com **Blade + Tailwind CSS + Alpine.js**) para substituir o fluxo manual de 18+ formulários separados no Google Forms utilizados na avaliação de desempenho dos servidores/funcionários da Secretaria Municipal de Saúde (UMSAM, Pronto Atendimento e demais unidades).

O sistema centraliza o cadastro de funcionários por **CPF único**, aplica o questionário institucional e seleciona complementares conforme o **Cargo/Função** e o **Setor/Unidade** do funcionário. Calcula médias e alertas de desempenho, gera relatórios gerenciais e apresenta ajuda, manual e novidades sincronizadas com as releases do GitHub.

### Problema Resolvido
- Eliminação de links manuais de Google Forms dispersos por cargo/setor.
- Fim da consolidação manual em planilhas para calcular médias e identificar alertas.
- Controle rigoroso de quem pode avaliar quem (Coordenador avalia apenas seu setor após aprovação).
- Rastreabilidade histórica por CPF ao longo dos meses/ciclos avaliativos.
- Comunicação clara de novas funcionalidades entregues a cada nova versão do sistema.

---

## 2. Perfis de Usuário e Matriz de Permissões (RBAC)

Funcionários avaliados **não possuem acesso/login** ao sistema.

| Funcionalidade / Módulo | Superadmin | Secretário | Subsecretário | RH | Coordenador (Aprovado) |
| :--- | :---: | :---: | :---: | :---: | :---: |
| Configurações Globais do Sistema | Sim | Não | Não | Não | Não |
| Aprovar / Rejeitar Cadastro de Coordenadores | Sim | Não | Não | Sim | Não |
| Gerenciar Setores / Unidades | Sim | Visualizar | Visualizar | Sim | Apenas o próprio |
| Gerenciar Cargos / Funções | Sim | Visualizar | Visualizar | Sim | Visualizar |
| Criar / Editar / Duplicar Questionários e Perguntas | Sim | Sim | Sim | Sim | Não |
| Criar / Abrir / Fechar Ciclos Avaliativos | Sim | Sim | Sim | Sim | Visualizar ativos |
| Cadastrar / Editar Funcionários (CPF) | Sim (Todos) | Visualizar | Visualizar | Sim (Todos) | Sim (Apenas seu setor) |
| Realizar Avaliações de Desempenho | Sim | Não | Não | Sim | Sim (Apenas seu setor) |
| Visualizar Relatórios e Painel Gerencial | Sim (Tudo) | Sim (Tudo) | Sim (Tudo) | Sim (Tudo) | Apenas seu setor |
| Publicar Versões (Changelog) e Editar Manuais | Sim | Não | Não | Editar Manuais | Não |
| Visualizar Modal de Novidades e Central de Ajuda | Sim | Sim | Sim | Sim | Sim |

---

## 3. Requisitos Funcionais por Módulo

### Módulo 1: Autenticação e Fluxo de Aprovação de Coordenadores
- **RF01:** Login padrão com e-mail e senha.
- **RF02:** Auto-cadastro público exclusivo para o perfil **Coordenador**, exigindo: nome completo, e-mail, senha e seleção do **Setor/Unidade** em que atua.
- **RF03:** Todo Coordenador recém-cadastrado entra com `approval_status = 'pending'` e **não consegue acessar o painel** (redirecionado para uma tela informativa "Aguardando aprovação do RH/Superadmin").
- **RF04:** **Superadmin** e **RH** visualizam fila de cadastros pendentes e podem **Aprovar** (`approved`) ou **Rejeitar** (`rejected`, com motivo opcional).

### Módulo 2: Cadastros Base (Setores, Cargos e Funcionários)
- **RF05:** CRUD de **Setores/Unidades** (`departments`). A tabela começa vazia e todos os setores, inclusive UBSs e demais unidades, são cadastrados manualmente pelo usuário.
- **RF06:** CRUD de **Cargos/Funções** (`job_titles`). A tabela começa vazia e a lista oficial dos 18 cargos está pendente.
- **RF07:** CRUD de **Funcionários** (`employees`) com **CPF obrigatório, validado matematicamente e único** no banco (armazenado somente com 11 dígitos numéricos, exibido com máscara `000.000.000-00`).
- **RF08:** O Coordenador aprovado cadastra, edita e inativa funcionários **exclusivamente** no seu `department_id`. Caso tente cadastrar um CPF já existente em outro setor, o sistema informa que o CPF já está cadastrado e orienta acionar o RH para transferência.

### Módulo 3 — Questionários institucionais e complementares

- **RF09:** **Superadmin, RH, Secretário e Subsecretário** gerenciam os modelos de questionário. Um modelo sem setor e sem cargo é o **padrão institucional**. Os complementares podem ter setor, cargo ou os dois. Cada escopo admite um único modelo ativo.
- **RF10:** Cada questionário possui N perguntas ordenáveis (`template_questions`), todas avaliadas em escala numérica fixa de **0 a 10**.
- **RF11:** O botão **Duplicar questionário** copia as perguntas e sua ordem para outro modelo. Enquanto houver ciclo aberto, os gestores podem preparar modelos inativos e editar suas perguntas.

### Módulo 4: Ciclos Avaliativos Flexíveis e Execução da Avaliação
- **RF12:** Um ciclo tem nome, datas e status (`draft`, `open`, `closed`). A abertura exige um padrão institucional ativo com pelo menos uma pergunta ativa. Enquanto existir ciclo aberto, ficam bloqueadas a criação, edição e desativação de modelos ativos, a ativação de modelos inativos e as alterações nas perguntas dos modelos ativos.
- **RF13:** Na tela de avaliação de um ciclo aberto, o coordenador vê os funcionários ativos dos setores vinculados com o indicador **Pendente** ou **Avaliado**.
- **RF14:** Toda avaliação inclui o padrão institucional. O sistema procura um complementar ativo para o setor e cargo do funcionário. Se não houver combinação exata, inclui os complementares individuais de setor e cargo que estiverem ativos.
- **RF15:** O avaliador atribui uma nota inteira de `0` a `10` a cada pergunta ativa de todas as partes atribuídas. A tela mostra quantidade e progresso por parte e permite observações opcionais.
- **RF16:** O envio registra o ID, o nome e o tipo de cada modelo, além do enunciado, da ordem e da nota de cada resposta. Os resultados complementares são armazenados por modelo e exibidos separadamente no histórico. Os resultados legados mantêm a média e a classificação já registradas.
- **RF17:** Um mesmo funcionário pode ser avaliado em vários ciclos ao longo do tempo (histórico evolutivo), limitado a **1 avaliação por ciclo**.

### Módulo 5: Motor de Pontuação, Alertas e Relatórios Gerenciais
- **RF18:** A média oficial (`average_score`) usa exclusivamente as notas do padrão institucional, arredondadas para duas casas decimais antes da classificação. Dashboard, relatórios, comparativos e CSV usam o resultado oficial armazenado. A classificação segue estas faixas:
  - **Crítico / Alerta Grave (`critical` — Vermelho):** média `< 6.00` (ex.: `5.90` já é nota vermelha; sinaliza risco de desligamento).
  - **Atenção / Advertência (`warning` — Amarelo):** média `>= 6.00` e `< 8.00` (ex.: `6.00` até `7.99`; sinaliza chamar o funcionário para conversa).
  - **Bom Desempenho (`good` — Azul/Verde):** média `>= 8.00` e `<= 9.00`.
  - **Destaque (`highlight` — Verde Esmeralda / Selo):** média `> 9.00` (ex.: `9.01` a `10.00`; funcionário recebe destaque).
- **RF19:** Dashboard gerencial com contadores por faixa (Críticos, Atenção, Bom, Destaque), taxa de conclusão por setor e lista rápida de alertas graves.
- **RF20:** Relatórios filtráveis por Ciclo, Setor, Cargo, Faixa de Alerta e busca por Nome/CPF do funcionário, com visualização do histórico individual de notas ao longo dos ciclos e impressão limpa (`@media print`) / exportação CSV.

### Módulo 6: Ajuda, Manual e Controle de Versões (GitHub Changelog)
- **RF21:** Cadastro de **Releases / Versões do Sistema** (`system_releases`) pelo Superadmin, espelhando as tags do GitHub (ex.: `v1.0.0`, `v1.1.0`), contendo: número da versão, título curto, resumo em **linguagem simples e não técnica**, e lista de itens (Novidade, Melhoria, Correção).
- **RF22:** **Modal "Novidades do Sistema"**: ao acessar o painel, se existir uma versão publicada mais recente que o usuário ainda não marcou como lida (`user_release_reads`), o modal abre automaticamente com linguagem amigável e botão **"Entendi"**.
- **RF23:** Menu **"Ajuda & Versões"** acessível a qualquer momento no layout, contendo:
  - **Manual do Sistema (`help_articles`)**: guias passo a passo segmentados por perfil (como cadastrar funcionário por CPF, como avaliar, significado das cores/notas).
  - **Histórico de Versões**: linha do tempo de todas as versões publicadas com o que mudou em cada atualização.

---

## 4. Requisitos Não-Funcionais
- **Segurança:** Autorização obrigatória via Laravel Policies em todas as ações; proteção CSRF nativa; queries exclusivamente via Eloquent/Query Builder; senhas com `bcrypt`/`argon2`.
- **Integridade de Dados:** Chaves estrangeiras com regras de deleção explícitas (`restrict` em registros com histórico avaliativo); CPF normalizado e único; snapshot de perguntas nas respostas.
- **Performance:** Eager loading (`with()`) para evitar consultas N+1 em listagens e relatórios; índices nas colunas de filtro (`cpf`, `department_id`, `job_title_id`, `classification`, `evaluation_cycle_id`).
- **Usabilidade:** Interface clean estilo painel SaaS moderno (Tailwind CSS + Alpine.js), responsiva para desktop e tablet/celular.
- **Manutenibilidade:** Estrutura preparada para evoluir futuramente para multi-tenant comercial sem acoplamento desnecessário no MVP.
