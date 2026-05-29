# Revisão técnica — ludico-sfx-api

> Revisão feita lendo o código real do repositório (não só o README).
> Base: 109 arquivos, 101 testes passando (`php artisan test` → 101 passed, 444 assertions), nenhum segredo versionado.

---

## Veredito

**QUASE PRONTO, MAS PRECISA DE AJUSTES**

Do ponto de vista de **segurança para publicação**, o repositório já está essencialmente seguro: nenhum segredo está versionado, `.gitignore` cobre `.env`/`*.sqlite*`, o workflow de deploy usa GitHub Secrets, e os erros de API não vazam stack trace. Isso **não** bloqueia a publicação.

O que ainda impede o selo de "PRONTO" é **robustez e maturidade técnica nas duas partes que um entrevistador vai justamente cutucar**: a parte de IA/search. Hoje a busca semântica chama a OpenAI de forma síncrona dentro do request (sem cache, e transformando falha transitória em HTTP 500), não há detecção de embedding obsoleto quando os metadados mudam, e o caminho de busca vetorial com PGVector (o "miolo" do projeto) **não tem nenhum teste automatizado**. São ajustes pequenos e localizados, mas são exatamente os que diferenciam "API bem pensada" de "funciona na minha máquina".

A arquitetura em si é **boa e defensável**: interfaces + injeção de dependência, DTOs, Form Requests, Resources, Services finos, Commands, padrão Null Object para o provider de embeddings, Sanctum com abilities/scopes, rate limiting por rota e proteção contra path traversal no streaming. Não parece "vibe coding".

---

## Principais problemas encontrados

Em ordem de severidade.

### 1. Busca semântica chama a OpenAI dentro do request e vira 500 em falha (Alta)

`SfxLibrarySearch::applySemanticSearch()` chama `$this->embeddingProvider->embed($searchTerm)` no ciclo do request HTTP. O `OpenAiTextEmbeddingProvider` tem `timeout(30)` e **lança `RuntimeException` em qualquer resposta não-2xx**.

- **O que está errado:** uma instabilidade momentânea da OpenAI faz o endpoint de busca responder **500**, em vez de degradar para busca textual. Além disso, cada query semântica gera uma chamada paga à OpenAI, sem cache — buscas repetidas (`"chuva"`, `"chuva"`, …) custam dinheiro e até 30s de latência cada.
- **Por que prejudica a percepção:** um entrevistador pergunta "o que acontece se a OpenAI cair durante uma busca?" e a resposta atual é "o endpoint quebra". Isso contradiz a existência do fallback textual, que já está quase pronto.
- **Como corrigir (simples):**
  - Capturar a exceção no `applySemanticSearch` e cair no `applyTextSearch` (o código já faz isso quando o embedding é `null`; basta fazer o mesmo no `catch`).
  - Cachear o embedding da query: `Cache::remember('sfx_query_emb:'.sha1($term), ...)`. Dataset é estático, então o cache é altamente efetivo.
  - Reduzir o timeout (3–5s) para busca interativa.

### 2. Não há detecção de embedding obsoleto (re-embed) quando metadados mudam (Média)

`SfxManifestImporter` atualiza o asset via `hasChanges()` quando `embedding_text_pt`/descrição muda, mas **não invalida `embedding_vector`**. E `SfxAssetEmbeddingService::embed()` só re-embeda quando `embedding_vector IS NULL` (ou com `--force` global).

- **O que está errado:** se a descrição/tags de um som mudam, o vetor antigo continua lá e nunca é recalculado, exceto rodando `--force` em **tudo**. Isso é exatamente o cenário "reprocessar embeddings se descrição/tags mudarem" do enunciado, e hoje ele falha silenciosamente.
- **Por que prejudica:** demonstra que a pipeline de embeddings não tem o conceito de "estado/idempotência por conteúdo", só "tem vetor / não tem vetor".
- **Como corrigir (simples):** persistir `embedding_text_hash` (sha256 de `embedding_text_pt`). No import, quando o texto muda, `embedding_vector = null`. No embed, processar onde `embedding_vector IS NULL OR embedding_text_hash <> hash(embedding_text_pt)`. Pequeno, barato, e fecha a história de idempotência.

### 3. O caminho PGVector (`<=>`) não tem cobertura de teste (Média)

