# LANDING-PAGE-SPEC — AvaliaSaúde (Portal Institucional & Design System)

## 1. Visão Geral e Objetivo
Landing page institucional **mobile-first** da rota raiz (`/`) do **AvaliaSaúde** (Sistema de Avaliação de Desempenho da Secretaria Municipal de Saúde). Além de funcionar como porta de entrada oficial para Coordenadores, RH, Secretário e Subsecretário, este documento define o **Design System oficial** que deve ser reutilizado em todo o painel interno (`layouts/app.blade.php`).

- **Objetivo Principal (Conversão):** Direcionar usuários já cadastrados para **Entrar no Sistema** (`route('login')`) e novos coordenadores para **Solicitar Cadastro de Coordenador** (`route('register')`).
- **Público-Alvo:** Coordenadores de unidades/setores (UMSAM, Pronto Atendimento, UBSs), equipe de RH, Secretário e Subsecretário — acessando majoritariamente via **celular** em ambiente de trabalho.
- **Conceito Central:** *"Clareza clínica no bolso: do cadastro por CPF ao diagnóstico de desempenho em segundos."*

---

## 2. Design System Unificado (Landing Page + Painel Interno)

### 2.1 Paleta de Cores (Claro, Limpo e Institucional Moderno)
- **Superfícies:**
  - Fundo principal da página: `#F8FAFC` (`bg-slate-50`)
  - Cards e modais: `#FFFFFF` (`bg-white`)
  - Bordas sutis: `#E2E8F0` (`border-slate-200`)
- **Identidade Institucional:**
  - Primária (Saúde / Confiança): `#0F766E` (`teal-700`) | Hover: `#115E59` (`teal-800`) | Suave: `#F0FDFA` (`teal-50`)
  - Acento secundário: `#0284C7` (`sky-600`)
- **Tipografia:**
  - Títulos: `#0F172A` (`text-slate-900`)
  - Corpo de texto: `#475569` (`text-slate-600`)
  - Metadados / legendas: `#64748B` (`text-slate-500`)
- **Cores Semânticas das Faixas de Desempenho (Obrigatório manter idêntico no Painel):**
  - **Crítico / Alerta Grave (`< 6.00`):** Texto `#B91C1C` (`red-700`), Fundo `#FEF2F2` (`red-50`), Borda `#FECACA` (`red-200`), Badge `#DC2626` (`red-600`).
  - **Atenção / Advertência (`6.00` a `7.99`):** Texto `#B45309` (`amber-700`), Fundo `#FFFBEB` (`amber-50`), Borda `#FDE68A` (`amber-200`), Badge `#D97706` (`amber-600`).
  - **Bom Desempenho (`8.00` a `9.00`):** Texto `#0369A1` (`sky-700`), Fundo `#F0F9FF` (`sky-50`), Borda `#BAE6FD` (`sky-200`), Badge `#0284C7` (`sky-600`).
  - **Destaque (`> 9.00`):** Texto `#047857` (`emerald-700`), Fundo `#ECFDF5` (`emerald-50`), Borda `#A7F3D0` (`emerald-200`), Badge `#059669` (`emerald-600`).

### 2.2 Tipografia e Ergonomia Mobile
- **Fonte de Títulos:** `Plus Jakarta Sans` (pesos `600`, `700`, `800`).
- **Fonte de Corpo e Dados:** `Inter` (pesos `400`, `500`, `600`).
- **Números Tabulares:** aplicar `tabular-nums` em todas as notas (`5.90`, `8.50`), CPFs e contadores.
- **Alvos de Toque (Touch Targets):** todos os botões, links de menu mobile e controles interativos devem ter altura mínima de `44px` (`min-h-[44px]`).
- **Raios e Sombras:** cards com `rounded-2xl border border-slate-200 shadow-sm`; botões com `rounded-xl font-semibold`.

---

## 3. Estrutura Narrativa (7 Seções Mobile-First)

### Seção 1: Navbar Fixa Compacta (`navbar.blade.php`)
- **Esquerda:** Logotipo **AvaliaSaúde** (ícone minimalista de pulso/check em Teal + texto) e badge discreto da versão atual (ex.: `v1.0.0`) clicável para abrir o modal de prévia de novidades.
- **Direita (Desktop):** Links âncora (`Como Funciona`, `Faixas de Nota`, `Perfis`) + botão secundário `Cadastrar Coordenador` + botão primário `Entrar`.
- **Mobile:** Botão `Entrar` sempre visível + botão hambúrguer (`Alpine.js`) abrindo menu limpo com links e botão de cadastro.

### Seção 2: Hero Institucional (`hero.blade.php`)
- **Tag superior:** `Secretaria Municipal de Saúde • Gestão de Desempenho`
- **Headline (H1):** *"Avaliação de desempenho simples, justa e no bolso do coordenador."*
- **Subtítulo:** *"Substitua formulários soltos por um fluxo único identificado por CPF, com perguntas automáticas por cargo e alertas claros em tempo real."*
- **CTAs (empilhados em largura total no mobile, lado a lado no desktop):**
  - Primário: **Entrar no Sistema** (`route('login')`)
  - Secundário: **Sou Coordenador — Solicitar Cadastro** (`route('register')`)
