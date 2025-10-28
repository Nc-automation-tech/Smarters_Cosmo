# App Backend Issues Analysis

<<<<<<< HEAD
## 1. Troca de idioma não surte efeito
- Observação: o backend entrega a lista de idiomas lida de `a/language.json` diretamente no payload do endpoint `a/getappuser.php`.【F:a/language.json†L1-L20】【F:a/getappuser.php†L77-L123】 Entretanto, todo o conteúdo dinâmico exibido no app (nomes de ligas, descrição dos eventos etc.) vem do TheSportsDB em inglês, porque `api/lookuptv.php` apenas repassa os campos da API externa sem tradução.【F:api/lookuptv.php†L1-L60】
- Impacto: o usuário percebe que "nada muda" ao alternar o idioma, pois apenas rótulos estáticos são traduzidos; os textos mais visíveis permanecem em inglês.
- Possíveis correções: complementar `language.json` com traduções para todos os rótulos usados no APK e, principalmente, adicionar um mecanismo de internacionalização para os dados dinâmicos (por exemplo, mantendo cache local com traduções ou consumindo uma API que forneça metadados já traduzidos).

## 2. Erro ao abrir "Sports"
- Observação: `api/leagues.php` simplesmente embute um `<iframe>` apontando para `http://2.painelmaster.lol/sports.php`. Se o domínio estiver offline, bloqueado ou exigir HTTPS, o app recebe uma página em branco/erro.【F:api/leagues.php†L1-L39】
- Possíveis correções: migrar o conteúdo de `sports.php` para dentro do próprio painel (evitando dependência externa), adicionar tratamento de erros no backend (HTTP status e mensagem amigável) e, se o iframe for mantido, garantir que o domínio esteja acessível via HTTPS com certificado válido.

## 3. Miniaturas de elenco e episódios ausentes
- Observação: o catálogo de séries é armazenado nas tabelas `series` e `episodes`, mas a estrutura não possui campos de elenco ou links de imagem além de `thumbnail_url`. Além disso, o endpoint `api/episodes.php` faz fallback para `/img/logo.png` quando nenhuma miniatura é informada.【F:includes/functions.php†L144-L169】【F:api/episodes.php†L19-L62】
- Impacto: se o administrador não cadastrar manualmente uma `thumbnail_url`, o aplicativo mostrará a logomarca genérica; como não há campo dedicado para elenco, a UI não tem informação para exibir retratos ou nomes.
- Possíveis correções: adicionar colunas como `cast` e `poster_url` às tabelas, expor os campos no endpoint e alimentar os dados (manualmente ou via integração com outro provedor) para que o app consiga renderizar as miniaturas.

## 4. Elenco de filmes nunca aparece
- Observação: a camada PHP não possui nenhuma tabela ou endpoint relacionado a filmes/VOD — apenas esportes, séries/episódios e favoritos são persistidos.【F:includes/functions.php†L72-L169】【F:api/api.php†L1-L74】
- Impacto: o app não recebe nenhuma resposta com dados de filmes, portanto a seção de elenco sempre ficará vazia.
- Possíveis correções: definir a modelagem para filmes (por exemplo, tabelas `movies` e `movie_cast`), criar endpoints REST/GraphQL para listar os títulos com seus metadados e atualizar o APK para consumi-los.

## 5. Velocidade do player não muda
- Observação: o player web usado na variante Android TV expõe uma função `setPlaybackRate` para ajustar a velocidade em vídeos do YouTube, mas não há nenhuma rota PHP que persista essa preferência ou a replique para streams IPTV.【F:docs/apk_evidence/androidtv/ayp_youtube_player.html†L64-L118】
- Impacto: quando o usuário altera a velocidade, a chamada afeta apenas a instância atual do player; ao trocar de vídeo/playlist ou usar outro tipo de stream, o valor volta ao padrão.
- Possíveis correções: no app Android, garantir que a camada nativa invoque `setPlaybackRate`/`SimpleExoPlayer.setPlaybackParameters` a cada troca de mídia e, se desejar persistência, criar um endpoint para gravar a preferência do usuário e reaplicá-la ao iniciar a reprodução.

## 6. Botão de próximo episódio exige dois toques
- Observação: o endpoint `api/episodes.php` retorna o próximo episódio apenas quando recebe `action=next` e `current_episode_id` preenchido; caso contrário, ele devolve a lista normal sem o campo `next_episode` e o cliente precisa disparar uma nova requisição.【F:api/episodes.php†L33-L108】
- Possíveis correções: ajustar o aplicativo para sempre informar o `current_episode_id` ao solicitar o próximo episódio ou adaptar o backend para devolver `next_episode` por padrão (por exemplo, aceitando o ID via body `POST` ou deduzindo o primeiro episódio quando nenhum ID é informado).