Os testes rodam em **SQLite in-memory** (`phpunit.xml`), e `shouldUseSemanticSearch()` só ativa o ranking vetorial quando `DB::getDriverName() === 'pgsql'`. Resultado: o `orderByRaw('embedding_vector <=> ?::vector')` — a feature-assinatura do projeto — **nunca executa em CI**. Há `SfxVectorTest` (formatação do literal) e `test_accepts_semantic_search_mode_with_text_fallback...`, mas ambos exercitam só o fallback textual.

- **Por que prejudica:** o projeto se vende como "busca semântica com PGVector", mas a parte vetorial é a única não testada. Um revisor atento percebe na hora.
- **Como corrigir:** um teste de integração mínimo contra Postgres+pgvector (pode ser opcional/`@group pgvector`, pulado se a env não tiver pgsql). Ou ao menos um teste que faça `assertSee` do SQL gerado para garantir que o operador `<=>` e o ordering estão corretos.

### 4. Envelope de resposta inconsistente e fora do padrão definido (Média)

Os endpoints retornam `{data, meta}` em sucesso e `{message}` em erro. Isso **não** segue o template de resposta que você mesmo adota (`{status, success, message, data}` / lista com `{status, success, message, meta{pagination}, items[]}`). Além disso, o `meta` só traz `total/per_page/current_page` (sem `last_page`).

- **Por que prejudica:** inconsistência de contrato é a primeira coisa que um consumidor (o próprio Lúdico) sente. Falta `success`/`status` torna o cliente dependente de checar HTTP status caso a caso.
- **Como corrigir (simples):** um trait/helper único de resposta (`ApiResponse::item()`, `ApiResponse::list()`, `ApiResponse::error()`) e aplicar em todos os controllers. Centraliza também o tratamento de erro, hoje repetido em cada `catch`.

### 5. README desalinhado do código real (Baixa, mas visível)

- README diz **PHP 8.1+**; `composer.json` exige **PHP ^8.3**.
- README diz `per_page` default **15**; o código (`SfxLibrarySearchData`) usa **20**.
- README mostra login retornando `{ "token": "..." }`; o real é `{ "data": { "token_type", "access_token", "expires_at", "abilities", "user" } }` (`LoginTokenResource`).
- README lista PostgreSQL como requisito, mas o setup default roda em SQLite (e a busca semântica exige pgsql).

- **Por que prejudica:** README é a vitrine. Divergência entre doc e código passa impressão de descuido, justamente o oposto do que você quer transmitir.

### 6. Estratégia dupla de servir arquivos (Baixa)

Existem **dois** caminhos para o mesmo arquivo: URL pública direta (`R2_PUBLIC_URL` em `SfxLibraryAssetResource::permanentUrl`) **e** um proxy de streaming (`SfxPublicAssetController` + rotas públicas em `web.php`). Não há nada errado tecnicamente (o streamer tem validação de path contra traversal, ótimo), mas não está claro qual é o canônico — e o proxy consome banda da aplicação para algo que o R2 já serve direto.

- **Como corrigir:** decidir um caminho. Se o bucket é público via domínio (`sounds.useludico.com`), o proxy é redundante; mantê-lo só se a intenção for esconder o endpoint do R2. Documentar a decisão.

### 7. Detalhes menores (Baixa)

- **Dimensão hardcoded:** a migration cria `vector(1536)`, mas `config('sfx.embeddings.dimensions')` é configurável. Trocar o modelo de embedding (ex.: `text-embedding-3-large` = 3072) quebra silenciosamente. Documentar que dimensão e migration andam juntas, ou derivar a dimensão da config.
- **Índice `ivfflat`:** para um dataset pequeno e estático, `hnsw` costuma dar recall melhor sem tuning de `lists`. Decisão legítima, mas vale um comentário justificando.
- **Sem threshold de similaridade:** a busca semântica ordena por distância mas nunca corta resultados irrelevantes — sempre devolve a tabela inteira paginada por similaridade. Para "me dê sons parecidos com X" pode ser aceitável, mas não há piso de relevância nem o score volta no payload.
- **`APP_DEBUG=true` no `.env.example`:** é o default do Laravel, mas convém deixar claro (comentário) que produção usa `false`.

---

## Decisões técnicas que precisam ser tomadas

