#!/usr/bin/env node
// Checks dados/*.csv without building the site: `npm run validar`.
// Uses the same rules as the build, so a passing check means the build will accept the data.

import { catalogo, CatalogError } from '../src/lib/catalogo.mjs';
import { CHAMADAS_SUBCATEGORIA } from '../src/data/conteudo.mjs';

try {
  const { produtos, emAnalise, pilares, lancamentos } = catalogo();
  console.log(`OK: ${produtos.length} produtos publicados, ${emAnalise.length} em análise (não publicados).`);
  for (const p of pilares) console.log(`  ${p.nome}: ${p.produtos.length} produtos em ${p.subcategorias.length} subcategorias`);
  const semLink = produtos.filter((p) => !p.linkCompra).length;
  if (semLink) console.log(`Aviso: ${semLink} produtos sem link_compra (o botão leva para "Onde encontrar").`);
  console.log(
    lancamentos.length
      ? `Lançamentos: ${lancamentos.length} produto(s) com lancamento = sim aparecem na home.`
      : 'Lançamentos: nenhum produto marcado; a home mostra os destaques de config.mjs (HOME.destaques).'
  );
  const subcategorias = new Set(pilares.flatMap((p) => p.subcategorias.map((s) => s.nome)));
  const semPagina = Object.keys(CHAMADAS_SUBCATEGORIA).filter((nome) => !subcategorias.has(nome));
  if (semPagina.length) console.log(`Aviso: CHAMADAS_SUBCATEGORIA tem subcategorias que não existem no catálogo: ${semPagina.join(', ')}.`);
} catch (err) {
  console.error(err instanceof CatalogError ? err.message : err);
  process.exit(1);
}
