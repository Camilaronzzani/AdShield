# AdShield AI

**Marketplace integrity workbench** — projeto independente de portfólio para análise de qualidade e sinais de risco em anúncios de marketplaces. Não afiliado à OLX.

## Problema

Fraudes e informações incompletas podem prejudicar compradores, vendedores e equipes de revisão. AdShield explora uma abordagem híbrida: regras transparentes para sinais mensuráveis, IA multimodal para revisão de conteúdo e decisão humana. O objetivo é apoiar a triagem, não comprovar fraude ou bloquear automaticamente usuários.

## Funcionalidades (v0.1)

- Formulário com título, descrição, preço, preço de referência, idade da conta e imagem opcional.
- Score heurístico explicável com pesos e sinais independentes; não é uma probabilidade de fraude.
- Integração opcional com OpenAI Responses API, saída JSON estruturada, análise de texto e imagem, sugestões de descrição e indicação de informações ausentes.
- Histórico local e fila de revisão com decisões humanas.
- Calculadora interativa de Accuracy, Precision, Recall e F1-Score a partir de TP, FP, FN e TN informados.
- Exemplo sintético e testes unitários das regras, validação e modo sem chave.

## Executar localmente

Requisitos: PHP 8.1+ com `fileinfo`, suporte HTTPS e `allow_url_fopen` habilitado para a integração externa. Nenhum framework ou pacote é necessário. Execute na raiz do projeto:

```bash
php -d upload_max_filesize=4M -d post_max_size=6M -S 127.0.0.1:8080 -t public
```

Abra http://127.0.0.1:8080. Clique em **Carregar exemplo** e depois em **Analisar anúncio**. Sem chave, as regras funcionam normalmente; não há resposta de IA simulada.

### Ativar IA real

```bash
export OPENAI_API_KEY='SUA_CHAVE'
export OPENAI_MODEL='gpt-4.1-mini'
php -d upload_max_filesize=4M -d post_max_size=6M -S 127.0.0.1:8080 -t public
```

Marque a opção de IA antes de enviar o anúncio. Use um modelo disponível na sua conta que aceite imagens e Structured Outputs. A API é cobrada separadamente do ChatGPT. Nunca publique a chave. As variáveis são lidas do ambiente; `.env.example` é apenas referência.

## Arquitetura

```mermaid
flowchart TD
    UI[Interface web] --> API[PHP API]
    API --> V[Validação do anúncio]
    V --> R[Regras de negócio]
    V --> L[LLM multimodal opcional]
    R --> O[Relatório explicável]
    L --> O
    O --> H[Revisão humana]
    H --> S[Histórico local]
```

`src/Analyzer.php`: regras determinísticas e validação. `src/OpenAIAnalyzer.php`: integração multimodal e tratamento de resposta. `public/api.php`: endpoint multipart e validação de arquivos. `public/app.js`: interface, métricas e revisão local. O frontend usa HTML, CSS e JavaScript; o backend é PHP nativo, visando execução simples e eventual migração para Laravel/Vue.

## Testes

```bash
php tests/run.php
```

A avaliação interativa não é uma medição de performance do modelo: os valores iniciais são exemplos. Para avaliar de verdade, monte um conjunto rotulado e independente de anúncios legítimos e fraudulentos, compare a baseline de regras a um classificador supervisionado, avalie precision/recall e custos dos erros, e monitore drift e latência. Não use idade da conta como critério único.

## Limitações e próximos passos

- Valores de referência são informados manualmente; não existe integração com preços de mercado.
- Pesos e limites são heurísticos arbitrários, não treinados nem calibrados. A análise multimodal não altera automaticamente o score. A saída do LLM é consultiva e pode conter erros.
- Não há modelo ML treinado, agente autônomo ou sistema de autenticação. Esta versão é uma demonstração local, não pronta para produção.
- Histórico no localStorage, limitado aos últimos 100 registros; não guarda imagem, mas guarda título, descrição, análise e decisão. Utilize dados fictícios, sem dados pessoais. Com IA ativada, título, descrição e foto são enviados ao provedor. O parâmetro `store:false` não implica retenção zero em todos os cenários.
- Próximas etapas: persistência PostgreSQL e autenticação; conjunto de avaliação rotulado; modelo supervisionado em Python; monitoramento; eventual workflow com ferramentas e agente somente se houver necessidade de decisões dinâmicas.

Documentação: [OpenAI Responses API](https://platform.openai.com/docs/api-reference/responses), [Structured Outputs](https://platform.openai.com/docs/guides/structured-outputs), [Vision](https://platform.openai.com/docs/guides/images-vision).