- **Embeddings na busca:** síncrono no request (com cache + fallback) vs. pré-computado apenas. Recomendado: cache + fallback, mantendo síncrono (simplicidade), já que dataset é estático.
- **Versionamento/reprocessamento de embedding:** adotar `embedding_text_hash` + invalidar vetor no import (recomendado) vs. confiar só em `--force`.
- **Contrato de resposta:** padronizar no envelope `{status, success, message, data/items, meta}` que você já definiu.
- **Como servir assets:** URL pública direta do R2.
- **PGVector index:** `ivfflat` vs. `hnsw`; e como amarrar a dimensão do vetor à config do modelo.
- **Provider OpenAI:** manter o cliente HTTP manual (atual, leve) é uma boa decisão — só falta retry/cache. Não vale trazer SDK pesado.
- **Dados de exemplo para o GitHub:** publicar um `manifest.example.json` com 5–10 itens **fictícios** (sem áudio real), deixando claro que o usuário pluga o próprio dataset. Isso resolve licença e reprodutibilidade de uma vez.
- **Licença dos sons:** nunca versionar áudio real. Adicionar campos de `source`/`license` ao manifest/asset (hoje não existem) para registrar origem e direito de uso.

---

## Refatorações recomendadas antes de publicar

- Fazer a busca semântica **degradar para texto** em falha da OpenAI (capturar exceção) — corrige o 500 (Problema #1).
- Alinhar o **README** ao código real: PHP 8.3, `per_page=20`, shape real do login, requisito de Postgres só para modo semântico (Problema #5).
- Adicionar um `manifest.example.json` fictício + nota explícita de "configure seu próprio dataset" (evita áudio/licença e torna o repo reprodutível).
- Cache do embedding da query + timeout menor (Problema #1).
- `embedding_text_hash` para reprocessar embeddings só quando o conteúdo muda (Problema #2).
- Pelo menos um teste do caminho PGVector (ou um teste que valide o SQL gerado) (Problema #3).
- Padronizar o envelope de resposta via trait único e centralizar o tratamento de erro dos controllers (Problema #4).
- Adicionar campos `source` e `license` ao asset/manifest (Decisões).
- Decidir entre `ivfflat`/`hnsw` e amarrar dimensão à config.
- Threshold de similaridade + expor `score` no payload.
- Resolver a duplicação de estratégia de servir arquivos.
- `last_page`/links no `meta`.

---

## Arquitetura recomendada

A estrutura atual já é praticamente a ideal para uma API Laravel simples e madura. **Não recomendo reescrever** — apenas pequenos ajustes. Mantém-se:

```
app/
  Console/Commands/        # sfx:import / sfx:embed / sfx:upload / sfx:audit  ✅ bom
  DataTransferObjects/     # DTOs Auth + Sfx (fromRequest)                    ✅ bom
  Http/
    Controllers/           # finos, 1 responsabilidade                        ✅ bom
    Requests/              # Form Requests com rules                          ✅ bom
    Resources/             # saída controlada, não vaza colunas internas      ✅ bom
  Models/                  # SfxAsset, User                                   ✅ bom
  Providers/               # binds de interface + rate limiters               ✅ bom
  Services/
    Sfx/                   # Search, EmbeddingService, Importer, Uploader...  ✅ bom
      Interfaces/          # contratos + DI (testável, mockável)              ✅ bom
    Auth/  Storage/        # AuthTokenService, R2StorageHealthChecker         ✅ bom
```

Ajustes pontuais sugeridos (sem inflar a arquitetura):

- `app/Support/ApiResponse.php` (ou um `Concerns/RespondsWithJson` trait): unifica `item()/list()/error()` e o `try/catch` hoje copiado em cada controller.
- `app/Services/Sfx/SfxSearchQueryEmbedder` (opcional): isola "embedar a query + cache + fallback", separando do ranking. Mantém `SfxLibrarySearch` focado em montar a query. Só se quiser deixar a responsabilidade ainda mais nítida — não é obrigatório.
- Coluna `embedding_text_hash` no `SfxAsset` para a idempotência por conteúdo.
- Campos `source` / `license` no `SfxAsset` + manifest.
- Seeds/dummy: `database/seeders/SfxAssetSeeder` lendo de `manifest.example.json` fictício, para alguém clonar e ter dados sem áudio real.

Estratégia mínima de testes (a base já existe e é boa):
- Manter os 101 testes (auth/tokens, commands, request validation, listagem, R2 com fake) — já cobrem o essencial sem depender de OpenAI/R2 reais.
- Acrescentar: 1 teste do fallback em falha da OpenAI (mock do provider lançando exceção → 200 com resultado textual) e, idealmente, 1 teste do caminho PGVector (grupo opcional pulável sem Postgres).
