# Site Modaza

Site do catálogo Modaza ([modaza.com.br](https://modaza.com.br)), hospedado na Hostinger. Desde
dezembro de 2026 ele é feito no **blog-system** (PHP sem banco de dados), na pasta [`site/`](site/):
o time de negócio cadastra produtos e edita os textos das páginas pelo painel (`/admin`).

Como instalar, publicar e o que foi adaptado do blog-system: [`site/README.md`](site/README.md).
Guia para quem (ou qual IA) for mexer no código: [`site/CLAUDE.md`](site/CLAUDE.md).

## Pastas

| Pasta | O que é |
|---|---|
| `site/` | O site no ar: blog-system com o tema `themes/modaza/` e a extensão `extensions/catalogo/` |
| `design_book/` | Manual de marca |
| `src/`, `public/`, `scripts/`, `dados/`, `imagens/` | Site antigo em Astro. **Não é mais publicado:** fica como referência visual e foi a origem da importação dos produtos (`site/themes/modaza/instalar.php`). Os CSVs de `dados/` não valem mais: os produtos são editados no painel |
| `imagens/home/` | Originais da arte "Do teto ao chão" enviados pelo cliente |

## Rodar no computador

```bash
cd site
php -S localhost:8096 -t public public/index.php   # precisa das extensões mbstring, gd e fileinfo
```

No Windows, `site/run.bat` faz o mesmo. O conteúdo (`site/data/`) e as fotos (`site/public/uploads/`)
não estão no Git: para ter os produtos localmente, siga "Instalar do zero" em `site/README.md`.

A referência em Astro ainda abre com `npm install` e `npm run dev` (ou `npm run build` e
`npm run preview`), sem publicar nada.

## Pendências

- [ ] Configurar no painel: dados da empresa em SEO; Analytics e Emarsys em Scripts e cookies
- [ ] Testar com o time de CRM o envio do formulário de contato e da pesquisa de satisfação (Emarsys)
- [ ] Publicar na Hostinger: PDFs dos catálogos por FTP em `public_html/public/arquivos/catalogos/` e o .zip de `site/tools/montar-zip.php`
- [ ] Cliente indicar os lançamentos (Conteúdo → Catálogo → Lançamento: Sim)
- [ ] Revisar os 22 produtos em rascunho (motivo na "Anotação interna" de cada um)
- [ ] Confirmar o WhatsApp da KZA Decor (o do site antigo, `wa.me/5195134834`, não tem o código do país)
- [ ] Linha Proteger: não há produto publicado, por isso ela não aparece no site
- [ ] Certificado de garantia dos pisos laminados: o WordPress não tem
- [ ] Fotos novas do hero (o cliente vai validar)
