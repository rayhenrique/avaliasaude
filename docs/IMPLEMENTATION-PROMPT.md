# IMPLEMENTATION-PROMPT — AvaliaSaúde (Landing Page + Padronização UI/UX + MVP Laravel)

Atue como **Arquiteto Laravel Sênior, Frontend Expert e Motion Designer** especializado em **Laravel, MySQL, Blade, Tailwind CSS, Alpine.js e GSAP**.

Antes de escrever qualquer código, leia integralmente os arquivos de especificação do projeto:
1. `.cursorrules` (regras obrigatórias de arquitetura e domínio)
2. `PRD.md` e `MVP-SCOPE.md` (requisitos funcionais e limites do MVP)
3. `DATABASE-SCHEMA.md` (modelagem MySQL 8.0+)
4. `LANDING-PAGE-SPEC.md` (Design System unificado e especificação da landing page)
5. `TASKS.md` (plano sequencial de execução)

## Diretrizes de Implementação da Landing Page e Design System

1. **Padronização Visual (Design System Unificado):**
   - Configure no Tailwind (`tailwind.config.js` / `resources/css/app.css`) as fontes `Plus Jakarta Sans` (títulos) e `Inter` (corpo/dados) e a paleta oficial definida em `LANDING-PAGE-SPEC.md` (fundo `#F8FAFC`, primária Teal `#0F766E`, acento `#0284C7` e cores semânticas para `< 6.0`, `6.0–7.99`, `8.0–9.0` e `> 9.0`).
   - Reutilize exatamente esses mesmos tokens, cards (`rounded-2xl border-slate-200`), badges de classificação e botões (`min-h-[44px]`) tanto na landing page quanto no painel interno (`layouts/app.blade.php`).

2. **Estrutura Blade Modular da Landing Page (Rota `/`):**
   - Crie o layout dedicado `resources/views/layouts/landing.blade.php` (separado do `layouts/app.blade.php` do painel autenticado) com meta tags SEO, viewport mobile-first e carregamento via `@vite`.
   - Crie a view `resources/views/welcome.blade.php` compondo os componentes anônimos em `resources/views/components/landing/`:
     - `navbar.blade.php` (fixa, badge de versão dinâmico vindo da última `SystemRelease` publicada ou fallback `v1.0.0`, menu mobile em Alpine.js)
     - `hero.blade.php` (headline, CTAs para `route('login')` e `route('register')`, mockup mobile em HTML/Tailwind)
     - `comparison.blade.php` (Antes vs. Agora — fim dos 18 links soltos)
     - `steps.blade.php` (3 passos do Coordenador)
     - `score-simulator.blade.php` (Simulador interativo da Régua de Desempenho `0` a `10` em Alpine.js com `tabular-nums`)
     - `roles.blade.php` (Perfis e Governança: Coordenador, RH, Secretário/Subsecretário, Ajuda & Versões)
     - `cta-footer.blade.php` (CTA final em Teal `#0F766E` e rodapé institucional)
     - `version-modal.blade.php` (Modal em linguagem simples exibindo a última versão publicada)

3. **Animações Cinematográficas Leves (GSAP + ScrollTrigger):**
   - Instale `gsap` via NPM (`npm install gsap`).
   - Inicialize `gsap` e `ScrollTrigger` em `resources/js/landing.js` (importado apenas na landing page via Vite).
   - Respeite `window.matchMedia('(prefers-reduced-motion: reduce)')`.
   - Aplique revelação suave no Hero e `stagger` leve com `once: true` nas seções de cards, garantindo 60fps em celulares.

4. **Fluxo de Execução do Projeto Completo:**
   - Comece configurando o projeto, o Design System e a Landing Page em `/` (validando responsividade mobile-first).
   - Em seguida, execute rigorosamente as fases do `TASKS.md` (Fase 1 a Fase 6), respeitando todas as regras de `.cursorrules` (CPF validado via `ValidCpf`, `EvaluationScoringService`, `TemplateResolverService`, Policies de isolamento de Coordenador e testes em `php artisan test`).
   - Marque `[x]` em cada item concluído no `TASKS.md` à medida que avançar.