## 7. Botão de favoritos não responde
- Observação: existe um endpoint REST (`api/favorites.php`) que salva, lista e remove favoritos por `device_id`, utilizando a tabela `favorites`. Se o app não enviar o JSON esperado (`{ "action": "add", "device_id": ..., "content_id": ... }`), o backend responde com erro e nada é gravado.【F:api/favorites.php†L1-L113】
- Possíveis correções: revisar as chamadas do APK para garantir que `device_id`, `content_id` e `content_type` sejam enviados corretamente, tratar os retornos de erro (HTTP 400) e, caso o app use outra API (GraphQL/AppSync), alinhar o payload para que conversem com esse endpoint em PHP.

## 8. Falta de uma lista de favoritos visível
- Observação: embora os favoritos sejam gravados na tabela `favorites`, não há nenhuma tela no painel que exponha esses dados nem um endpoint dedicado para consumo por outros clientes além do próprio APK.【F:includes/functions.php†L72-L119】【F:api/favorites.php†L1-L48】
- Possíveis correções: criar uma página administrativa ou uma rota de listagem (por exemplo, `GET /api/favorites.php?device_id=`) que o app possa consumir para montar a "lista de favoritos" e permitir que o usuário gerencie o conteúdo salvo.

## Recomendações gerais
1. Documentar os contratos de cada endpoint (parâmetros obrigatórios, respostas e códigos de erro) para que o cliente Android não dependa de tentativa e erro.
2. Adicionar testes automatizados (PHPUnit ou integração) cobrindo os fluxos críticos — favoritos, séries, idiomas — para detectar rapidamente regressões no formato dos dados.
3. Monitorar o consumo das APIs externas (TheSportsDB) e implementar cache com invalidação controlada para reduzir erros de rate limit e melhorar a disponibilidade das imagens.
=======
## Favorite System
- Observação: não há nenhuma tabela, endpoint ou lógica relacionada a favoritos no backend PHP. As tabelas criadas em `includes/functions.php` incluem apenas `user`, `dns`, `note`, `welcome`, `sports`, `leaguesx`, `leaguestable`, `leagueshift`, `exsport`, `tsdbapi` e `read`, mas nada que armazene favoritos.【F:includes/functions.php†L72-L140】
- Impacto: o aplicativo não tem onde persistir a lista de favoritos; qualquer ação de favoritar no cliente falhará ou será perdida após reiniciar.
- Possível correção: criar tabela (por exemplo `favorites`) relacionada ao dispositivo/usuário, expor endpoints para adicionar/remover/listar e atualizar o APK para usá-los.

## Imagens e Miniaturas
- Observação: as rotas de busca de eventos/ligas (`api/lookuptv.php`, `api/leagues.php`, `api/sport_tv_today.php` etc.) dependem da API pública do TheSportsDB, com chave configurável via `tsdbapi`. Quando a tabela `tsdbapi` está vazia, a chave padrão `484354` é usada.【F:api/APIkey.php†L1-L16】【F:api/lookuptv.php†L1-L60】
- Possíveis causas para imagens não carregarem:
  - Limite de requisições da chave gratuita do TheSportsDB causando respostas vazias.
  - Falta de tratamento para quedas no serviço externo: se `file_get_contents` falhar, o endpoint retorna erro genérico sem fallback de cache/local.
- Possíveis correções: usar uma chave válida/paga, implementar cache local das imagens e adicionar tratamento de erros com mensagens claras ao cliente.

## Troca de Idioma
- Observação: o arquivo `a/language.json` não é um JSON válido único; ele contém múltiplos objetos sequenciais, o que aciona `JSONDecodeError` quando tentamos parsear o arquivo completo.【F:a/language.json†L1-L1】
- Impacto: o backend retorna `"languages":[{...}{...}]` no payload de `a/getappuser.php`, produzindo JSON inválido e impedindo que o app interprete as traduções.【F:a/getappuser.php†L47-L118】
- Possível correção: converter `language.json` em um array JSON válido (por exemplo `[{...},{...}]`), ajustar `lang()` para retornar `json_encode` e garantir que a resposta final seja JSON bem-formado.

## Botão de Próximo Episódio
- Observação: o backend não possui qualquer endpoint específico para séries/episódios ou navegação; todos os scripts expostos atendem apenas esportes ao vivo e anúncios. Sem uma API que liste episódios ou indique o seguinte, o app não consegue resolver a navegação.
- Possível correção: estender o backend com catálogo de séries/episódios, armazenar ordem de exibição e fornecer rotas para consultar o episódio atual e o próximo.

## Recomendações Gerais
1. Definir e documentar a API necessária pelo APK (favoritos, catálogo, configurações) e garantir que cada ação do app tenha suporte no servidor.
2. Adicionar testes automatizados (PHPUnit ou testes de integração) para validar o formato do JSON retornado e o funcionamento das novas tabelas/endpoints.
3. Implementar monitoramento/logs estruturados para identificar rapidamente chamadas que falham (timeouts de TheSportsDB, erros de parsing) e facilitar depuração.
>>>>>>> revisado2810
