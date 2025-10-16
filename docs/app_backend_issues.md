# App Backend Issues Analysis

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
