# Mais vistos

Extensão da Modaza. Conta quantas vezes cada página do site é aberta, para:

- a seção **Mais vistos** da página inicial (os produtos mais vistos no período escolhido em
  Conteúdo do site → Página inicial → Mais vistos);
- a tela **Conteúdo → Mais vistos** do painel (produtos, posts do blog ou todas as páginas, nos
  últimos 7, 30 ou 90 dias).

Como conta: a página do produto (e a do post) avisa a visita com `navigator.sendBeacon` para
`POST /vistos/{id}` (`themes/modaza/assets/script.js`, atributo `data-visto`). Funciona mesmo com
página em cache e deixa de fora a maioria dos robôs; os que se identificam (Google, Bing, prévias de
link) são descartados no servidor. Nada de cookie, IP ou dado do visitante: só "a página X foi aberta
hoje", em `data/vistos/{AAAA-MM-DD}.json`. Os dias com mais de 120 dias são apagados sozinhos.

`data/vistos/` só existe no servidor (`server_data`): o `.zip` de `tools/montar-zip.php` não leva e
`tools/trazer-do-servidor.php` não traz, então publicar não zera a contagem.

Para remover, apague a pasta `extensions/mais-vistos/`: a seção some da página inicial, o tema para
de avisar as visitas e nada quebra. `data/vistos/` pode ser apagada junto.
