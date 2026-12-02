# MVP-SCOPE — Escopo Fechado e Critérios de Aceite

## 1. Aprovado para Entrega Imediata (MVP v1.0.0)
- **Perfis e Aprovação:** Superadmin, Secretário, Subsecretário, RH e Coordenador (com auto-cadastro pendente até aprovação por Superadmin ou RH).
- **Cadastros Base:** Setores/Unidades cadastrados manualmente pelo usuário, Cargos/Funções e Funcionários (sem login) identificados por **CPF único e validado**. As tabelas de setores e cargos começam vazias. A lista oficial dos 18 cargos está pendente.
- **Questionários por Cargo/Setor:** Criação, edição e duplicação de questionários (escala 0 a 10) por Superadmin, RH, Secretário e Subsecretário, com vínculo obrigatório ao Cargo e opcional ao Setor (regra de exceção + fallback automático).
- **Ciclos Flexíveis e Avaliações:** Ciclos configuráveis (padrão mensal, datas livres), avaliação pelo Coordenador restrita ao seu setor, histórico contínuo do funcionário ao longo dos ciclos e snapshot das perguntas.
- **Pontuação e Alertas:** Média automática e classificação visual imediata (`< 6.0` Crítico/Vermelho, `6.0 a 7.99` Atenção/Amarelo, `8.0 a 9.0` Bom, `> 9.0` Destaque).
- **Relatórios Gerenciais:** Dashboard de indicadores, filtros por ciclo/setor/cargo/faixa/CPF, histórico do funcionário, impressão limpa e exportação CSV.
- **Ajuda, Manual e Controle de Versões:** Cadastro de releases alinhadas às tags do GitHub, modal automático "Novidades do Sistema" em linguagem simples com controle de leitura por usuário, histórico de versões e Central de Ajuda/Manual.

## 2. Explicitamente Descartado / Postergado (Future Scope)
- Integração automática via Webhook/API do GitHub (no MVP, a release é registrada manualmente pelo Superadmin no painel ao publicar a tag).
- Multi-tenancy comercial, gestão de planos e cobrança automática para outras secretarias/municípios.
- Login para funcionários avaliados, autoavaliação ou avaliação 360º.
- Disparos automáticos de e-mail, WhatsApp ou notificações push.
- Integração com sistemas externos de folha de pagamento, ponto eletrônico ou processos disciplinares formais.

## 3. Critérios de Sucesso Técnico e Funcional
- **Funcional:** Um Coordenador consegue se cadastrar, ser aprovado pelo RH, cadastrar um funcionário com CPF válido e concluir a avaliação com o questionário correto do cargo em menos de 3 minutos.
- **Integridade:** Nenhuma duplicidade de CPF no cadastro de funcionários e nenhuma duplicidade de avaliação do mesmo funcionário no mesmo ciclo.
- **Precisão de Regras:** Nota `5.9` sempre classificada como Alerta Grave (Vermelho); nota `6.0` a `7.99` como Atenção (Amarelo); acima de `9.0` como Destaque.
- **Adoção:** Ao publicar a `v1.1.0` no painel, todos os usuários ativos visualizam o modal de novidades uma única vez no próximo acesso e conseguem consultar o manual sem acionar o suporte de TI.
- **Qualidade Técnica:** 100% dos testes críticos (CPF, cálculo de notas/faixas, isolamento de Coordenador, resolução de questionário e leitura de releases) passando em `php artisan test`.
