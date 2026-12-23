# Catálogo de produtos

Extensão da Modaza. Cria a tela **Conteúdo → Catálogo** no painel, para o time de negócio cuidar
dos produtos num lugar só:

- `/admin/catalogo`: abas por linha (Construir, Decorar, Iluminar, Proteger), filtros por
  subcategoria e situação (publicados, rascunhos, lançamentos, com pendência), busca por nome, SKU,
  subcategoria ou palavra, e o botão "+ Novo produto".
- `/admin/catalogo/{id}`: o produto em blocos (Identificação, Textos, Compra e garantia, Fotos,
  Vídeos, Ficha técnica, Anotação interna). As subcategorias sugerem as já usadas na linha escolhida.
  "Lançamento: Sim" põe o produto na seção Lançamentos da página inicial.

Avisos no alto do produto:

- **"Pendência: …"** mostra o texto de "Anotação interna", escrito à mão ou pela importação. Não some
  sozinho: o botão **Dispensar aviso** apaga só essa anotação (o resto e a situação não mudam, e o que
  ainda não foi salvo no formulário continua na tela), e o produto sai do filtro "Com pendência". A
  anotação de antes fica em Versões anteriores. Texto novo em "Anotação interna" mostra o aviso de novo.
- **"Para publicar este produto, falta: …"** é calculado a cada abertura (SKU, subcategoria, foto) e some
  quando o que falta é preenchido e salvo. Não dá para dispensar.

Os produtos são páginas comuns do Conteúdo do site (modelo `produto` do tema `themes/modaza/`). A
extensão grava do mesmo jeito que o núcleo (`Field::clean()` + `Posts::save()`), então endereço,
busca, SEO, versões e lixeira continuam iguais. Ao salvar, a primeira foto vira a imagem do
produto nas redes sociais. Campos e dicas ficam no tema (`themes/modaza/fields/produto.php`); a
ordem dos blocos fica em `CatalogoPainel::BLOCOS`.

Enquanto a extensão existe, o modelo Produto sai da lista de Conteúdo do site (as 300+ páginas
ficariam misturadas com as institucionais).

**Ao apagar a pasta:** a tela some e os produtos voltam a aparecer em Conteúdo do site, onde
continuam editáveis. Nada se perde e o site público não muda.