- **Visual do Hero:** Mockup leve em HTML/Tailwind (sem imagens pesadas) simulando a tela mobile de avaliação de um servidor (ex.: *Técnico em Enfermagem — UMSAM*, perguntas `0 a 10`, média calculada `9.20` com badge verde esmeralda **Destaque**).

### Seção 3: Antes vs. Agora (`comparison.blade.php`)
- **Título:** *"Adeus aos 18 links soltos no WhatsApp."*
- **2 Cards lado a lado no desktop / empilhados no mobile:**
  - **Antes (Google Forms):** links diferentes para cada cargo, risco de preencher o formulário errado, soma manual em planilhas e dificuldade para acompanhar histórico.
  - **Agora (AvaliaSaúde):** cadastro único por CPF, o sistema escolhe automaticamente as perguntas do cargo/setor, calcula a média na hora e gera relatórios por ciclo.

### Seção 4: Como Funciona em 3 Passos (`steps.blade.php`)
- **Título:** *"Do cadastro à avaliação em menos de 3 minutos."*
- **3 Cards numerados (stagger no scroll):**
  1. **Solicite seu acesso:** Coordenadores fazem o cadastro escolhendo seu setor e aguardam aprovação rápida do RH.
  2. **Cadastre sua equipe pelo CPF:** Sem duplicidade. Informe o CPF, nome e cargo do funcionário do seu setor.
  3. **Avalie de 0 a 10 no celular:** O sistema carrega as perguntas certas daquela profissão e calcula a média automaticamente.

### Seção 5: Simulador Interativo da Régua de Desempenho (`score-simulator.blade.php`)
- **Título:** *"Transparência total nas notas e alertas."*
- **Subtítulo:** *"Deslize a barra abaixo para ver como o sistema classifica automaticamente a média final de cada funcionário:"*
- **Componente Alpine.js (`x-data="{ score: 8.5 }"`):**
  - Slider táctil (`min="0" max="10" step="0.1"`) com altura confortável para polegar no mobile.
  - Card dinâmico exibindo a nota formatada (`tabular-nums`) e trocando cor, ícone, badge e orientação em tempo real:
    - `< 6.0` -> **Alerta Grave (Vermelho):** *"Nota abaixo de 6.0 acende alerta grave no painel do RH e Gestão."*
    - `6.0` a `7.9` -> **Atenção / Advertência (Âmbar):** *"Sinaliza necessidade de chamar o funcionário para conversa e alinhamento."*
    - `8.0` a `9.0` -> **Bom Desempenho (Azul):** *"Desempenho consistente e dentro das metas do setor."*
    - `> 9.0` -> **Funcionário Destaque (Esmeralda):** *"Reconhecimento de excelência no ciclo avaliativo."*

### Seção 6: Perfis e Governança (`roles.blade.php`)
- **Título:** *"Cada perfil vê exatamente o que precisa."*
- **Grid de 4 cards limpos:**
  - **Coordenadores:** Cadastram e avaliam apenas os funcionários do próprio setor após aprovação.
  - **Recursos Humanos (RH):** Aprovam coordenadores, criam perguntas por cargo e acompanham alertas.
  - **Secretário e Subsecretário:** Visão completa de indicadores, relatórios por unidade e histórico.
  - **Ajuda & Versões:** Manual passo a passo integrado e avisos claros a cada nova atualização do sistema.

### Seção 7: CTA Final & Rodapé (`cta-footer.blade.php`)
- **Faixa CTA:** Fundo Teal profundo (`#0F766E`) com texto branco: *"Pronto para iniciar o ciclo avaliativo?"* + botões **Entrar no Sistema** e **Solicitar Cadastro de Coordenador**.
- **Rodapé Institucional:** Nome **AvaliaSaúde**, versão atual (`v1.0.0`), link para o Modal de Novidades e créditos institucionais.

---

## 4. Roteiro de Animações (GSAP + Alpine.js)
- **GSAP + ScrollTrigger (inicializado em `resources/js/landing.js` ou `app.js`):**
  - Respeitar obrigatoriamente `window.matchMedia('(prefers-reduced-motion: reduce)')` — se ativo, exibir tudo imediatamente sem animação.
  - **Hero:** timeline de entrada suave (`y: 18 -> 0`, `opacity: 0 -> 1`, `duration: 0.6`, `stagger: 0.08`).
  - **Seções de Cards (`comparison`, `steps`, `roles`):** `ScrollTrigger` com `start: 'top 85%'`, `once: true`, entrada em `stagger: 0.1` (`y: 20 -> 0`, `opacity: 0 -> 1`).
  - **Zero parallax horizontal ou pin pesado** para manter 60fps em celulares intermediários.
- **Alpine.js:**
  - Menu mobile (`mobileMenuOpen`), simulador de nota (`score`), e modal de prévia de versão (`versionModalOpen`).

---

## 5. Assets e Ícones
- **Ícones:** Lucide Icons (SVG inline limpo ou pacote Blade Lucide) / Heroicons.
- **Ilustrações:** UI mockups construídos em HTML + Tailwind (zero peso de PNG/JPG externo, carregamento instantâneo em 4G).
